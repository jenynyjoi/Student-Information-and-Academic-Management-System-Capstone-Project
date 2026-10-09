<?php

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

class AdmissionAddressStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['address_street', 'address_barangay', 'address_city', 'address_province', 'address_zip', 'telephone_no'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed[$field] = trim($value);
            }
        }

        $this->merge($trimmed);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        if ((int) $this->input('step', 0) !== 1) {
            return [];
        }

        return [
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_barangay' => ['nullable', 'string', 'max:100'],
            'address_city' => ['nullable', 'string', 'max:120'],
            'address_province' => ['nullable', 'string', 'max:120'],
            'address_zip' => ['nullable', 'string', 'regex:/^\d{4}$/'],
            'telephone_no' => ['nullable', 'string', 'regex:/^\d{1,15}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'address_street.max' => 'House number / street / subdivision may not exceed 255 characters.',
            'address_barangay.max' => 'Barangay may not exceed 100 characters.',
            'address_city.max' => 'City / municipality may not exceed 120 characters.',
            'address_province.max' => 'Province / region may not exceed 120 characters.',
            'address_zip.regex' => 'Zip code must be exactly 4 digits.',
            'telephone_no.regex' => 'Telephone number may contain up to 15 digits only.',
        ];
    }
}
