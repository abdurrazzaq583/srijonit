<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function reviews(): View
    {
        return view('admin.reviews.index', [
            'reviews' => Review::query()->with('product')->latest()->paginate(15),
        ]);
    }

    public function toggleReview(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('success', $review->is_approved ? 'Review approved.' : 'Review hidden.');
    }

    public function featureReview(Review $review): RedirectResponse
    {
        $review->update(['is_featured' => ! $review->is_featured]);

        return back()->with('success', $review->is_featured ? 'Review featured.' : 'Feature removed.');
    }

    public function destroyReview(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }

    public function messages(): View
    {
        return view('admin.messages.index', [
            'messages' => ContactMessage::query()->latest()->paginate(15),
        ]);
    }

    public function readMessage(ContactMessage $message): RedirectResponse
    {
        $message->update(['is_read' => ! $message->is_read]);

        return back();
    }

    public function destroyMessage(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }

    public function coupons(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest()->paginate(15),
        ]);
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:coupons,code'],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0', 'max:999999'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:999999'],
            'max_discount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = Str::upper($data['code']);
        $data['is_active'] = $request->boolean('is_active');

        Coupon::create($data);

        return back()->with('success', 'Coupon created.');
    }

    public function updateCoupon(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0', 'max:999999'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:999999'],
            'max_discount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $coupon->update($data);

        return back()->with('success', 'Coupon updated.');
    }

    public function destroyCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    public function zones(): View
    {
        return view('admin.zones.index', [
            'zones' => DeliveryZone::query()->ordered()->paginate(20),
        ]);
    }

    public function storeZone(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'areas' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(['inside', 'outside'])],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999'],
            'estimated_time' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        DeliveryZone::create($data);

        return back()->with('success', 'Delivery zone created.');
    }

    public function updateZone(Request $request, DeliveryZone $zone): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'areas' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(['inside', 'outside'])],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999'],
            'estimated_time' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($data['name'] !== $zone->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $zone->id);
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        $zone->update($data);

        return back()->with('success', 'Delivery zone updated.');
    }

    public function destroyZone(DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        return back()->with('success', 'Delivery zone deleted.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'zone';
        $slug = $base;
        $counter = 2;

        while (DeliveryZone::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}