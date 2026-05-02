<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /**
     * Apply to create a shop (any logged-in user)
     */
    public function apply(Request $request)
    {
        // One shop per user only
        if ($request->user()->shop) {
            return response()->json([
                'success' => false,
                'message' => 'You have already applied for a shop.',
            ], 422);
        }

        $validated = $request->validate([
            'shop_name'    => 'required|string|max:150',
            'owner_name'   => 'required|string|max:100',
            'phone_number' => 'required|string|max:20',
            'latitude'     => 'required|numeric|between:-90,90',
            'longitude'    => 'required|numeric|between:-180,180',
            'city'         => 'nullable|string|max:100',
            'address'      => 'nullable|string|max:255',
            'shop_image'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('shop_image')) {
            $imagePath = $request->file('shop_image')->store('shops', 'public');
        }

        $shop = Shop::create([
            'owner_id'     => $request->user()->id,
            'shop_name'    => $validated['shop_name'],
            'owner_name'   => $validated['owner_name'],
            'phone_number' => $validated['phone_number'],
            'latitude'     => $validated['latitude'],
            'longitude'    => $validated['longitude'],
            'city'         => $validated['city'] ?? null,
            'address'      => $validated['address'] ?? null,
            'shop_image'   => $imagePath,
            'status'       => 'pending',
        ]);

        // Update user role to shop_owner
        $request->user()->update(['role' => 'shop_owner']);

        return response()->json([
            'success' => true,
            'message' => 'Shop application submitted. Waiting for admin approval.',
            'data'    => [
                'shop' => $this->formatShop($shop),
            ],
        ], 201);
    }

    /**
     * List all approved shops (public)
     */
    public function index(Request $request)
    {
        $shops = Shop::where('status', 'approved')
            ->withCount(['items', 'offers'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'shops' => $shops->map(fn($shop) => $this->formatShop($shop)),
                'pagination' => [
                    'current_page' => $shops->currentPage(),
                    'last_page'    => $shops->lastPage(),
                    'per_page'     => $shops->perPage(),
                    'total'        => $shops->total(),
                ],
            ],
        ]);
    }

    /**
     * View single approved shop
     */
    public function show(Request $request, $id)
    {
        $shop = Shop::where('status', 'approved')->find($id);

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found.',
            ], 404);
        }

        // Increment view count
        $shop->increment('views_count');

        return response()->json([
            'success' => true,
            'data'    => [
                'shop' => $this->formatShop($shop),
            ],
        ]);
    }

    /**
     * Shop owner views their own shop status
     */
    public function myShop(Request $request)
    {
        $shop = $request->user()->shop;

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'You have not applied for a shop yet.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'shop' => $this->formatShop($shop),
            ],
        ]);
    }

    /**
     * Format shop response
     */
    private function formatShop(Shop $shop): array
    {
        return [
            'id'               => $shop->id,
            'shop_name'        => $shop->shop_name,
            'owner_name'       => $shop->owner_name,
            'phone_number'     => $shop->phone_number,
            'shop_image_url'   => $shop->shop_image_url,
            'latitude'         => $shop->latitude,
            'longitude'        => $shop->longitude,
            'city'             => $shop->city,
            'address'          => $shop->address,
            'status'           => $shop->status,
            'rejection_reason' => $shop->rejection_reason,
            'views_count'      => $shop->views_count,
            'clicks_count'     => $shop->clicks_count,
            'items_count'      => $shop->items_count ?? 0,
            'offers_count'     => $shop->offers_count ?? 0,
            'created_at'       => $shop->created_at->toDateTimeString(),
        ];
    }
}