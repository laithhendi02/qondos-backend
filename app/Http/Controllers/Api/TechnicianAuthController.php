<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\TechnicianProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class TechnicianAuthController extends Controller
{
    /**
     * تسجيل فني جديد (مع رفع الصور)
     * POST /api/technician/register
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string|max:255',
            'phone'           => 'required|string|unique:users',
            'email'           => 'nullable|email',
            'city'            => 'required|string',
            'password'        => 'required|string|min:6',
            'bank_name'       => 'required|string',
            'iban'            => 'required|string',
            'sub_category_id' => 'required|exists:services,id',
            'id_image'        => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'profile_image'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'language'        => 'in:ar,en,ur',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // إنشاء المستخدم
        $user = User::create([
            'name'      => $request->name,
            'phone'     => $request->phone,
            'email'     => $request->email,
            'city'      => $request->city,
            'password'  => Hash::make($request->password),
            'user_type' => 'technician',
            'language'  => $request->language ?? 'ar',
        ]);

        // إنشاء بروفايل الفني
        $techProfile = TechnicianProfile::create([
            'user_id'         => $user->id,
            'bank_name'       => $request->bank_name,
            'iban'            => $request->iban,
            'sub_category_id' => $request->sub_category_id,
            'is_approved'     => false,
            'is_available'    => true,
        ]);

        // رفع الصور
        if ($request->hasFile('id_image')) {
            $techProfile->addMediaFromRequest('id_image')->toMediaCollection('id_card');
        }
        if ($request->hasFile('profile_image')) {
            $techProfile->addMediaFromRequest('profile_image')->toMediaCollection('avatar');
        }

        // (التوكن لن يُمنح إلا بعد الموافقة وعند تسجيل الدخول بنجاح)

        return response()->json([
            'success' => true,
            'message' => __('messages.register_success'),
            'user'    => [
                'id'       => $user->id,
                'name'     => $user->name,
                'phone'    => $user->phone,
                'city'     => $user->city,
                'language' => $user->language,
                'type'     => 'technician',
            ],
            'technician' => [
                'sub_category'   => $techProfile->subCategory->name_ar ?? null,
                'bank_name'      => $techProfile->bank_name,
                'iban'           => $techProfile->iban,
                'is_approved'    => $techProfile->is_approved,
                'is_available'   => $techProfile->is_available,
                'profile_image'  => $techProfile->getFirstMediaUrl('avatar'),
            ]
        ], 201);
    }

    /**
     * تسجيل دخول الفني
     * POST /api/technician/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('phone', $request->phone)
                    ->where('user_type', 'technician')
                    ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => __('messages.invalid_credentials')], 401);
        }
        app()->setLocale($user->language ?? 'ar');

        $techProfile = $user->technicianProfile;

        // التحقق من الموافقة (الشرط المطلوب: لا توكن إذا لم يوافق عليه)
        if (!$techProfile || !$techProfile->is_approved) {
            return response()->json(['message' => __('messages.account_under_review')], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('technician_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => __('messages.login_success'),
            'token'   => $token,
            'user'    => [
                'id'       => $user->id,
                'name'     => $user->name,
                'phone'    => $user->phone,
                'city'     => $user->city,
                'language' => $user->language,
                'type'     => 'technician',
            ],
            'technician' => [
                'sub_category'   => $techProfile->subCategory->name_ar ?? null,
                'bank_name'      => $techProfile->bank_name,
                'iban'           => $techProfile->iban,
                'is_approved'    => $techProfile->is_approved,
                'is_available'   => $techProfile->is_available,
                'profile_image'  => $techProfile->getFirstMediaUrl('avatar'),
            ]
        ]);
    }

    /**
     * عرض الملف الشخصي للفني
     * GET /api/technician/profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        $tech = $user->technicianProfile;

        return response()->json([
            'id'            => $user->id,
            'name'          => $user->name,
            'phone'         => $user->phone,
            'email'         => $user->email,
            'city'          => $user->city,
            'language'      => $user->language,
            'location'      => $user->location,
            'balance'       => $user->balance, 
            'bank_name'     => $tech->bank_name ?? null,
            'iban'          => $tech->iban ?? null,
            'sub_category'  => $tech->subCategory->name_ar ?? null,
            'is_approved'   => $tech->is_approved ?? false,
            'is_available'  => $tech->is_available ?? false,
            'profile_image' => $tech ? $tech->getFirstMediaUrl('avatar') : null,
            'id_image'      => $tech ? $tech->getFirstMediaUrl('id_card') : null,
        ]);
    }

    /**
     * تحديث الموقع الجغرافي للفني
     * POST /api/technician/location
     */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $user->location = ['lat' => $request->lat, 'lng' => $request->lng];
        $user->save();

        return response()->json(['message' => __('messages.location_updated')]);
    }

    /**
     * تغيير حالة الجاهزية
     * POST /api/technician/toggle-availability
     */
    public function toggleAvailability(Request $request)
    {
        $user = $request->user();
        $techProfile = $user->technicianProfile;

        if (!$techProfile) {
            return response()->json(['message' => __('messages.incomplete_profile') ], 404);
        }

        $techProfile->is_available = !$techProfile->is_available;
        $techProfile->save();

        return response()->json([
            'is_available' => $techProfile->is_available,
            'message'      => $techProfile->is_available ? __('messages.available')  : __('messages.unavailable'),
        ]);
    }

    /**
     * تسجيل الخروج
     * POST /api/technician/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => __('messages.logout_success') ]);
    }




    // --------------------------------------------
    // تغيير اللغة  PUT /api/technician/language
    // --------------------------------------------

    public function updateLanguage(Request $request)
{
    $user = $request->user();
    $user->language = $request->input('language', 'ar');
    $user->save();
    return response()->json(['message' => __('messages.profile_updated')]);
}
}