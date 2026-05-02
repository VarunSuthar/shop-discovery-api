<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /**
     * List all shops (any status) — Admin only
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $shops = Shop::where('status', $status)
            ->with('owner:id,name,email')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => [
                'shops' => $shops->items(),
                'pagination' => [
                    'current_page' => $shops->currentPage(),
                    'last_page'    => $shops->lastPage(),
                    'total'        => $shops->total(),
                ],
            ],
        ]);
    }

    /**
     * Approve a shop
     */
    public function approve(Request $request, $id)
    {
        $shop = Shop::findOrFail($id);

        if ($shop->status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Shop is already approved.',
            ], 422);
        }

        $shop->update([
            'status'           => 'approved',
            'rejection_reason' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Shop '{$shop->shop_name}' has been approved.",
            'data'    => ['shop' => $shop],
        ]);
    }

    /**
     * Reject a shop
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $shop = Shop::findOrFail($id);

        $shop->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Shop '{$shop->shop_name}' has been rejected.",
            'data'    => ['shop' => $shop],
        ]);
    }
}