<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AddonController extends Controller
{
    public function index(): View
    {
        return view('admin.addons.index', [
            'addons' => Addon::query()->withCount('products')->ordered()->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('addons', 'public');
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        Addon::create($data);

        return back()->with('success', 'Addon created.');
    }

    public function update(Request $request, Addon $addon): RedirectResponse
    {
        $data = $this->validated($request, $addon);

        if ($request->hasFile('image')) {
            if ($addon->image) {
                Storage::disk('public')->delete($addon->image);
            }

            $data['image'] = $request->file('image')->store('addons', 'public');
        }

        if ($request->boolean('remove_image') && $addon->image) {
            Storage::disk('public')->delete($addon->image);
            $data['image'] = null;
        }

        if ($data['name'] !== $addon->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $addon->id);
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        $addon->update($data);

        return back()->with('success', 'Addon updated.');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        if ($addon->image) {
            Storage::disk('public')->delete($addon->image);
        }

        $addon->delete();

        return back()->with('success', 'Addon deleted.');
    }

    private function validated(Request $request, ?Addon $addon = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('addons', 'name')->ignore($addon?->id)],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'addon';
        $slug = $base;
        $counter = 2;

        while (Addon::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}