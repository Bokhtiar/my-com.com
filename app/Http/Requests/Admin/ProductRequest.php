<?php

namespace App\Http\Requests\Admin;

use App\Enums\OfferTag;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Only a category of this store
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('store_id', app(CurrentStore::class)->id())],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stock_original' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'offer_tag' => ['nullable', Rule::enum(OfferTag::class)],
            'sizes' => ['nullable', 'string', 'max:255'],
            'colors' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'discount_price.lt' => 'Discount price must be lower than the regular price.',
            'images.*.image' => 'Each file must be an image.',
            'images.*.max' => 'Each image must be 4 MB or smaller.',
        ];
    }
}
