<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->withCount('variants')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $products->through(fn (Product $product): array => [
            ...$product->toArray(),
            'image_url' => $this->imageUrl($product),
        ]);

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('products/create', $this->formOptions());
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = $this->storeImage($request);

        try {
            DB::transaction(function () use ($validated, $imagePath): void {
                $product = Product::create($this->productAttributes($validated, $imagePath));

                $this->syncProductDetails($product, $validated);
            });
        } catch (Throwable $exception) {
            if ($imagePath !== null && ! Storage::disk('public')->delete($imagePath)) {
                Log::warning('Failed to remove product image after product creation failed.', [
                    'path' => $imagePath,
                ]);
            }

            throw $exception;
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product): Response
    {
        $product->load(['attributes', 'variants', 'upsells', 'crossSells']);

        return Inertia::render('products/show', [
            'product' => $this->productFormData($product),
        ]);
    }

    public function edit(Product $product): Response
    {
        $product->load(['attributes', 'variants', 'upsells', 'crossSells']);

        return Inertia::render('products/edit', [
            ...$this->formOptions($product),
            'product' => $this->productFormData($product),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $newImagePath = $this->storeImage($request);
        $previousImagePath = $product->image;

        try {
            DB::transaction(function () use ($product, $validated, $newImagePath): void {
                $product->update($this->productAttributes(
                    $validated,
                    $newImagePath ?? $product->image,
                ));

                $this->syncProductDetails($product, $validated);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null && ! Storage::disk('public')->delete($newImagePath)) {
                Log::warning('Failed to remove replacement product image after update failed.', [
                    'path' => $newImagePath,
                    'product_id' => $product->id,
                ]);
            }

            throw $exception;
        }

        if ($newImagePath !== null && $previousImagePath !== null) {
            $this->deleteImage($previousImagePath, $product);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $imagePath = $product->image;

        DB::transaction(fn (): bool => $product->delete());

        if ($imagePath !== null) {
            $this->deleteImage($imagePath, $product);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * @return array{
     *     categories: Collection<int, string>,
     *     allProducts: \Illuminate\Database\Eloquent\Collection<int, Product>
     * }
     */
    private function formOptions(?Product $product = null): array
    {
        $categories = Product::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->merge(['Boots', 'Pumps', 'Sandals', 'Shoes', 'Sneakers'])
            ->unique()
            ->sort()
            ->values();

        $allProducts = Product::query()
            ->select(['id', 'name'])
            ->when($product, fn ($query) => $query->where('id', '!=', $product->id))
            ->orderBy('name')
            ->get();

        return compact('categories', 'allProducts');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function productAttributes(array $validated, ?string $imagePath): array
    {
        return [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'sku' => $validated['sku'] ?? null,
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'weight' => $validated['weight'] ?? 0,
            'height' => $validated['height'] ?? 0,
            'width' => $validated['width'] ?? 0,
            'length' => $validated['length'] ?? 0,
            'tax_status' => $validated['tax_status'],
            'tax_class' => $validated['tax_class'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncProductDetails(Product $product, array $validated): void
    {
        $this->syncRelatedProducts($product, $validated);

        $product->attributes()->delete();

        foreach ($validated['attributes'] ?? [] as $attribute) {
            $values = array_values(array_filter(
                array_map('trim', explode(',', $attribute['values'])),
                fn (string $value): bool => $value !== '',
            ));

            $product->attributes()->create([
                'name' => $attribute['name'],
                'values' => $values,
                'use_for_variations' => $attribute['use_for_variations'],
            ]);
        }

        $product->variants()->delete();

        foreach ($validated['variants'] ?? [] as $variant) {
            $product->variants()->create([
                'sku' => $variant['sku'] ?? null,
                'attributes' => $variant['attributes'] ?? [],
                'price' => $variant['price'] ?? 0,
                'stock' => $variant['stock'] ?? 0,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRelatedProducts(Product $product, array $validated): void
    {
        DB::table('product_relations')
            ->where('product_id', $product->id)
            ->delete();

        $relations = [];

        foreach ([
            'upsells' => 'upsell',
            'cross_sells' => 'cross_sell',
        ] as $field => $type) {
            foreach ($validated[$field] ?? [] as $relatedProductId) {
                $relations[] = [
                    'product_id' => $product->id,
                    'related_product_id' => $relatedProductId,
                    'type' => $type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($relations !== []) {
            DB::table('product_relations')->insert($relations);
        }
    }

    private function storeImage(ProductRequest $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $imagePath = $request->file('image')?->store('products', 'public');

        if (! is_string($imagePath)) {
            throw new RuntimeException('Gambar produk gagal disimpan.');
        }

        return $imagePath;
    }

    /**
     * @return array<string, mixed>
     */
    private function productFormData(Product $product): array
    {
        return [
            ...$product->toArray(),
            'image_url' => $this->imageUrl($product),
            'upsells' => $product->upsells
                ->map(fn (Product $relatedProduct): array => [
                    'id' => $relatedProduct->id,
                    'name' => $relatedProduct->name,
                ])
                ->values(),
            'cross_sells' => $product->crossSells
                ->map(fn (Product $relatedProduct): array => [
                    'id' => $relatedProduct->id,
                    'name' => $relatedProduct->name,
                ])
                ->values(),
        ];
    }

    private function imageUrl(Product $product): ?string
    {
        if ($product->image === null) {
            return null;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($product->image);
    }

    private function deleteImage(string $imagePath, Product $product): void
    {
        if (! Storage::disk('public')->delete($imagePath)) {
            Log::warning('Failed to remove product image from public storage.', [
                'path' => $imagePath,
                'product_id' => $product->id,
            ]);
        }
    }
}
