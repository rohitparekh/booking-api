<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'booking_id' => $this->booking_id,
            'customer_name' => $this->booking->customer->name,
            'service_name' => $this->booking->service->name,
            'subtotal_cents' => $this->subtotal_cents,
            'tax_percent' => $this->tax_percent,
            'tax_cents' => $this->tax_cents,
            'total_cents' => $this->total_cents,
            'issued_at' => $this->issued_at->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
