<?php
// app/Http/Controllers/Api/DiscountController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiscountController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function index(Request $request): JsonResponse
    {
        $query = Discount::query()
            ->when($request->search, fn($q) => $q->where('code', 'like', '%'.$request->search.'%'))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type, fn($q) => $q->where('type', $request->type));

        return response()->json(['data' => $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 15)]);
    }

    public function show(Discount $discount): JsonResponse
    {
        return response()->json(['data' => $discount]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:discounts,code',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
            'status' => 'required|in:active,inactive',
        ]);

        $discount = Discount::create($validated);

        $this->auditLog->log('create_discount', $request->user(), null, $discount->toArray(), $request->ip(), $discount);

        return response()->json(['data' => $discount, 'message' => 'Discount created successfully.'], 201);
    }

    public function update(Request $request, Discount $discount): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('discounts', 'code')->ignore($discount->id)],
            'type' => 'sometimes|in:percentage,fixed',
            'value' => 'sometimes|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $oldValues = $discount->toArray();
        $discount->update($validated);
        $this->auditLog->log('update_discount', $request->user(), $oldValues, $discount->toArray(), $request->ip(), $discount);

        return response()->json(['data' => $discount, 'message' => 'Discount updated successfully.']);
    }

    public function destroy(Request $request, Discount $discount): JsonResponse
    {
        $oldValues = $discount->toArray();
        $discount->delete();
        $this->auditLog->log('delete_discount', $request->user(), $oldValues, null, $request->ip(), $discount);

        return response()->json(['message' => 'Discount deleted successfully.']);
    }

    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'subtotal' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|integer|exists:customers,id',
        ]);

        $discount = Discount::where('code', $validated['code'])->first();

        if (! $discount || $discount->status !== 'active') {
            return response()->json(['success' => false, 'valid' => false, 'message' => 'Kode diskon tidak ditemukan atau tidak aktif.'], 404);
        }

        $now = now();
        if ($discount->starts_at && $now->lt($discount->starts_at)) {
            return response()->json(['success' => false, 'valid' => false, 'message' => 'Kode diskon belum aktif.'], 422);
        }

        if ($discount->ends_at && $now->gt($discount->ends_at)) {
            return response()->json(['success' => false, 'valid' => false, 'message' => 'Kode diskon sudah kedaluwarsa.'], 422);
        }

        if ($discount->usage_limit && $discount->usages()->count() >= $discount->usage_limit) {
            return response()->json(['success' => false, 'valid' => false, 'message' => 'Kuota penggunaan kode diskon telah habis.'], 422);
        }

        if (! empty($validated['customer_id'])) {
            $used = DiscountUsage::byDiscount($discount->id)
                ->byCustomer($validated['customer_id'])
                ->count();

            if ($used > 0) {
                return response()->json(['success' => false, 'valid' => false, 'message' => 'Anda sudah menggunakan kode diskon ini.'], 422);
            }
        }

        $subtotal = $validated['subtotal'] ?? 0;
        $amount = 0;
        if ($subtotal > 0) {
            if ($discount->type === 'percentage') {
                $amount = round($subtotal * ($discount->value / 100), 2);
            } else {
                $amount = min($subtotal, $discount->value);
            }
        }

        return response()->json([
            'success' => true,
            'valid' => true,
            'data' => [
                'discount' => $discount,
                'amount' => $amount,
            ],
        ]);
    }
}
