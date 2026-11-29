<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()->with('category')->withCount(['reviews', 'orderItems']);

        if ($request->filled('q')) {
            $query->search(trim((string) $request->string('q')));
        }

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        } elseif ($request->input('status') === 'out') {
            $query->where('is_available', false);
        } elseif ($request->input('status') === 'featured') {
            $query->where('is_featured', true);
        }

        if ($request->input('sort') === 'price_asc') {
            $query->orderBy('price');
        } elseif ($request->input('sort') === 'price_desc') {
            $query->orderByDesc('price');
        } elseif ($request->input('sort') === 'sold') {
            $query->orderByDesc('sold');
        } elseif ($request->input('sort') === 'new') {
            $query->latest();
        } else {
            $query->orderByDesc('is_featured')->orderBy('name');
        }

        $products = $query->paginate(15)->withQueryString();

        $categories = Category::query()->ordered()->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product([
                'spice_level' => 2,
                'salt_level' => 2,
                'preparation_time' => 30,
                'is_spicy' => true,
                'is_active' => true,
                'is_available' => true,
                'is_featured' => false,
            ]),
            'categories' => Category::query()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name'], null);
        $data['sku'] = $data['sku'] ?: 'KK-' . strtoupper(Str::random(6));

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);
        $product->addons()->sync($request->input('addons', []));
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $product->load('images', 'addons');

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->ordered()->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $request->file('image')->store('products', 'public');
        }

        if ($request->boolean('remove_image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = null;
        }

        if ($data['name'] !== $product->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
        }

        $product->update($data);
        $product->addons()->sync($request->input('addons', []));
        $this->syncGallery($request, $product);

        return back()->with('success', 'Product updated successfully.');
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return back()->with('success', $product->is_active ? 'Product activated.' : 'Product hidden.');
    }

    public function availability(Product $product): RedirectResponse
    {
        $product->update([
            'is_available' => ! $product->is_available,
        ]);

        return back()->with(
            'success',
            $product->is_available ? 'Marked as available.' : 'Marked as sold out.'
        );
    }

    public function feature(Product $product): RedirectResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('success', $product->is_featured ? 'Added to featured.' : 'Removed from featured.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function deleteImage(int $imageId): RedirectResponse
    {
        $image = \App\Models\ProductImage::findOrFail($imageId);

        Storage::disk('public')->delete($image->image);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:8000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'spice_level' => ['required', 'integer', 'min:1', 'max:4'],
            'salt_level' => ['required', 'integer', 'min:1', 'max:4'],
            'serving_size' => ['nullable', 'string', 'max:60'],
            'preparation_time' => ['required', 'integer', 'min:5', 'max:240'],
            'meat_type' => ['nullable', 'string', 'max:40'],
            'tags' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_featured' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'is_spicy' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:6'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['exists:addons,id'],
        ]);

        if ($request->filled('discount_price') && (float) $request->input('discount_price') >= (float) $request->input('price')) {
            $data['discount_price'] = null;
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_available'] = $request->boolean('is_available');
        $data['is_active'] = $request->boolean('is_active');
        $data['is_spicy'] = $request->boolean('is_spicy');
        $data['tags'] = $request->filled('tags')
            ? array_values(array_filter(array_map('trim', explode(',', (string) $request->input('tags')))))
            : null;
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        return $data;
    }

    private function syncGallery(Request $request, Product $product): void
    {
        foreach ((array) $request->file('gallery', []) as $index => $file) {
            $product->images()->create([
                'image' => $file->store('products/gallery', 'public'),
                'sort_order' => $index,
            ]);
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $counter = 2;

        while (Product::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}