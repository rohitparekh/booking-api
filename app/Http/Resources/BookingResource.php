<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'price_cents' => $this->price_cents,
            'customer' => ['id' => $this->customer->id, 'name' => $this->customer->name],
            'service' => ['id' => $this->service->id, 'name' => $this->service->name],
            'staff' => ['id' => $this->staff->id, 'name' => $this->staff->name],
            'invoice_id' => $this->invoice?->id,
        ];
    }
}
