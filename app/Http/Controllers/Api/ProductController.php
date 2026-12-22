<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Get products with NoSQL filtering & search (FR-003).
     */
    public function index(Request $request)
    {
        $query = Product::query();

        // Search by name (support both `search` per PRD and legacy `q`)
        $keyword = $request->input('search', $request->input('q'));
        if (!empty($keyword)) {
            $escaped = preg_quote($keyword, '/');
            $query->where(function ($sub) use ($escaped) {
                $sub->where('name', 'regex', "/{$escaped}/i")
                    ->orWhere('category', 'regex', "/{$escaped}/i")
                    ->orWhere('brand', 'regex', "/{$escaped}/i");
            });
        }

        // Filter by category (mendukung banyak kategori dipisah koma)
        if ($request->filled('category') && $request->category !== 'Semua') {
            $categories = array_values(array_filter(array_map('trim', explode(',', (string) $request->category))));
            if (count($categories) > 1) {
                $query->whereIn('category', $categories);
            } elseif (count($categories) === 1) {
                $query->where('category', $categories[0]);
            }
        }

        // Filter by type (prebuilt_pc or sparepart)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by brand (mendukung banyak brand dipisah koma)
        if ($request->filled('brand')) {
            $brands = array_values(array_filter(array_map('trim', explode(',', (string) $request->brand))));
            if (count($brands) > 1) {
                $query->whereIn('brand', $brands);
            } elseif (count($brands) === 1) {
                $query->where('brand', $brands[0]);
            }
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (int) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (int) $request->max_price);
        }

        // Filter by embedded specs (for Builder-compatible filtering)
        if ($request->filled('socket')) {
            $query->where('specs.socket', $request->socket);
        }
        if ($request->filled('ramType')) {
            $query->where('specs.ramType', strtoupper($request->ramType));
        }

        // Status filter (only Active by default for public catalog)
        if (!$request->boolean('include_drafts')) {
            $query->where('status', '!=', 'Draft');
        }

        // Sorting (support PRD `lowest|highest` plus legacy `price_asc|price_desc`)
        $sortBy = $request->get('sort', 'created_at');
        $order = $request->get('order', 'desc');

        if (in_array($sortBy, ['price_asc', 'lowest'])) {
            $query->orderBy('price', 'asc');
        } elseif (in_array($sortBy, ['price_desc', 'highest'])) {
            $query->orderBy('price', 'desc');
        } else {
            $query->orderBy('created_at', $order === 'asc' ? 'asc' : 'desc');
        }

        $perPage = (int) $request->get('per_page', $request->get('limit', 12));
        $perPage = max(1, min($perPage, 500));
        $page = max(1, (int) $request->get('page', 1));

        $total = (clone $query)->count();
        $products = $query->skip(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'success' => true,
            'count' => $products->count(),
            'data' => $products,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * Daftar brand (dan kategori) untuk filter katalog tanpa perlu mengambil semua produk.
     */
    public function facets(Request $request)
    {
        $type = $request->input('type', 'sparepart');
        $query = Product::query()->where('status', '!=', 'Draft');
        if ($type && $type !== 'Semua') {
            $query->where('type', $type);
        }

        $rows = $query->get(['brand', 'category']);
        $brands = $rows->pluck('brand')
            ->map(fn ($brand) => trim((string) $brand))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
        $categories = $rows->pluck('category')
            ->map(fn ($category) => trim((string) $category))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'brands' => $brands,
                'categories' => $categories,
            ],
        ]);
    }

    /**
     * Get single product detail with embedded benchmarks & specs (FR-005).
     */
    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }
}

