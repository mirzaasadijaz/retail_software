<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by create and update. "quantity" is only accepted on create, as opening
 * stock; afterwards it changes through stock movements.
 */
class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.config('retail.max_price')],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique(Product::class)->ignore($product)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $product) {
            $rules['quantity'] = ['required', 'integer', 'min:0', 'max:'.config('retail.max_quantity')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'This SKU is already used by another product (archived products count too).',
        ];
    }
}
