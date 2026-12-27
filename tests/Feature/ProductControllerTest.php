<?php

use App\Models\Product;

test('a product can be created with its relationships and variations', function () {
    $relatedProduct = Product::create([
        'name' => 'Leather Care',
        'category' => 'Accessories',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
    ]);

    $response = $this->post(route('products.store'), [
        'name' => 'High Heel',
        'category' => 'Shoes',
        'sku' => 'HEEL-001',
        'description' => 'Formal shoes',
        'weight' => '1.25',
        'height' => '8',
        'width' => '5',
        'length' => '12',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
        'upsells' => [(string) $relatedProduct->id],
        'cross_sells' => [],
        'attributes' => [
            [
                'name' => 'Brand',
                'values' => 'Apex, Lotto',
                'use_for_variations' => true,
            ],
        ],
        'variants' => [
            [
                'sku' => 'HEEL-001-APEX',
                'attributes' => ['Brand' => 'Apex'],
                'price' => '125.00',
                'stock' => '4',
            ],
        ],
    ]);

    $response->assertRedirect(route('products.index'));
    $response->assertSessionHasNoErrors();

    $product = Product::query()->where('sku', 'HEEL-001')->firstOrFail();

    $this->assertModelExists($product);
    $this->assertDatabaseHas('product_relations', [
        'product_id' => $product->id,
        'related_product_id' => $relatedProduct->id,
        'type' => 'upsell',
    ]);
    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'sku' => 'HEEL-001-APEX',
        'stock' => 4,
    ]);
    expect($product->attributes()->firstOrFail()->values)->toBe(['Apex', 'Lotto']);
});

test('a product can be updated without rejecting its existing SKUs', function () {
    $product = Product::create([
        'name' => 'Old name',
        'category' => 'Shoes',
        'sku' => 'HEEL-002',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
    ]);
    $product->variants()->create([
        'sku' => 'HEEL-002-BLACK',
        'attributes' => ['Color' => 'Black'],
        'price' => 100,
        'stock' => 2,
    ]);

    $response = $this->put(route('products.update', $product), [
        'name' => 'Updated name',
        'category' => 'Boots',
        'sku' => 'HEEL-002',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
        'upsells' => [],
        'cross_sells' => [],
        'attributes' => [
            [
                'name' => 'Color',
                'values' => 'Black, Brown',
                'use_for_variations' => true,
            ],
        ],
        'variants' => [
            [
                'sku' => 'HEEL-002-BLACK',
                'attributes' => ['Color' => 'Black'],
                'price' => '100',
                'stock' => '3',
            ],
        ],
    ]);

    $response->assertRedirect(route('products.index'));
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => 'Updated name',
        'category' => 'Boots',
        'sku' => 'HEEL-002',
    ]);
    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'sku' => 'HEEL-002-BLACK',
        'stock' => 3,
    ]);
    expect($product->fresh()->attributes()->firstOrFail()->values)->toBe([
        'Black',
        'Brown',
    ]);
});

test('a product cannot be created with a duplicate SKU', function () {
    Product::create([
        'name' => 'Existing product',
        'category' => 'Shoes',
        'sku' => 'DUPLICATE-001',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
    ]);

    $response = $this->from(route('products.create'))->post(route('products.store'), [
        'name' => 'Another product',
        'category' => 'Shoes',
        'sku' => 'DUPLICATE-001',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
    ]);

    $response->assertRedirect(route('products.create'));
    $response->assertSessionHasErrors('sku');
    expect(Product::query()->where('sku', 'DUPLICATE-001')->count())->toBe(1);
});

test('a product cannot contain duplicate variant SKUs', function () {
    $response = $this->from(route('products.create'))->post(route('products.store'), [
        'name' => 'Product with duplicate variants',
        'category' => 'Shoes',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
        'variants' => [
            ['sku' => 'DUPLICATE-VARIANT', 'attributes' => []],
            ['sku' => 'duplicate-variant', 'attributes' => []],
        ],
    ]);

    $response->assertRedirect(route('products.create'));
    $response->assertSessionHasErrors('variants.1.sku');
    $this->assertDatabaseMissing('products', [
        'name' => 'Product with duplicate variants',
    ]);
});

test('deleting a product removes its dependent data', function () {
    $product = Product::create([
        'name' => 'Product to delete',
        'category' => 'Shoes',
        'tax_status' => 'Taxable',
        'tax_class' => 'Standard',
    ]);
    $product->attributes()->create([
        'name' => 'Color',
        'values' => ['Black'],
        'use_for_variations' => true,
    ]);
    $product->variants()->create([
        'sku' => 'DELETE-001',
        'attributes' => ['Color' => 'Black'],
        'price' => 50,
        'stock' => 1,
    ]);

    $response = $this->delete(route('products.destroy', $product));

    $response->assertRedirect(route('products.index'));
    $this->assertDatabaseMissing('products', ['id' => $product->id]);
    $this->assertDatabaseMissing('product_attributes', ['product_id' => $product->id]);
    $this->assertDatabaseMissing('product_variants', ['product_id' => $product->id]);
});
