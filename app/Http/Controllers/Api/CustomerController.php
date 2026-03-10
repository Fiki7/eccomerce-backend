<?php
// app/Http/Controllers/Api/CustomerController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => []]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => null]);
    }

    public function show($id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['id' => $id]]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['id' => $id]]);
    }

    public function destroy($id): JsonResponse
    {
        return response()->json(['success' => true]);
    }
}
