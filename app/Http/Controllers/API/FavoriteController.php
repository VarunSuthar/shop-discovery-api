<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Offer;
use App\Models\Shop;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Toggle favorite a shop
     */
    public function toggleShop(Request $request, $shopId)
    {
        $shop = Shop::where('status', 'approved')->find($shopId);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found.',
            ], 404);
        }

        $existing = Favorite::where('user_id', $request->user()->id)
            ->where('favoriteable_id', $shopId)
            ->where('favoriteable_type', Shop::class)
            ->first();

        if ($existing) {
            // Already favorited — remove it
            $existing->delete();
            return response()->json([
                'success'      => true,
                'message'      => 'Shop removed from favorites.',
                'is_favorited' => false,
            ]);
        }

        // Add to favorites
        Favorite::create([
            'user_id'          => $request->user()->id,
            'favoriteable_id'  => $shopId,
            'favoriteable_type'=> Shop::class,
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Shop added to favorites.',
            'is_favorited' => true,
        ], 201);
    }

    /**
     * Toggle favorite an offer
     */
    public function toggleOffer(Request $request, $offerId)
    {
        $offer = Offer::where('is_active', true)->find($offerId);
        if (!$offer) {
            return response()->json([
                'success' => false,
                'message' => 'Offer not found.',
            ], 404);
        }

        $existing = Favorite::where('user_id', $request->user()->id)
            ->where('favoriteable_id', $offerId)
            ->where('favoriteable_type', Offer::class)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'success'      => true,
                'message'      => 'Offer removed from favorites.',
                'is_favorited' => false,
            ]);
        }

        Favorite::create([
            'user_id'           => $request->user()->id,
            'favoriteable_id'   => $offerId,
            'favoriteable_type' => Offer::class,
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Offer added to favorites.',
            'is_favorited' => true,
        ], 201);
    }

    /**
     * Get all favorite shops
     */
    public function favoriteShops(Request $request)
    {
        $favorites = Favorite::with('favoriteable')
            ->where('user_id', $request->user()->id)
            ->where('favoriteable_type', Shop::class)
            ->latest()
            ->paginate(10);

        $shops = $favorites->map(function ($favorite) {
            $shop = $favorite->favoriteable;
            if (!$shop) return null;
            return [
                'favorite_id'    => $favorite->id,
                'id'             => $shop->id,
                'shop_name'      => $shop->shop_name,
                'owner_name'     => $shop->owner_name,
                'phone_number'   => $shop->phone_number,
                'shop_image_url' => $shop->shop_image_url,
                'city'           => $shop->city,
                'address'        => $shop->address,
                'latitude'       => $shop->latitude,
                'longitude'      => $shop->longitude,
                'average_rating' => $shop->average_rating,
                'total_reviews'  => $shop->total_reviews,
                'favorited_at'   => $favorite->created_at->toDateTimeString(),
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'favorite_shops' => $shops,
                'pagination'     => [
                    'current_page' => $favorites->currentPage(),
                    'last_page'    => $favorites->lastPage(),
                    'total'        => $favorites->total(),
                ],
            ],
        ]);
    }

    /**
     * Get all favorite offers
     */
    public function favoriteOffers(Request $request)
    {
        $favorites = Favorite::with('favoriteable.shop')
            ->where('user_id', $request->user()->id)
            ->where('favoriteable_type', Offer::class)
            ->latest()
            ->paginate(10);

        $offers = $favorites->map(function ($favorite) {
            $offer = $favorite->favoriteable;
            if (!$offer) return null;
            return [
                'favorite_id'         => $favorite->id,
                'id'                  => $offer->id,
                'title'               => $offer->title,
                'description'         => $offer->description,
                'original_price'      => $offer->original_price,
                'discount_price'      => $offer->discount_price,
                'discount_percentage' => $offer->discount_percentage,
                'image_url'           => $offer->image_url,
                'start_date'          => $offer->start_date->toDateString(),
                'end_date'            => $offer->end_date->toDateString(),
                'is_expired'          => $offer->is_expired,
                'is_running'          => $offer->is_running,
                'shop'                => $offer->shop ? [
                    'id'        => $offer->shop->id,
                    'shop_name' => $offer->shop->shop_name,
                    'city'      => $offer->shop->city,
                ] : null,
                'favorited_at' => $favorite->created_at->toDateTimeString(),
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'favorite_offers' => $offers,
                'pagination'      => [
                    'current_page' => $favorites->currentPage(),
                    'last_page'    => $favorites->lastPage(),
                    'total'        => $favorites->total(),
                ],
            ],
        ]);
    }

    /**
     * Check if shop is favorited
     */
    public function checkShop(Request $request, $shopId)
    {
        $isFavorited = Favorite::where('user_id', $request->user()->id)
            ->where('favoriteable_id', $shopId)
            ->where('favoriteable_type', Shop::class)
            ->exists();

        return response()->json([
            'success'      => true,
            'is_favorited' => $isFavorited,
        ]);
    }

    /**
     * Check if offer is favorited
     */
    public function checkOffer(Request $request, $offerId)
    {
        $isFavorited = Favorite::where('user_id', $request->user()->id)
            ->where('favoriteable_id', $offerId)
            ->where('favoriteable_type', Offer::class)
            ->exists();

        return response()->json([
            'success'      => true,
            'is_favorited' => $isFavorited,
        ]);
    }
}