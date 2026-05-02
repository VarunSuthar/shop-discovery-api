<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Get nearby shops using Haversine formula
     */
    public function nearbyShops(Request $request)
    {
        $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius'    => 'nullable|numeric|min:1|max:100',
        ]);

        $lat    = $request->latitude;
        $lng    = $request->longitude;
        $radius = $request->radius ?? 10; // Default 10 km

        /*
         * Haversine Formula in raw SQL
         * Calculates distance in kilometers between two lat/lng points
         */
        $shops = Shop::where('status', 'approved')
            ->selectRaw("
                *,
                (6371 * ACOS(
                    COS(RADIANS(?)) *
                    COS(RADIANS(latitude)) *
                    COS(RADIANS(longitude) - RADIANS(?)) +
                    SIN(RADIANS(?)) *
                    SIN(RADIANS(latitude))
                )) AS distance
            ", [$lat, $lng, $lat])
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->withCount(['items', 'offers'])
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'your_location' => [
                    'latitude'  => $lat,
                    'longitude' => $lng,
                ],
                'radius_km' => $radius,
                'shops'     => $shops->map(fn($shop) => $this->formatShop($shop)),
                'pagination' => [
                    'current_page' => $shops->currentPage(),
                    'last_page'    => $shops->lastPage(),
                    'total'        => $shops->total(),
                ],
            ],
        ]);
    }

    /**
     * Get shops by city
     */
    public function shopsByCity(Request $request)
    {
        $request->validate([
            'city' => 'required|string|max:100',
        ]);

        $city = trim($request->city);

        $shops = Shop::where('status', 'approved')
            ->where('city', 'LIKE', "%{$city}%")
            ->withCount(['items', 'offers'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'city'  => $city,
                'shops' => $shops->map(fn($shop) => $this->formatShop($shop)),
                'pagination' => [
                    'current_page' => $shops->currentPage(),
                    'last_page'    => $shops->lastPage(),
                    'total'        => $shops->total(),
                ],
            ],
        ]);
    }

    /**
     * Get nearby offers using Haversine formula
     */
    public function nearbyOffers(Request $request)
    {
        $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius'    => 'nullable|numeric|min:1|max:100',
        ]);

        $lat    = $request->latitude;
        $lng    = $request->longitude;
        $radius = $request->radius ?? 10;

        // Get nearby approved shops first
        $nearbyShopIds = Shop::where('status', 'approved')
            ->selectRaw("
                id,
                (6371 * ACOS(
                    COS(RADIANS(?)) *
                    COS(RADIANS(latitude)) *
                    COS(RADIANS(longitude) - RADIANS(?)) +
                    SIN(RADIANS(?)) *
                    SIN(RADIANS(latitude))
                )) AS distance
            ", [$lat, $lng, $lat])
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->pluck('id');

        // Get active offers from those shops
        $offers = \App\Models\Offer::with('shop:id,shop_name,city,latitude,longitude')
            ->whereIn('shop_id', $nearbyShopIds)
            ->where('is_active', true)
            ->where('end_date', '>=', now()->toDateString())
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'your_location' => [
                    'latitude'  => $lat,
                    'longitude' => $lng,
                ],
                'radius_km' => $radius,
                'offers'    => $offers->map(fn($offer) => [
                    'id'                  => $offer->id,
                    'title'               => $offer->title,
                    'description'         => $offer->description,
                    'discount_percentage' => $offer->discount_percentage,
                    'discount_price'      => $offer->discount_price,
                    'original_price'      => $offer->original_price,
                    'image_url'           => $offer->image_url,
                    'start_date'          => $offer->start_date->toDateString(),
                    'end_date'            => $offer->end_date->toDateString(),
                    'is_running'          => $offer->is_running,
                    'shop'                => $offer->shop ? [
                        'id'        => $offer->shop->id,
                        'shop_name' => $offer->shop->shop_name,
                        'city'      => $offer->shop->city,
                        'latitude'  => $offer->shop->latitude,
                        'longitude' => $offer->shop->longitude,
                    ] : null,
                ]),
                'pagination' => [
                    'current_page' => $offers->currentPage(),
                    'last_page'    => $offers->lastPage(),
                    'total'        => $offers->total(),
                ],
            ],
        ]);
    }

    /**
     * Get list of all available cities
     */
    public function availableCities()
    {
        $cities = Shop::where('status', 'approved')
            ->whereNotNull('city')
            ->selectRaw('city, COUNT(*) as shops_count')
            ->groupBy('city')
            ->orderByDesc('shops_count')
            ->get()
            ->map(fn($shop) => [
                'city'        => $shop->city,
                'shops_count' => $shop->shops_count,
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'cities' => $cities,
            ],
        ]);
    }

    /**
     * Format shop response
     */
    private function formatShop(Shop $shop): array
    {
        return [
            'id'             => $shop->id,
            'shop_name'      => $shop->shop_name,
            'owner_name'     => $shop->owner_name,
            'phone_number'   => $shop->phone_number,
            'shop_image_url' => $shop->shop_image_url,
            'latitude'       => $shop->latitude,
            'longitude'      => $shop->longitude,
            'city'           => $shop->city,
            'address'        => $shop->address,
            'distance_km'    => isset($shop->distance)
                                ? round($shop->distance, 2)
                                : null,
            'items_count'    => $shop->items_count ?? 0,
            'offers_count'   => $shop->offers_count ?? 0,
        ];
    }
}