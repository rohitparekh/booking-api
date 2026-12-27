<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    /** Everyone who can be booked, admins included. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection(User::orderBy('name')->paginate($this->perPage($request)));
    }

    public function store(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        return new UserResource(User::create($data));
    }
}
