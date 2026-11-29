<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Review;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $banners = Banner::query()->active()->ordered()->get();

        $categories = Category::query()
            ->active()
            ->ordered()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)->where('is_available', true)])
            ->get();

        $featured = \App\Models\Product::query()
            ->with('category')
            ->withAvg('reviews as reviews_avg_rating', 'rating')
            ->active()
            ->featured()
            ->sorted()
            ->limit(8)
            ->get();

        $latest = \App\Models\Product::query()
            ->with('category')
            ->active()
            ->sorted()
            ->skip($featured->count())
            ->limit(8)
            ->get();

        $bestsellers = \App\Models\Product::query()
            ->with('category')
            ->active()
            ->orderByDesc('sold')
            ->limit(4)
            ->get();

        $reviews = Review::query()
            ->approved()
            ->featured()
            ->latest()
            ->limit(6)
            ->get();

        if ($reviews->count() < 3) {
            $reviews = Review::query()->approved()->latest()->limit(6)->get();
        }

        $zones = DeliveryZone::query()->active()->ordered()->get();

        return view('home', compact(
            'banners',
            'categories',
            'featured',
            'latest',
            'bestsellers',
            'reviews',
            'zones'
        ));
    }

    public function offers(): View
    {
        $offers = \App\Models\Product::query()
            ->with('category')
            ->active()
            ->whereNotNull('discount_price')
            ->whereColumn('discount_price', '<', 'price')
            ->orderByDesc(
                \Illuminate\Support\Facades\DB::raw('(price - discount_price) / price')
            )
            ->limit(24)
            ->get();

        return view('offers', compact('offers'));
    }

    public function about(): View
    {
        return view('about');
    }

    public function delivery(): View
    {
        $zones = DeliveryZone::query()->active()->ordered()->get();

        return view('delivery', compact('zones'));
    }

    public function contact(): View
    {
        return view('contact');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        \App\Models\ContactMessage::create($data);

        return back()->with('success', 'Thanks! Your message has been received. We will call you back shortly.');
    }

    public function newsletter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);

        Subscriber::firstOrCreate(['email' => strtolower($data['email'])], ['is_active' => true]);

        return back()->with('success', 'You are subscribed! Watch out for special offers.');
    }
}