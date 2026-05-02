<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Shop;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    /**
     * Add item to shop (shop owner only)
     */
    public function store(Request $request)
    {
        // Check user has approved shop
        $shop = $this->getApprovedShop($request);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have an approved shop.',
            ], 403);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'price'       => 'required|numeric|min:0',
            'category'    => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_available'=> 'nullable|boolean',
        ]);

        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('items', 'public');
        }

        $item = Item::create([
            'shop_id'      => $shop->id,
            'name'         => $validated['name'],
            'price'        => $validated['price'],
            'category'     => $validated['category'] ?? null,
            'description'  => $validated['description'] ?? null,
            'image'        => $imagePath,
            'is_available' => $validated['is_available'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Item added successfully.',
            'data'    => [
                'item' => $this->formatItem($item),
            ],
        ], 201);
    }

    /**
     * List all items of a shop (public)
     */
    public function index($shopId)
    {
        $shop = Shop::where('status', 'approved')->find($shopId);

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found.',
            ], 404);
        }

        $items = Item::where('shop_id', $shopId)
            ->where('is_available', true)
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'shop'  => [
                    'id'        => $shop->id,
                    'shop_name' => $shop->shop_name,
                ],
                'items' => $items->map(fn($item) => $this->formatItem($item)),
                'pagination' => [
                    'current_page' => $items->currentPage(),
                    'last_page'    => $items->lastPage(),
                    'total'        => $items->total(),
                ],
            ],
        ]);
    }

    /**
     * Update an item (shop owner only)
     */
    public function update(Request $request, $id)
    {
        $shop = $this->getApprovedShop($request);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have an approved shop.',
            ], 403);
        }

        $item = Item::where('shop_id', $shop->id)->find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found.',
            ], 404);
        }

        $validated = $request->validate([
            'name'         => 'sometimes|string|max:150',
            'price'        => 'sometimes|numeric|min:0',
            'category'     => 'nullable|string|max:100',
            'description'  => 'nullable|string|max:500',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_available' => 'nullable|boolean',
        ]);

        // Handle image upload
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('items', 'public');
        }

        $item->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Item updated successfully.',
            'data'    => [
                'item' => $this->formatItem($item->fresh()),
            ],
        ]);
    }

    /**
     * Delete an item (shop owner only)
     */
    public function destroy(Request $request, $id)
    {
        $shop = $this->getApprovedShop($request);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have an approved shop.',
            ], 403);
        }

        $item = Item::where('shop_id', $shop->id)->find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found.',
            ], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item deleted successfully.',
        ]);
    }

    /**
     * Get owner's approved shop
     */
    private function getApprovedShop(Request $request): ?Shop
    {
        return Shop::where('owner_id', $request->user()->id)
            ->where('status', 'approved')
            ->first();
    }

    /**
     * Format item response
     */
    private function formatItem(Item $item): array
    {
        return [
            'id'           => $item->id,
            'shop_id'      => $item->shop_id,
            'name'         => $item->name,
            'price'        => $item->price,
            'category'     => $item->category,
            'description'  => $item->description,
            'image_url'    => $item->image_url,
            'is_available' => $item->is_available,
            'created_at'   => $item->created_at->toDateTimeString(),
        ];
    }
}