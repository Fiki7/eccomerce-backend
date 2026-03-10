<?php
// app/Http/Controllers/Api/BannerController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BannerController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    // ══════════════════════════════════════════════════════════════════
    // GET /banners — daftar banner (admin + public)
    // ══════════════════════════════════════════════════════════════════
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('banners')->whereNull('deleted_at')->orderBy('sort_order');

        // Filter position untuk public storefront
        if ($request->filled('position')) $query->where('position', $request->position);
        if ($request->filled('target'))   $query->where('target', $request->target);

        // Hanya tampilkan yang aktif + dalam periode berlaku untuk public
        if ($request->boolean('active_only')) {
            $query->where('is_active', true)
                ->where(fn($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', now()))
                ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()));
        }

        $banners = $query->get();

        // Group by position
        $grouped = $banners->groupBy('position');

        return response()->json([
            'success' => true,
            'data'    => $banners,
            'grouped' => $grouped,
            'total'   => $banners->count(),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // GET /banners/{id}
    // ══════════════════════════════════════════════════════════════════
    public function show(int $id): JsonResponse
    {
        $banner = DB::table('banners')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$banner) {
            return response()->json(['success' => false, 'message' => 'Banner tidak ditemukan.'], 404);
        }
        return response()->json(['success' => true, 'data' => $banner]);
    }

    // ══════════════════════════════════════════════════════════════════
    // POST /banners — buat banner baru
    // ══════════════════════════════════════════════════════════════════
    public function store(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'title'      => 'required|string|max:100',
            'image'      => 'required|string|max:255',
            'position'   => 'required|in:hero,promo_strip,sidebar,popup',
            'target'     => 'nullable|in:all,mobile,web',
            'description'=> 'nullable|string',
            'link'       => 'nullable|url|max:500',
            'is_active'  => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $id = DB::table('banners')->insertGetId([
            'title'       => $request->title,
            'description' => $request->description,
            'image'       => $request->image,
            'link'        => $request->link,
            'position'    => $request->position,
            'target'      => $request->target ?? 'all',
            'is_active'   => $request->boolean('is_active', true),
            'sort_order'  => $request->get('sort_order', 0),
            'start_date'  => $request->start_date,
            'end_date'    => $request->end_date,
            'created_by'  => $request->user()->id,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $banner = DB::table('banners')->find($id);
        $this->auditLog->log('banner.created', $request->user(), null, ['title' => $banner->title], $request->ip());

        return response()->json(['success' => true, 'message' => 'Banner berhasil dibuat.', 'data' => $banner], 201);
    }

    // ══════════════════════════════════════════════════════════════════
    // PUT /banners/{id} — update banner
    // ══════════════════════════════════════════════════════════════════
    public function update(Request $request, int $id): JsonResponse
    {
        $banner = DB::table('banners')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$banner) return response()->json(['success' => false, 'message' => 'Banner tidak ditemukan.'], 404);

        $v = Validator::make($request->all(), [
            'title'      => 'sometimes|string|max:100',
            'image'      => 'sometimes|string|max:255',
            'position'   => 'sometimes|in:hero,promo_strip,sidebar,popup',
            'target'     => 'sometimes|in:all,mobile,web',
            'description'=> 'nullable|string',
            'link'       => 'nullable|url|max:500',
            'is_active'  => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $data = array_filter($request->only(['title','description','image','link','position','target','is_active','sort_order','start_date','end_date']), fn($v) => $v !== null);
        $data['updated_at'] = now();

        DB::table('banners')->where('id', $id)->update($data);
        $this->auditLog->log('banner.updated', $request->user(), (array) $banner, $data, $request->ip());

        return response()->json(['success' => true, 'message' => 'Banner berhasil diperbarui.', 'data' => DB::table('banners')->find($id)]);
    }

    // ══════════════════════════════════════════════════════════════════
    // PATCH /banners/{id}/toggle — aktifkan / nonaktifkan
    // ══════════════════════════════════════════════════════════════════
    public function toggle(Request $request, int $id): JsonResponse
    {
        $banner = DB::table('banners')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$banner) return response()->json(['success' => false, 'message' => 'Banner tidak ditemukan.'], 404);

        $newStatus = !$banner->is_active;
        DB::table('banners')->where('id', $id)->update(['is_active' => $newStatus, 'updated_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Banner ' . ($newStatus ? 'diaktifkan' : 'dinonaktifkan') . '.',
            'data'    => ['id' => $id, 'is_active' => $newStatus],
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // PATCH /banners/reorder — ubah urutan banner
    // ══════════════════════════════════════════════════════════════════
    public function reorder(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'orders'         => 'required|array',
            'orders.*.id'    => 'required|exists:banners,id',
            'orders.*.order' => 'required|integer|min:0',
        ]);
        if ($v->fails()) return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        foreach ($request->orders as $item) {
            DB::table('banners')->where('id', $item['id'])->update(['sort_order' => $item['order'], 'updated_at' => now()]);
        }

        return response()->json(['success' => true, 'message' => 'Urutan banner berhasil diperbarui.']);
    }

    // ══════════════════════════════════════════════════════════════════
    // DELETE /banners/{id} — soft delete
    // ══════════════════════════════════════════════════════════════════
    public function destroy(Request $request, int $id): JsonResponse
    {
        $banner = DB::table('banners')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$banner) return response()->json(['success' => false, 'message' => 'Banner tidak ditemukan.'], 404);

        DB::table('banners')->where('id', $id)->update(['deleted_at' => now()]);
        $this->auditLog->log('banner.deleted', $request->user(), ['title' => $banner->title], null, $request->ip());

        return response()->json(['success' => true, 'message' => 'Banner berhasil dihapus.']);
    }
}