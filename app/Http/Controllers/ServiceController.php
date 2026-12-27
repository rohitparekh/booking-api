<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ServiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['active' => ['boolean']]);

        $services = Service::query()
            ->when($request->has('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return ServiceResource::collection($services);
    }

    public function store(ServiceRequest $request): ServiceResource
    {
        return new ServiceResource(Service::create($request->validated()));
    }

    public function show(Service $service): ServiceResource
    {
        return new ServiceResource($service);
    }

    public function update(ServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->validated());

        return new ServiceResource($service);
    }

    public function destroy(Service $service): Response
    {
        abort_if($service->bookings()->exists(), 409, 'This service has bookings. Set it to inactive instead.');
        $service->delete();

        return response()->noContent();
    }
}
