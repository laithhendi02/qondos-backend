<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;


class CustomerAuthController extends Controller
{
    // --------------------------------------------
    // 1. تسجيل عميل جديد (Route: POST /register)
    // --------------------------------------------
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'phone'    => 'required|string|unique:users',
            'email'    => 'nullable|email',
            'city'     => 'required|string',
            'password' => 'required|string|min:6',
            'language' => 'in:ar,en',
            'user_type' => 'customer', 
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
            'user_type' => 'customer',
            'language'  => $request->language ?? 'ar',
        ]);

        $token = $user->createToken('customer_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => __('messages.register_success'),
            'token'   => $token,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'phone' => $user->phone,
                'city'  => $user->city,
                'type'  => 'customer',
            ]
        ], 201);
    }

    // --------------------------------------------
    // 2. تسجيل الدخول (Route: POST /login)
    // --------------------------------------------
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('phone', $request->phone)->first();
        app()->setLocale($user->language ?? 'ar');

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => __('messages.invalid_credentials')], 401);
        }

        // حذف التوكنات القديمة (اختياري – يحافظ على جهاز واحد فقط)
        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success'   => true,
            'message' => __('messages.login_success'),
            'token'     => $token,
            'user_type' => $user->user_type,
            'user'      => [
                'id'       => $user->id,
                'name'     => $user->name,
                'phone'    => $user->phone,
                'city'     => $user->city,
                'language' => $user->language,
            ]
        ]);
    }

    // --------------------------------------------
    // 3. عرض الملف الشخصي (Route: GET /profile)  -- يحتاج توكن
    // --------------------------------------------
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id'       => $user->id,
            'name'     => $user->name,
            'phone'    => $user->phone,
            'email'    => $user->email,
            'city'     => $user->city,
            'type'     => $user->user_type,
            'language' => $user->language,
            'location' => $user->location,
            'balance'  => $user->balance, 
        ]);
    }

    // --------------------------------------------
    // 4. تحديث الموقع الجغرافي (Route: POST /location) -- يحتاج توكن
    // --------------------------------------------
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
             'lat' => 'required|numeric|between:-90,90',
             'lng' => 'required|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $user->location = ['lat' => $request->lat, 'lng' => $request->lng];
        $user->save();

        return response()->json(['message' => __('messages.location_updated')]);
    }

    // --------------------------------------------
    // 5. تسجيل الخروج (Route: POST /logout) -- يحتاج توكن
    // --------------------------------------------
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' =>  __('messages.logout_success')]);
    }


    // --------------------------------------------
    // 6. تغيير اللغة  PUT /api/customer/language
    // --------------------------------------------


    public function updateLanguage(Request $request)
  {
    $user = $request->user();
    $user->language = $request->input('language', 'ar');
    $user->save();
    return response()->json(['message' => __('messages.profile_updated')]);
  }





}