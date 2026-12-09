<?php

namespace App\Http\Requests\Customer;

use App\Services\Customer\CartService;
use Illuminate\Foundation\Http\FormRequest;

/** Used by both Add to Cart and Buy Now */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
            // Needed for a product with sizes/colors; checked against the product in CartService
            'variant_id' => ['nullable', 'integer'],
        ];
    }
}
