<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\MenuItem;

class MenuItemController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $outletId = $request->get('outlet_id', $user->outlet_id);
        $categoryId = $request->get('category_id');
        
        $query = MenuItem::with(['category', 'variants', 'addons'])
            ->whereHas('category', function($q) use ($outletId) {
                $q->where('outlet_id', $outletId);
            });
        
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        
        $menuItems = $query->where('is_available', true)
            ->orderBy('sort_order')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $menuItems
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'has_variants' => 'sometimes|boolean',
            'is_available' => 'sometimes|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $menuItem = MenuItem::create($request->all());
        $menuItem->load(['category', 'variants', 'addons']);
        
        return response()->json([
            'success' => true,
            'message' => 'Menu item created successfully',
            'data' => $menuItem
        ], 201);
    }

    public function show(string $id)
    {
        $menuItem = MenuItem::with(['category', 'variants', 'addons', 'ingredients'])->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $menuItem
        ]);
    }

    public function update(Request $request, string $id)
    {
        $menuItem = MenuItem::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'category_id' => 'sometimes|exists:categories,id',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0',
            'has_variants' => 'sometimes|boolean',
            'is_available' => 'sometimes|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $menuItem->update($request->all());
        $menuItem->load(['category', 'variants', 'addons']);
        
        return response()->json([
            'success' => true,
            'message' => 'Menu item updated successfully',
            'data' => $menuItem
        ]);
    }

    public function destroy(string $id)
    {
        $menuItem = MenuItem::findOrFail($id);
        $menuItem->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Menu item deleted successfully'
        ]);
    }
}
