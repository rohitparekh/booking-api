<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Resources\InvoiceResource;
use App\Models\Booking;
use App\Models\Invoice;
use App\Services\InvoiceIssuer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    private const RELATIONS = ['booking.customer', 'booking.service'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['status' => [Rule::enum(InvoiceStatus::class)]]);

        $invoices = Invoice::query()
            ->whereHas('booking', fn ($query) => $query->visibleTo($request->user()))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(self::RELATIONS)
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return InvoiceResource::collection($invoices);
    }

    public function store(Booking $booking, InvoiceIssuer $issuer): InvoiceResource
    {
        Gate::authorize('manage', $booking);

        return new InvoiceResource($issuer->issue($booking)->load(self::RELATIONS));
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        Gate::authorize('view', $invoice);

        return new InvoiceResource($invoice->load(self::RELATIONS));
    }

    public function pay(Invoice $invoice): InvoiceResource
    {
        abort_if($invoice->status === InvoiceStatus::Paid, 409, 'This invoice is already paid.');
        $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()]);

        return new InvoiceResource($invoice->load(self::RELATIONS));
    }
}
