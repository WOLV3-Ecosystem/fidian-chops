<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // public checkout; abuse is limited by throttling
    }

    public function rules(): array
    {
        return [
            'branch' => ['required', 'string', Rule::exists('branches', 'slug')],
            'items' => ['required', 'array', 'min:1', 'max:40'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.size' => ['nullable', 'string', 'max:60'],
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:80'],
            'customer.phone' => ['required', 'string', 'regex:/^[0-9+()\s-]{7,25}$/'],
            'customer.email' => ['required', 'email:rfc', 'max:120'],
            'customer.mode' => ['required', Rule::in(['Delivery', 'Pickup', 'delivery', 'pickup'])],
            'customer.address' => ['nullable', 'string', 'max:240', 'required_if:customer.mode,Delivery,delivery'],
            'customer.note' => ['nullable', 'string', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return ['customer.address.required_if' => 'Please enter a delivery address.'];
    }
}
