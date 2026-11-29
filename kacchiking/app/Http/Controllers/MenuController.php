<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->active()->ordered()->get();

        $query = Product::query()
            ->with('category')
            ->withAvg('reviews as avg_rating', 'rating')
            ->active();

        if ($request->filled('category')) {
            $category = Category::query()->active()->where('slug', $request->string('category'))->first();

            abort_if(! $category, 404);

            $query->where('category_id', $category->id);
        }

        if ($request->filled('q')) {
            $query->search(trim((string) $request->string('q')));
        }

        if ($request->filled('meat')) {
            $query->whereIn('meat_type', (array) $request->input('meat'));
        }

        if ($request->filled('spice')) {
            $query->where('spice_level', (int) $request->input('spice'));
        }

        $query->priceBetween(
            $request->filled('min') ? (float) $request->input('min') : null,
            $request->filled('max') ? (float) $request->input('max') : null,
        );

        if ($request->input('sort') === 'price_asc') {
            $query->orderByRaw('COALESCE(discount_price, price) ASC');
        } elseif ($request->input('sort') === 'price_desc') {
            $query->orderByRaw('COALESCE(discount_price, price) DESC');
        } elseif ($request->input('sort') === 'popular') {
            $query->orderByDesc('sold');
        } elseif ($request->input('sort') === 'rating') {
            $query->orderByDesc('avg_rating');
        } else {
            $query->sorted();
        }

        $products = $query->paginate(12)->withQueryString();

        return view('menu.index', compact('categories', 'products'));
    }

    public function show(Product $product): View
    {
        abort_if(! $product->is_active, 404);

        $product->loadMissing(['addons', 'images'])
            ->loadAvg('reviews as avg_rating', 'rating')
            ->loadCount('reviews');

        $product->increment('views');

        $related = Product::query()
            ->with('category')
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->sorted()
            ->limit(6)
            ->get();

        if ($related->count() < 3) {
            $related = Product::query()
                ->with('category')
                ->active()
                ->whereKeyNot($product->id)
                ->sorted()
                ->limit(6)
                ->get();
        }

        $reviews = Review::query()
            ->approved()
            ->where('product_id', $product->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('menu.show', compact('product', 'related', 'reviews'));
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $exists = Review::query()
            ->where('product_id', $product->id)
            ->where('user_id', $request->user()?->id)
            ->when(! $request->user(), fn ($q) => $q->whereNull('user_id'))
            ->exists();

        abort_if($request->user() && $exists, 422, 'You already reviewed this item.');

        Review::create($data + [
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Thanks for your review! It will appear after approval.');
    }
}