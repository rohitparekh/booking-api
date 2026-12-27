<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleBookingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'staff_id' => ['sometimes', 'integer', 'exists:users,id'],
            'starts_at' => ['required', StoreBookingRequest::START_FORMAT, 'after:now'],
        ];
    }
}
