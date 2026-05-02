<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Offer;
use App\Models\Shop;
use App\Models\SearchLog;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Main Search — search items + shops by keyword
     */
    public function search(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:100',
        ]);

        $keyword = trim($request->keyword);
        $userId  = $request->user()?->id;

        // Search matching items
        $items = Item::with('shop:id,shop_name,city,latitude,longitude,status')
            ->whereHas('shop', fn($q) => $q->where('status', 'approved'))
            ->where(function ($query) use ($keyword) {
                $query->where('name', 'LIKE', "%{$keyword}%")
                      ->orWhere('category', 'LIKE', "%{$keyword}%")
                      ->orWhere('description', 'LIKE', "%{$keyword}%");
            })
            ->where('is_available', true)
            ->limit(20)
            ->get();

        // Search matching shops
        $shops = Shop::where('status', 'approved')
            ->where(function ($query) use ($keyword) {
                $query->where('shop_name', 'LIKE', "%{$keyword}%")
                      ->orWhere('city', 'LIKE', "%{$keyword}%")
                      ->orWhere('address', 'LIKE', "%{$keyword}%");
            })
            ->withCount(['items', 'offers'])
            ->limit(10)
            ->get();

        // Search matching offers
        $offers = Offer::with('shop:id,shop_name,city')
            ->whereHas('shop', fn($q) => $q->where('status', 'approved'))
            ->where('is_active', true)
            ->where('end_date', '>=', now()->toDateString())
            ->where(function ($query) use ($keyword) {
                $query->where('title', 'LIKE', "%{$keyword}%")
                      ->orWhere('description', 'LIKE', "%{$keyword}%");
            })
            ->limit(10)
            ->get();

        $totalResults = $items->count() + $shops->count() + $offers->count();

        // Log the search
        SearchLog::create([
            'keyword'       => strtolower($keyword),
            'user_id'       => $userId,
            'results_count' => $totalResults,
        ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'keyword'       => $keyword,
                'total_results' => $totalResults,
                'results'       => [
                    'shops'  => $shops->map(fn($shop) => $this->formatShop($shop)),
                    'items'  => $items->map(fn($item) => $this->formatItem($item)),
                    'offers' => $offers->map(fn($offer) => $this->formatOffer($offer)),
                ],
                'counts' => [
                    'shops'  => $shops->count(),
                    'items'  => $items->count(),
                    'offers' => $offers->count(),
                ],
            ],
        ]);
    }

    /**
     * Search Suggestions — as user types
     */
    public function suggestions(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:100',
        ]);

        $keyword = trim($request->keyword);

        // Get item name suggestions
        $itemSuggestions = Item::whereHas('shop', fn($q) => $q->where('status', 'approved'))
            ->where('name', 'LIKE', "%{$keyword}%")
            ->where('is_available', true)
            ->distinct()
            ->limit(5)
            ->pluck('name');

        // Get shop name suggestions
        $shopSuggestions = Shop::where('status', 'approved')
            ->where('shop_name', 'LIKE', "%{$keyword}%")
            ->limit(5)
            ->pluck('shop_name');

        // Get category suggestions
        $categorySuggestions = Item::whereHas('shop', fn($q) => $q->where('status', 'approved'))
            ->where('category', 'LIKE', "%{$keyword}%")
            ->whereNotNull('category')
            ->distinct()
            ->limit(3)
            ->pluck('category');

        // Merge all suggestions
        $suggestions = collect()
            ->merge($itemSuggestions)
            ->merge($shopSuggestions)
            ->merge($categorySuggestions)
            ->unique()
            ->values()
            ->take(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'keyword'     => $keyword,
                'suggestions' => $suggestions,
            ],
        ]);
    }

    /**
     * Popular Searches
     */
    public function popularSearches()
    {
        $popular = SearchLog::select('keyword')
            ->selectRaw('COUNT(*) as search_count')
            ->selectRaw('AVG(results_count) as avg_results')
            ->groupBy('keyword')
            ->orderByDesc('search_count')
            ->limit(10)
            ->get()
            ->map(fn($log) => [
                'keyword'      => $log->keyword,
                'search_count' => $log->search_count,
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'popular_searches' => $popular,
            ],
        ]);
    }

    /**
     * Search only shops
     */
    public function searchShops(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:100',
        ]);

        $keyword = trim($request->keyword);

        $shops = Shop::where('status', 'approved')
            ->where(function ($query) use ($keyword) {
                $query->where('shop_name', 'LIKE', "%{$keyword}%")
                      ->orWhere('city', 'LIKE', "%{$keyword}%")
                      ->orWhere('address', 'LIKE', "%{$keyword}%");
            })
            ->withCount(['items', 'offers'])
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'keyword' => $keyword,
                'shops'   => $shops->map(fn($shop) => $this->formatShop($shop)),
                'pagination' => [
                    'current_page' => $shops->currentPage(),
                    'last_page'    => $shops->lastPage(),
                    'total'        => $shops->total(),
                ],
            ],
        ]);
    }

    /**
     * Search only items
     */
    public function searchItems(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|min:1|max:100',
        ]);

        $keyword = trim($request->keyword);

        $items = Item::with('shop:id,shop_name,city,latitude,longitude,status')
            ->whereHas('shop', fn($q) => $q->where('status', 'approved'))
            ->where(function ($query) use ($keyword) {
                $query->where('name', 'LIKE', "%{$keyword}%")
                      ->orWhere('category', 'LIKE', "%{$keyword}%")
                      ->orWhere('description', 'LIKE', "%{$keyword}%");
            })
            ->where('is_available', true)
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'keyword' => $keyword,
                'items'   => $items->map(fn($item) => $this->formatItem($item)),
                'pagination' => [
                    'current_page' => $items->currentPage(),
                    'last_page'    => $items->lastPage(),
                    'total'        => $items->total(),
                ],
            ],
        ]);
    }

    // ─── Formatters ────────────────────────────────────────────

    private function formatShop(Shop $shop): array
    {
        return [
            'id'           => $shop->id,
            'shop_name'    => $shop->shop_name,
            'owner_name'   => $shop->owner_name,
            'city'         => $shop->city,
            'address'      => $shop->address,
            'latitude'     => $shop->latitude,
            'longitude'    => $shop->longitude,
            'shop_image_url' => $shop->shop_image_url,
            'items_count'  => $shop->items_count ?? 0,
            'offers_count' => $shop->offers_count ?? 0,
        ];
    }

    private function formatItem(Item $item): array
    {
        return [
            'id'          => $item->id,
            'name'        => $item->name,
            'price'       => $item->price,
            'category'    => $item->category,
            'description' => $item->description,
            'image_url'   => $item->image_url,
            'shop'        => $item->shop ? [
                'id'        => $item->shop->id,
                'shop_name' => $item->shop->shop_name,
                'city'      => $item->shop->city,
                'latitude'  => $item->shop->latitude,
                'longitude' => $item->shop->longitude,
            ] : null,
        ];
    }

    private function formatOffer(Offer $offer): array
    {
        return [
            'id'                  => $offer->id,
            'title'               => $offer->title,
            'description'         => $offer->description,
            'original_price'      => $offer->original_price,
            'discount_price'      => $offer->discount_price,
            'discount_percentage' => $offer->discount_percentage,
            'image_url'           => $offer->image_url,
            'start_date'          => $offer->start_date->toDateString(),
            'end_date'            => $offer->end_date->toDateString(),
            'is_running'          => $offer->is_running,
            'shop'                => $offer->shop ? [
                'id'        => $offer->shop->id,
                'shop_name' => $offer->shop->shop_name,
                'city'      => $offer->shop->city,
            ] : null,
        ];
    }
}