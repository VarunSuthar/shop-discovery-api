<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    /**
     * Create offer (shop owner only)
     */
    public function store(Request $request)
    {
        $shop = $this->getApprovedShop($request);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have an approved shop.',
            ], 403);
        }

        $validated = $request->validate([
            'title'               => 'required|string|max:150',
            'description'         => 'nullable|string|max:1000',
            'original_price'      => 'nullable|numeric|min:0',
            'discount_price'      => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'start_date'          => 'required|date|after_or_equal:today',
            'end_date'            => 'required|date|after:start_date',
            'is_active'           => 'nullable|boolean',
        ]);

        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('offers', 'public');
        }

        $offer = Offer::create([
            'shop_id'             => $shop->id,
            'title'               => $validated['title'],
            'description'         => $validated['description'] ?? null,
            'original_price'      => $validated['original_price'] ?? null,
            'discount_price'      => $validated['discount_price'] ?? null,
            'discount_percentage' => $validated['discount_percentage'] ?? null,
            'image'               => $imagePath,
            'start_date'          => $validated['start_date'],
            'end_date'            => $validated['end_date'],
            'is_active'           => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Offer created successfully.',
            'data'    => [
                'offer' => $this->formatOffer($offer),
            ],
        ], 201);
    }

    /**
     * List all active offers (public)
     */
    public function index(Request $request)
    {
        $offers = Offer::with('shop:id,shop_name,city')
            ->where('is_active', true)
            ->where('end_date', '>=', Carbon::today())
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'offers'     => $offers->map(fn($offer) => $this->formatOffer($offer)),
                'pagination' => [
                    'current_page' => $offers->currentPage(),
                    'last_page'    => $offers->lastPage(),
                    'per_page'     => $offers->perPage(),
                    'total'        => $offers->total(),
                ],
            ],
        ]);
    }

    /**
     * List offers by shop (public)
     */
    public function shopOffers($shopId)
    {
        $shop = Shop::where('status', 'approved')->find($shopId);

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found.',
            ], 404);
        }

        $offers = Offer::where('shop_id', $shopId)
            ->where('is_active', true)
            ->where('end_date', '>=', Carbon::today())
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'shop' => [
                    'id'        => $shop->id,
                    'shop_name' => $shop->shop_name,
                ],
                'offers'     => $offers->map(fn($offer) => $this->formatOffer($offer)),
                'pagination' => [
                    'current_page' => $offers->currentPage(),
                    'last_page'    => $offers->lastPage(),
                    'total'        => $offers->total(),
                ],
            ],
        ]);
    }

    /**
     * View single offer (public)
     */
    public function show($id)
    {
        $offer = Offer::with('shop:id,shop_name,city,latitude,longitude')
            ->where('is_active', true)
            ->find($id);

        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found.',
            ], 404);
        }

        // Increment view count
        $offer->increment('views_count');

        return response()->json([
            'success' => true,
            'data'    => [
                'offer' => $this->formatOffer($offer),
            ],
        ]);
    }

    /**
     * Update offer (shop owner only)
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

        $offer = Offer::where('shop_id', $shop->id)->find($id);
        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found.',
            ], 404);
        }

        $validated = $request->validate([
            'title'               => 'sometimes|string|max:150',
            'description'         => 'nullable|string|max:1000',
            'original_price'      => 'nullable|numeric|min:0',
            'discount_price'      => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'start_date'          => 'sometimes|date',
            'end_date'            => 'sometimes|date|after:start_date',
            'is_active'           => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('offers', 'public');
        }

        $offer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Offer updated successfully.',
            'data'    => [
                'offer' => $this->formatOffer($offer->fresh()),
            ],
        ]);
    }

    /**
     * Delete offer (shop owner only)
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

        $offer = Offer::where('shop_id', $shop->id)->find($id);
        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found.',
            ], 404);
        }

        $offer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Offer deleted successfully.',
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
     * Format offer response
     */
    private function formatOffer(Offer $offer): array
    {
        return [
            'id'                  => $offer->id,
            'shop_id'             => $offer->shop_id,
            'shop_name'           => $offer->shop->shop_name ?? null,
            'title'               => $offer->title,
            'description'         => $offer->description,
            'original_price'      => $offer->original_price,
            'discount_price'      => $offer->discount_price,
            'discount_percentage' => $offer->discount_percentage,
            'image_url'           => $offer->image_url,
            'start_date'          => $offer->start_date->toDateString(),
            'end_date'            => $offer->end_date->toDateString(),
            'is_active'           => $offer->is_active,
            'is_expired'          => $offer->is_expired,
            'is_running'          => $offer->is_running,
            'views_count'         => $offer->views_count,
            'created_at'          => $offer->created_at->toDateTimeString(),
        ];
    }
}