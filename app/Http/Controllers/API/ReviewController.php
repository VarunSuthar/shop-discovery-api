<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Shop;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Add or Update review for a shop
     */
    public function store(Request $request, $shopId)
    {
        // Check shop exists and is approved
        $shop = Shop::where('status', 'approved')->find($shopId);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found.',
            ], 404);
        }

        // Shop owner cannot review own shop
        if ($shop->owner_id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot review your own shop.',
            ], 403);
        }

        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Create or update review (one per user per shop)
        $review = Review::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'shop_id' => $shopId,
            ],
            [
                'rating'  => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Review submitted successfully.',
            'data'    => [
                'review' => $this->formatReview($review),
                'shop_stats' => [
                    'average_rating' => $shop->average_rating,
                    'total_reviews'  => $shop->total_reviews,
                ],
            ],
        ], 201);
    }

    /**
     * List all reviews for a shop (public)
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

        $reviews = Review::with('user:id,name')
            ->where('shop_id', $shopId)
            ->where('is_visible', true)
            ->latest()
            ->paginate(10);

        // Rating breakdown (1 to 5 stars)
        $breakdown = Review::where('shop_id', $shopId)
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->orderBy('rating', 'desc')
            ->get()
            ->mapWithKeys(fn($r) => [$r->rating . '_star' => $r->count]);

        return response()->json([
            'success' => true,
            'data'    => [
                'shop' => [
                    'id'             => $shop->id,
                    'shop_name'      => $shop->shop_name,
                    'average_rating' => $shop->average_rating,
                    'total_reviews'  => $shop->total_reviews,
                ],
                'rating_breakdown' => $breakdown,
                'reviews'          => $reviews->map(
                    fn($review) => $this->formatReview($review)
                ),
                'pagination' => [
                    'current_page' => $reviews->currentPage(),
                    'last_page'    => $reviews->lastPage(),
                    'total'        => $reviews->total(),
                ],
            ],
        ]);
    }

    /**
     * Get my review for a shop
     */
    public function myReview(Request $request, $shopId)
    {
        $review = Review::where('user_id', $request->user()->id)
            ->where('shop_id', $shopId)
            ->first();

        if (!$review) {
            return response()->json([
                'success' => false,
                'message' => 'You have not reviewed this shop yet.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'review' => $this->formatReview($review),
            ],
        ]);
    }

    /**
     * Delete my review
     */
    public function destroy(Request $request, $shopId)
    {
        $review = Review::where('user_id', $request->user()->id)
            ->where('shop_id', $shopId)
            ->first();

        if (!$review) {
            return response()->json([
                'success' => false,
                'message' => 'Review not found.',
            ], 404);
        }

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Review deleted successfully.',
        ]);
    }

    /**
     * Admin — Hide/Show a review
     */
    public function toggleVisibility(Request $request, $id)
    {
        $review = Review::findOrFail($id);
        $review->update(['is_visible' => !$review->is_visible]);

        return response()->json([
            'success' => true,
            'message' => 'Review visibility updated.',
            'data'    => [
                'review_id'  => $review->id,
                'is_visible' => $review->is_visible,
            ],
        ]);
    }

    /**
     * Format review response
     */
    private function formatReview(Review $review): array
    {
        return [
            'id'         => $review->id,
            'rating'     => $review->rating,
            'comment'    => $review->comment,
            'is_visible' => $review->is_visible,
            'user'       => $review->user ? [
                'id'   => $review->user->id,
                'name' => $review->user->name,
            ] : null,
            'created_at' => $review->created_at->toDateTimeString(),
            'updated_at' => $review->updated_at->toDateTimeString(),
        ];
    }
}