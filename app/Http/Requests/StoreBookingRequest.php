<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /** ISO 8601 with an offset, such as 2027-03-09T14:00:00+01:00 or 2027-03-09T13:00:00Z. */
    public const START_FORMAT = 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:sp';

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('active', true)],
            'staff_id' => ['required', 'integer', 'exists:users,id'],
            'starts_at' => ['required', self::START_FORMAT, 'after:now'],
        ];
    }
}
