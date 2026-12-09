<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Public list of reviews (supports ?productId=).
     */
    public function index(Request $request)
    {
        $query = Review::query();
        if ($request->filled('productId')) {
            $query->where('productId', $request->productId);
        }
        $reviews = $query->orderBy('created_at', 'desc')->limit(100)->get();

        return response()->json([
            'success' => true,
            'count' => $reviews->count(),
            'data' => $reviews,
        ]);
    }

    /**
     * Submit a review (authenticated user, FR-007).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'productId' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        $product = Product::find($validated['productId']);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 422);
        }

        $user = auth('api')->user();
        $userId = (string) $user->_id;
        $email = strtolower(trim((string) ($user->email ?? '')));
        $productId = (string) $product->_id;

        // Ulasan hanya untuk produk yang benar-benar dibeli (pesanan diproses/dikirim/selesai).
        $orders = Order::where('userId', $userId)->get();
        if ($orders->isEmpty() && $email !== '') {
            $orders = Order::where('customerEmail', $email)->get();
        }

        $purchased = $orders->contains(function ($order) use ($productId) {
            $status = strtolower(trim((string) ($order->status ?? '')));
            if (!in_array($status, ['diproses', 'dikirim', 'selesai'], true)) {
                return false;
            }
            $items = is_array($order->items) ? $order->items : [];
            foreach ($items as $item) {
                if ((string) ($item['productId'] ?? '') === $productId) {
                    return true;
                }
            }
            return false;
        });

        if (!$purchased) {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya bisa ditulis setelah kamu membeli produk ini dan pesanan diproses.',
            ], 422);
        }

        $alreadyReviewed = Review::where('userId', $userId)->where('productId', $productId)->exists();
        if ($alreadyReviewed) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah pernah mengulas produk ini.',
            ], 422);
        }

        $review = Review::create([
            'userId' => $userId,
            'userName' => $user->name,
            'productId' => $productId,
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dikirim.',
            'data' => $review,
        ], 201);
    }
}
