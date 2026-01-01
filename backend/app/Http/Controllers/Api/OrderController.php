<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAddon;
use App\Models\Payment;
use App\Models\MenuItem;
use App\Models\Inventory;
use Carbon\Carbon;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $outletId = $request->get('outlet_id', $user->outlet_id);
        $status = $request->get('status');
        $orderType = $request->get('order_type');
        
        $query = Order::where('outlet_id', $outletId)
            ->with(['user', 'orderItems.menuItem', 'orderItems.variant', 'orderItems.addons.addon', 'payments']);
        
        if ($status) {
            $query->where('status', $status);
        }
        
        if ($orderType) {
            $query->where('order_type', $orderType);
        }
        
        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));
        
        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'outlet_id' => 'required|exists:outlets,id',
            'order_type' => 'required|in:dine_in,takeaway,delivery',
            'table_number' => 'nullable|string',
            'customer_name' => 'nullable|string',
            'customer_phone' => 'nullable|string',
            'customer_address' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.variant_id' => 'nullable|exists:variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.addons' => 'nullable|array',
            'items.*.addons.*.addon_id' => 'required|exists:addons,id',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|in:flat,percentage',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user = Auth::user();
            $outlet = \App\Models\Outlet::findOrFail($request->outlet_id);
            
            // Generate order number
            $orderNumber = 'ORD-' . Carbon::now()->format('Ymd') . '-' . str_pad(Order::whereDate('created_at', Carbon::today())->count() + 1, 4, '0', STR_PAD_LEFT);
            
            $subtotal = 0;
            $items = [];
            
            // Calculate subtotal
            foreach ($request->items as $itemData) {
                $menuItem = MenuItem::findOrFail($itemData['menu_item_id']);
                $unitPrice = $menuItem->price;
                
                if (isset($itemData['variant_id'])) {
                    $variant = \App\Models\Variant::findOrFail($itemData['variant_id']);
                    $unitPrice = $variant->price;
                }
                
                $itemTotal = $unitPrice * $itemData['quantity'];
                
                // Add addons price
                if (isset($itemData['addons'])) {
                    foreach ($itemData['addons'] as $addonData) {
                        $addon = \App\Models\Addon::findOrFail($addonData['addon_id']);
                        $itemTotal += $addon->price * $itemData['quantity'];
                    }
                }
                
                $subtotal += $itemTotal;
                $items[] = [
                    'data' => $itemData,
                    'unit_price' => $unitPrice,
                    'total' => $itemTotal,
                ];
            }
            
            // Calculate discount
            $discountAmount = 0;
            if ($request->discount_amount) {
                if ($request->discount_type === 'percentage') {
                    $discountAmount = ($subtotal * $request->discount_amount) / 100;
                } else {
                    $discountAmount = $request->discount_amount;
                }
            }
            
            // Calculate tax and service charge
            $taxAmount = (($subtotal - $discountAmount) * $outlet->tax_rate) / 100;
            $serviceCharge = (($subtotal - $discountAmount) * $outlet->service_charge_rate) / 100;
            $totalAmount = $subtotal - $discountAmount + $taxAmount + $serviceCharge;
            
            // Create order
            $order = Order::create([
                'outlet_id' => $request->outlet_id,
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'order_type' => $request->order_type,
                'status' => 'pending',
                'table_number' => $request->table_number,
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'customer_address' => $request->customer_address,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'discount_type' => $request->discount_type,
                'tax_amount' => $taxAmount,
                'service_charge' => $serviceCharge,
                'total_amount' => $totalAmount,
                'notes' => $request->notes,
            ]);
            
            // Create order items
            foreach ($items as $item) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item['data']['menu_item_id'],
                    'variant_id' => $item['data']['variant_id'] ?? null,
                    'quantity' => $item['data']['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total'],
                    'notes' => $item['data']['notes'] ?? null,
                ]);
                
                // Create order item addons
                if (isset($item['data']['addons'])) {
                    foreach ($item['data']['addons'] as $addonData) {
                        $addon = \App\Models\Addon::findOrFail($addonData['addon_id']);
                        OrderItemAddon::create([
                            'order_item_id' => $orderItem->id,
                            'addon_id' => $addon->id,
                            'price' => $addon->price,
                        ]);
                    }
                }
                
                // Deduct inventory
                $this->deductInventory($item['data']['menu_item_id'], $item['data']['quantity'], $request->outlet_id);
            }
            
            DB::commit();
            
            $order->load(['user', 'orderItems.menuItem', 'orderItems.variant', 'orderItems.addons.addon']);
            
            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'data' => $order
            ], 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $order = Order::with(['user', 'outlet', 'orderItems.menuItem', 'orderItems.variant', 'orderItems.addons.addon', 'payments'])
            ->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:pending,confirmed,preparing,ready,completed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update($request->only(['status']));
        
        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
            'data' => $order->load(['user', 'orderItems.menuItem', 'orderItems.variant', 'orderItems.addons.addon'])
        ]);
    }

    /**
     * Complete order
     */
    public function complete(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'payment_method' => 'required|in:cash,card,upi',
            'amount' => 'required|numeric|min:' . $order->total_amount,
            'transaction_id' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $order->update(['status' => 'completed']);
            
            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $request->payment_method,
                'amount' => $request->amount,
                'transaction_id' => $request->transaction_id,
                'status' => 'completed',
            ]);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Order completed successfully',
                'data' => $order->load(['user', 'orderItems.menuItem', 'payments'])
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel order
     */
    public function cancel(string $id)
    {
        $order = Order::findOrFail($id);
        
        if ($order->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel completed order'
            ], 400);
        }
        
        $order->update(['status' => 'cancelled']);
        
        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'data' => $order
        ]);
    }

    /**
     * Deduct inventory for menu item
     */
    private function deductInventory($menuItemId, $quantity, $outletId)
    {
        $menuItem = MenuItem::with('ingredients')->findOrFail($menuItemId);
        
        foreach ($menuItem->ingredients as $ingredient) {
            $quantityRequired = $ingredient->pivot->quantity_required * $quantity;
            
            $inventory = Inventory::where('ingredient_id', $ingredient->id)
                ->where('outlet_id', $outletId)
                ->first();
            
            if ($inventory) {
                $inventory->quantity -= $quantityRequired;
                $inventory->save();
            }
        }
    }
}
