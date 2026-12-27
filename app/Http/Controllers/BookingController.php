<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\RescheduleBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Services\BookingScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    private const RELATIONS = ['customer', 'service', 'staff', 'invoice'];

    public function __construct(private BookingScheduler $scheduler) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => [Rule::enum(BookingStatus::class)],
            'staff_id' => ['integer'],
            'customer_id' => ['integer'],
            'from' => ['date'],
            'to' => ['date'],
        ]);

        $bookings = Booking::query()
            ->visibleTo($request->user())
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['staff_id'] ?? null, fn ($query, $id) => $query->where('staff_id', $id))
            ->when($filters['customer_id'] ?? null, fn ($query, $id) => $query->where('customer_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query
                ->where('starts_at', '>=', CarbonImmutable::parse($from)->utc()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query
                ->where('starts_at', '<', CarbonImmutable::parse($to)->utc()))
            ->with(self::RELATIONS)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return BookingResource::collection($bookings);
    }

    public function store(StoreBookingRequest $request): BookingResource
    {
        Gate::authorize('assign', [Booking::class, $request->integer('staff_id')]);

        $booking = $this->scheduler->book(
            customerId: $request->integer('customer_id'),
            serviceId: $request->integer('service_id'),
            staffId: $request->integer('staff_id'),
            startsAt: $request->validated('starts_at'),
        );

        Mail::to($booking->customer->email)->queue(new BookingConfirmed($booking));

        return $this->resource($booking);
    }

    public function show(Booking $booking): BookingResource
    {
        Gate::authorize('view', $booking);

        return $this->resource($booking);
    }

    public function update(RescheduleBookingRequest $request, Booking $booking): BookingResource
    {
        $staffId = $request->integer('staff_id', $booking->staff_id);
        Gate::authorize('manage', $booking);
        Gate::authorize('assign', [Booking::class, $staffId]);

        return $this->resource(
            $this->scheduler->reschedule($booking, $staffId, $request->validated('starts_at')),
        );
    }

    public function complete(Booking $booking): BookingResource
    {
        Gate::authorize('manage', $booking);

        return $this->resource($this->scheduler->close($booking, BookingStatus::Completed));
    }

    public function cancel(Booking $booking): BookingResource
    {
        Gate::authorize('manage', $booking);

        return $this->resource($this->scheduler->close($booking, BookingStatus::Cancelled));
    }

    private function resource(Booking $booking): BookingResource
    {
        return new BookingResource($booking->load(self::RELATIONS));
    }
}
