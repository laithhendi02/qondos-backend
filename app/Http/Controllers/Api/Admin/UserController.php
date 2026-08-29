<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $type   = $request->query('type');
        $filter = $request->query('filter');

        $users = User::when($type, function ($q, $type) {
                $q->where('user_type', $type);
            })
            ->when($filter === 'blocked', function ($q) {
                $q->where('user_type', 'technician')
                  ->whereHas('technicianProfile', function ($q) {
                      $q->where('is_available', false);
                  });
            })
            ->with('technicianProfile')
            ->latest()
            ->get();

        return response()->json($users);
    }

    public function show(User $user)
    {
        $user->load('technicianProfile');
        return response()->json($user);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'phone'     => 'required|string|unique:users',
            'email'     => 'nullable|email',
            'city'      => 'required|string',
            'password'  => 'required|string|min:6',
            'user_type' => 'required|in:customer,technician',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name'      => $request->name,
            'phone'     => $request->phone,
            'email'     => $request->email,
            'city'      => $request->city,
            'password'  => Hash::make($request->password),
            'user_type' => $request->user_type,
        ]);

        return response()->json(['message' => __('messages.user_added'), 'user' => $user], 201);
    }

    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name'      => 'sometimes|string|max:255',
            'phone'     => ['sometimes', 'string', Rule::unique('users')->ignore($user->id)],
            'email'     => 'nullable|email',
            'city'      => 'sometimes|string',
            'password'  => 'nullable|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->fill($request->only(['name', 'phone', 'email', 'city']));

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($user->isDirty()) {
            $user->save();
            return response()->json(['message' => __('messages.user_updated'), 'user' => $user->fresh()]);
        }

        return response()->json(['message' => __('messages.no_changes'), 'user' => $user]);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return response()->json(['message' => __('messages.user_deleted')]);
    }

    public function toggleApproval(User $user)
    {
        if ($user->user_type !== 'technician') {
            return response()->json(['message' => __('messages.not_technician')], 400);
        }

        $techProfile = $user->technicianProfile;
        if (!$techProfile) {
            return response()->json(['message' => __('messages.tech_profile_not_found')], 404);
        }

        $techProfile->is_approved = !$techProfile->is_approved;
        $techProfile->save();

        return response()->json([
            'message'     => $techProfile->is_approved
                ? __('messages.technician_approved')
                : __('messages.technician_disapproved'),
            'is_approved' => $techProfile->is_approved,
        ]);
    }

    public function toggleBlock(User $user)
    {
        if ($user->user_type !== 'technician') {
            return response()->json(['message' => __('messages.not_technician')], 400);
        }

        $techProfile = $user->technicianProfile;
        if (!$techProfile) {
            return response()->json(['message' => __('messages.tech_profile_not_found')], 404);
        }

        $techProfile->is_available = !$techProfile->is_available;
        $techProfile->save();

        return response()->json([
            'message'      => $techProfile->is_available
                ? __('messages.technician_unblocked')
                : __('messages.technician_blocked'),
            'is_available' => $techProfile->is_available,
        ]);
    }
}