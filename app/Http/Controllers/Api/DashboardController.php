<?php
// app/Http/Controllers/Api/DashboardController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->startOfDay();
        $thisMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();

        $stats = [
            'orders' => [
                'total'        => Order::count(),
                'today'        => Order::whereDate('created_at', today())->count(),
                'this_month'   => Order::where('created_at', '>=', $thisMonth)->count(),
                'pending'      => Order::where('status', 'pending')->count(),
            ],
            'revenue' => [
                'total'        => Order::where('status', 'delivered')->sum('total_amount'),
                'today'        => Order::whereDate('created_at', today())->where('status', 'delivered')->sum('total_amount'),
                'this_month'   => Order::where('created_at', '>=', $thisMonth)->where('status', 'delivered')->sum('total_amount'),
                'last_month'   => Order::whereBetween('created_at', [$lastMonth, $thisMonth])->where('status', 'delivered')->sum('total_amount'),
            ],
            'customers' => [
                'total'        => Customer::count(),
                'active'       => Customer::where('is_active', true)->count(),
                'new_this_month' => Customer::where('created_at', '>=', $thisMonth)->count(),
            ],
            'products' => [
                'total'        => Product::count(),
                'active'       => Product::where('status', 'active')->count(),
                'low_stock'    => Product::whereRaw('stock <= min_stock AND stock > 0')->count(),
                'out_of_stock' => Product::where('stock', 0)->count(),
            ],
        ];

        if ($user->isAdmin()) {
            $stats['users'] = [
                'total'  => User::count(),
                'active' => User::where('is_active', true)->count(),
                'admins' => User::where('role', 'admin')->count(),
            ];
        }

        return response()->json(['data' => $stats]);
    }

    public function charts(): JsonResponse
    {
        // Revenue last 6 months
        $revenue = collect(range(5, 0))->map(function ($monthsAgo) {
            $date = now()->subMonths($monthsAgo);
            return [
                'month'   => $date->format('M Y'),
                'revenue' => Order::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->where('status', 'delivered')
                    ->sum('total_amount'),
                'orders'  => Order::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count(),
            ];
        });

        // Category distribution
        $categories = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('SUM(order_items.total_price) as total'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        // Top products
        $topProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->select('products.id', 'products.name', DB::raw('SUM(order_items.quantity) as total_sold'), DB::raw('SUM(order_items.total_price) as total_revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        return response()->json(['data' => ['revenue' => $revenue, 'categories' => $categories, 'top_products' => $topProducts]]);
    }

    public function recentActivities(): JsonResponse
    {
        $orders = Order::with('customer')->latest()->limit(10)->get()->map(fn($o) => [
            'type' => 'order', 'title' => "Pesanan #{$o->order_number}", 'subtitle' => $o->customer->name,
            'amount' => $o->total_amount, 'status' => $o->status, 'time' => $o->created_at->diffForHumans(),
        ]);

        return response()->json(['data' => $orders]);
    }
}
