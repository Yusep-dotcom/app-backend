<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;
        $relatedProductRules = ['integer', 'distinct', 'exists:products,id'];
        $variantSkuRule = Rule::unique('product_variants', 'sku');

        if ($productId !== null) {
            $relatedProductRules[] = Rule::notIn([$productId]);
            $variantSkuRule->where(
                fn (Builder $query) => $query->where('product_id', '!=', $productId),
            );
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($productId)],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'weight' => ['nullable', 'numeric', 'between:0,999999.99'],
            'height' => ['nullable', 'numeric', 'between:0,999999.99'],
            'width' => ['nullable', 'numeric', 'between:0,999999.99'],
            'length' => ['nullable', 'numeric', 'between:0,999999.99'],
            'tax_status' => ['required', Rule::in(['Taxable', 'None'])],
            'tax_class' => ['required', Rule::in(['Standard', 'Reduced'])],
            'upsells' => ['nullable', 'array'],
            'upsells.*' => $relatedProductRules,
            'cross_sells' => ['nullable', 'array'],
            'cross_sells.*' => $relatedProductRules,
            'attributes' => ['nullable', 'array'],
            'attributes.*.name' => ['required', 'string', 'max:255'],
            'attributes.*.values' => ['required', 'string', 'regex:/[^,\s]/'],
            'attributes.*.use_for_variations' => ['required', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:255', $variantSkuRule],
            'variants.*.attributes' => ['nullable', 'array'],
            'variants.*.attributes.*' => ['required', 'string', 'max:255'],
            'variants.*.price' => ['nullable', 'numeric', 'between:0,9999999999.99'],
            'variants.*.stock' => ['nullable', 'integer', 'between:0,2147483647'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $variants = $this->input('variants', []);

                if (! is_array($variants)) {
                    return;
                }

                $seenSkus = [];

                foreach ($variants as $index => $variant) {
                    $sku = is_array($variant) && is_string($variant['sku'] ?? null)
                        ? trim($variant['sku'])
                        : '';

                    if ($sku === '') {
                        continue;
                    }

                    $normalizedSku = strtolower($sku);

                    if (isset($seenSkus[$normalizedSku])) {
                        $validator->errors()->add(
                            "variants.{$index}.sku",
                            'SKU variasi tidak boleh duplikat.',
                        );

                        continue;
                    }

                    $seenSkus[$normalizedSku] = true;
                }
            },
        ];
    }
}
