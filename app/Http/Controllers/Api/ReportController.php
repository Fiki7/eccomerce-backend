<?php
// app/Http/Controllers/Api/ReportController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function sales(Request $request): JsonResponse
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());

        $summary = DB::table('orders')->whereNull('deleted_at')
            ->whereBetween('created_at', [$from, "$to 23:59:59"])
            ->selectRaw("COUNT(*) as total_orders, SUM(total_amount) as total_revenue, AVG(total_amount) as avg_order_value,
                SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->first();

        $daily = DB::table('orders')->whereNull('deleted_at')
            ->whereBetween('created_at', [$from, "$to 23:59:59"])
            ->selectRaw("DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as revenue")
            ->groupBy('date')->orderBy('date')->get();

        $topProducts = DB::table('order_items')
            ->join('orders','orders.id','=','order_items.order_id')
            ->join('products','products.id','=','order_items.product_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$from, "$to 23:59:59"])
            ->where('orders.status','!=','cancelled')
            ->selectRaw("products.id, products.name, products.sku, SUM(order_items.quantity) as qty_sold, SUM(order_items.total_price) as revenue")
            ->groupBy('products.id','products.name','products.sku')
            ->orderByDesc('revenue')->limit(10)->get();

        $byCategory = DB::table('order_items')
            ->join('orders','orders.id','=','order_items.order_id')
            ->join('products','products.id','=','order_items.product_id')
            ->join('categories','categories.id','=','products.category_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$from, "$to 23:59:59"])
            ->selectRaw("categories.name as category, SUM(order_items.total_price) as revenue, SUM(order_items.quantity) as qty")
            ->groupBy('categories.name')->orderByDesc('revenue')->get();

        return response()->json(['success'=>true,'data'=>compact('summary','daily','topProducts','byCategory'),'meta'=>compact('from','to')]);
    }

    public function finance(Request $request): JsonResponse
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());

        $income  = DB::table('transactions')->where('type','income')  ->whereBetween('transaction_date',[$from,$to])->sum('amount');
        $expense = DB::table('transactions')->where('type','expense') ->whereBetween('transaction_date',[$from,$to])->sum('amount');
        $refund  = DB::table('transactions')->where('type','refund')  ->whereBetween('transaction_date',[$from,$to])->sum('amount');

        $byCategory = DB::table('transactions')
            ->whereBetween('transaction_date',[$from,$to])
            ->selectRaw("type, category, SUM(amount) as total, COUNT(*) as count")
            ->groupBy('type','category')->orderByDesc('total')->get();

        return response()->json(['success'=>true,'data'=>['income'=>$income,'expense'=>$expense,'refund'=>$refund,'net_profit'=>$income-$expense-$refund,'by_category'=>$byCategory],'meta'=>compact('from','to')]);
    }

    public function inventory(Request $request): JsonResponse
    {
        $summary = DB::table('products')->whereNull('deleted_at')
            ->selectRaw("COUNT(*) as total_sku, SUM(stock) as total_stock, SUM(stock*cost_price) as inventory_value,
                SUM(CASE WHEN stock=0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN stock>0 AND stock<=min_stock THEN 1 ELSE 0 END) as low_stock")
            ->first();

        $lowStock = DB::table('products')->whereNull('deleted_at')
            ->where('stock', '>', 0)->whereRaw('stock <= min_stock')
            ->select('id','name','sku','stock','min_stock','price')
            ->orderBy('stock')->limit(20)->get();

        $movements = DB::table('inventory_logs')
            ->join('products','products.id','=','inventory_logs.product_id')
            ->select('inventory_logs.*','products.name as product_name','products.sku')
            ->orderByDesc('inventory_logs.created_at')->limit(50)->get();

        return response()->json(['success'=>true,'data'=>compact('summary','lowStock','movements')]);
    }

    public function users(Request $request): JsonResponse
    {
        $from = $request->get('from', now()->subDays(30)->toDateString());
        $to   = $request->get('to',   now()->toDateString());

        $summary = DB::table('users')->whereNull('deleted_at')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN is_active=1 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN role='super_admin' THEN 1 ELSE 0 END) as super_admin_count,
                SUM(CASE WHEN role='admin' THEN 1 ELSE 0 END) as admin_count,
                SUM(CASE WHEN role='user' THEN 1 ELSE 0 END) as user_count")
            ->first();

        $newUsers = DB::table('users')->whereNull('deleted_at')
            ->whereBetween('created_at',[$from,"$to 23:59:59"])
            ->selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->groupBy('date')->orderBy('date')->get();

        $topCustomers = DB::table('customers')->whereNull('deleted_at')
            ->select('id','name','email','total_spent','order_count')->orderByDesc('total_spent')->limit(10)->get();

        return response()->json(['success'=>true,'data'=>compact('summary','newUsers','topCustomers'),'meta'=>compact('from','to')]);
    }

    public function export(Request $request, string $type): JsonResponse
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());
        $format = $request->get('format', 'json'); // json|csv

        $data = match($type) {
            'sales'    => DB::table('orders')->whereNull('deleted_at')->whereBetween('created_at',[$from,"$to 23:59:59"])->select('order_number','status','payment_status','total_amount','created_at')->get(),
            'finance'  => DB::table('transactions')->whereBetween('transaction_date',[$from,$to])->select('transaction_number','type','category','amount','transaction_date')->get(),
            'inventory'=> DB::table('products')->whereNull('deleted_at')->select('name','sku','stock','min_stock','price','status')->get(),
            'users'    => DB::table('customers')->whereNull('deleted_at')->select('name','email','phone','total_spent','order_count','city','created_at')->get(),
            default    => collect([]),
        };

        return response()->json(['success'=>true,'data'=>$data,'meta'=>['type'=>$type,'from'=>$from,'to'=>$to,'total_rows'=>$data->count(),'format'=>$format]]);
    }
}