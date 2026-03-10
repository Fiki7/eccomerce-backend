<?php
// app/Http/Controllers/Api/FinanceController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => []]);
    }

    public function transactions(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => []]);
    }

    public function createTransaction(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => null]);
    }

    public function export(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => []]);
    }
}
