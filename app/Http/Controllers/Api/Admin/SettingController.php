<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return response()->json(Setting::all());
    }

    public function update(Request $request, $key)
    {
        $request->validate(['value' => 'required|string']);
        
        $setting = Setting::updateOrCreate(
            ['key'   => $key],
            ['value' => $request->value]
        );
        
        return response()->json([
            'message' => __('messages.setting_updated'),
            'setting' => $setting
        ]);
    }
}