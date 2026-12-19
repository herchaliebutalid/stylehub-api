<?php

namespace App\Http\Requests\Api\V1\ShopOwner;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

#[FailOnUnknownFields]
class StaffUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $position = $this->input('position');

        $this->merge([
            'name' => is_string($name)
                ? trim($name)
                : $name,

            'position' => is_string($position)
                ? (trim($position) ?: null)
                : $position,
        ]);
    }

    public function rules(): array
    {
        $shopId = $this->user()
            ->shop()
            ->firstOrFail()
            ->id;

        return [
            'name' => [
                'required',
                'string',
                'max:120',
            ],

            'position' => [
                'nullable',
                'string',
                'max:100',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            'service_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'service_ids.*' => [
                'required',
                'integer',
                'distinct',

                Rule::exists('services', 'id')
                    ->where('shop_id', $shopId)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' =>
                'Please enter the staff member name.',

            'service_ids.required' =>
                'Please assign at least one service.',

            'service_ids.min' =>
                'Please assign at least one service.',

            'service_ids.*.exists' =>
                'The selected service does not belong to your shop.',
        ];
    }
}