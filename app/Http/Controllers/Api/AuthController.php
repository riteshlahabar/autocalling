<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\Caller; // Changed from User to Caller

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Validate - allow login with email OR mobile_number
        $request->validate([
            'email' => 'required_without:mobile_number|string',
            'mobile_number' => 'required_without:email|string',
            'password' => 'required|string',
        ]);

        // Find caller by email OR mobile_number
        $caller = Caller::where(function($query) use ($request) {
            if ($request->filled('email')) {
                $query->where('email', $request->email);
            }
            if ($request->filled('mobile_number')) {
                $query->orWhere('mobile_number', $request->mobile_number);
            }
        })->first();

        // Verify password
        if (!$caller || !Hash::check($request->password, $caller->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401); // Use 401 for authentication failure, not 422
        }

        // Create Sanctum token
        $token = $caller->createToken('dialer-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $caller->id,
                'name' => $caller->name,
                'email' => $caller->email,
                'mobile_number' => $caller->mobile_number,
            ],
        ]);
    }

    // Admin login (if needed)
    public function adminLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $admin = \App\Models\User::where('email', $request->email)->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid admin credentials'
            ], 401);
        }

        $token = $admin->createToken('admin-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ],
        ]);
    }

    // Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    public function profile(Request $request)
    {
        /** @var \App\Models\Caller $caller */
        $caller = $request->user();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $caller->id,
                'name' => $caller->name,
                'email' => $caller->email,
                'mobile_number' => $caller->mobile_number,
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        /** @var \App\Models\Caller $caller */
        $caller = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('callers', 'email')->ignore($caller->id),
            ],
            'mobile_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('callers', 'mobile_number')->ignore($caller->id),
            ],
        ]);

        $caller->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => [
                'id' => $caller->id,
                'name' => $caller->name,
                'email' => $caller->email,
                'mobile_number' => $caller->mobile_number,
            ],
        ]);
    }

    public function changePassword(Request $request)
    {
        /** @var \App\Models\Caller $caller */
        $caller = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (!Hash::check($data['current_password'], $caller->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect',
            ], 422);
        }

        $caller->update([
            'password' => Hash::make($data['new_password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully',
        ]);
    }
}
