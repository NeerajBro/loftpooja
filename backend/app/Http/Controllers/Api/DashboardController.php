<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;
use App\Models\Outlet;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $outletId = $request->get('outlet_id', $user->outlet_id);
        
        if (!$outletId) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet not found'
            ], 404);
        }

        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        
        // Today's stats
        $todayOrders = Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $today)
            ->count();
            
        $todayRevenue = Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $today)
            ->where('status', 'completed')
            ->sum('total_amount');
            
        $todayPending = Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['pending', 'confirmed', 'preparing'])
            ->count();
        
        // This month's stats
        $monthRevenue = Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $thisMonth)
            ->where('status', 'completed')
            ->sum('total_amount');
            
        $monthOrders = Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $thisMonth)
            ->count();
        
        // Recent orders
        $recentOrders = Order::where('outlet_id', $outletId)
            ->with(['user', 'orderItems.menuItem'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => [
                'today' => [
                    'orders' => $todayOrders,
                    'revenue' => (float) $todayRevenue,
                    'pending' => $todayPending,
                ],
                'month' => [
                    'orders' => $monthOrders,
                    'revenue' => (float) $monthRevenue,
                ],
                'recent_orders' => $recentOrders,
            ]
        ]);
    }
}
