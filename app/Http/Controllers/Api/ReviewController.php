<?php
// app/Http/Controllers/Api/ReviewController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => []]);
    }

    public function show($id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['id' => $id]]);
    }

    public function store(Request $request, $productId): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['product_id' => $productId]]);
    }

    public function byProduct($productId): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['product_id' => $productId]]);
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['id' => $id]]);
    }

    public function reply(Request $request, $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['id' => $id]]);
    }

    public function destroy($id): JsonResponse
    {
        return response()->json(['success' => true]);
    }
}
