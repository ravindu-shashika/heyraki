<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $days = 14;
        $from = now()->subDays($days - 1)->startOfDay();

        $ordersByDayRaw = Order::query()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'), DB::raw('COALESCE(SUM(total),0) as revenue'))
            ->where('created_at', '>=', $from)
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->day)->toDateString());

        $labels = [];
        $orderSeries = [];
        $revenueSeries = [];

        foreach (CarbonPeriod::create($from, now()->endOfDay()) as $date) {
            /** @var Carbon $date */
            $key = $date->toDateString();
            $labels[] = $date->format('M j');
            $row = $ordersByDayRaw->get($key);
            $orderSeries[] = (int) ($row->total ?? 0);
            $revenueSeries[] = round((float) ($row->revenue ?? 0), 2);
        }

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusLabels = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
        $statusSeries = [];
        foreach ($statusLabels as $status) {
            $statusSeries[] = (int) ($statusCounts[$status] ?? 0);
        }

        $revenueToday = (float) Order::query()->whereDate('created_at', today())->sum('total');
        $revenueMonth = (float) Order::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        $lowStock = Product::query()
            ->with(['brand', 'primaryImage'])
            ->where('is_active', true)
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->take(5)
            ->get();

        $topProducts = DB::table('order_items')
            ->select('product_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as revenue'))
            ->groupBy('product_name')
            ->orderByDesc('qty')
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'activeProductCount' => Product::query()->where('is_active', true)->count(),
            'orderCount' => Order::query()->count(),
            'pendingOrders' => Order::query()->where('status', 'pending')->count(),
            'brandCount' => Brand::query()->count(),
            'bannerCount' => Banner::query()->count(),
            'categoryCount' => Category::query()->count(),
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'recentOrders' => Order::query()->latest()->take(8)->get(),
            'lowStock' => $lowStock,
            'topProducts' => $topProducts,
            'chart' => [
                'labels' => $labels,
                'orders' => $orderSeries,
                'revenue' => $revenueSeries,
                'statusLabels' => array_map('ucfirst', $statusLabels),
                'statusSeries' => $statusSeries,
            ],
        ]);
    }
}
