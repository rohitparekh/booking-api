Hello {!! $booking->customer->name !!},

Your booking is confirmed.

Service: {!! $booking->service->name !!}
With: {!! $booking->staff->name !!}
When: {{ $booking->starts_at->format('j F Y, H:i') }} UTC

{!! config('app.name') !!}
