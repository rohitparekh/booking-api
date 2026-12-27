<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'duration_minutes' => ['required', 'integer', 'between:5,480'],
            'price_cents' => ['required', 'integer', 'between:0,10000000'],
            'active' => ['boolean'],
        ];
    }
}
