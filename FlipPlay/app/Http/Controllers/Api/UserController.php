<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of all users.
     */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::with('media')->get());
    }

    /**
     * Display the specified user along with their collection.
     */
    public function show(User $user): UserResource
    {
        $user->load('media');

        return new UserResource($user);
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:6'],
            'membership' => ['nullable', 'string', 'in:Free,Premium,free,premium'],
        ], [
            'name.required'     => 'Nama user wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.unique'      => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 6 karakter.',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'membership' => ucfirst(strtolower($validated['membership'] ?? 'Free')),
            'password'   => bcrypt($validated['password']),
        ]);

        return (new UserResource($user))
            ->additional(['message' => "User {$user->name} created successfully."])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): UserResource
    {
        $validated = $request->validate([
            'name'       => ['sometimes', 'required', 'string', 'max:255'],
            'email'      => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'   => ['nullable', 'string', 'min:6'],
            'membership' => ['nullable', 'string', 'in:Free,Premium,free,premium'],
        ]);

        if (isset($validated['membership'])) {
            $validated['membership'] = ucfirst(strtolower($validated['membership']));
        }
        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return (new UserResource($user->load('media')))->additional([
            'message' => "User {$user->name} updated successfully.",
        ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): JsonResponse
    {
        $name = $user->name;
        $user->delete();

        return response()->json([
            'message' => "User {$name} deleted successfully.",
        ], 200);
    }
}
