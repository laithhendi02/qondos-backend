<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');

        $services = Service::when($type, function ($q, $type) {
            $q->where('type', $type);
        })->with('parent')->latest()->get();

        return response()->json($services);
    }

    public function show(Service $service)
    {
        $service->load(['children', 'parent']);
        return response()->json($service);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name_ar'   => 'required|string|max:255',
            'name_en'   => 'required|string|max:255',
            'type'      => 'required|in:main,sub,maintenance',
            'parent_id' => [
                'nullable',
                'exists:services,id',
                'required_if:type,sub,maintenance',
            ],
            'price' => [
                'nullable',
                'numeric',
                'min:0',
                'required_if:type,maintenance',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['name_ar', 'name_en', 'type', 'parent_id', 'price']);

        if ($request->type !== 'maintenance') {
            $data['price'] = null;
        }

        $service = Service::create($data);

        return response()->json([
            'message' => __('messages.service_added'),
            'service' => $service
        ], 201);
    }

    public function update(Request $request, Service $service)
    {
        $validator = Validator::make($request->all(), [
            'name_ar'   => 'sometimes|string|max:255',
            'name_en'   => 'sometimes|string|max:255',
            'type'      => 'sometimes|in:main,sub,maintenance',
            'parent_id' => [
                'nullable',
                'exists:services,id',
                'required_if:type,sub,maintenance',
            ],
            'price' => [
                'nullable',
                'numeric',
                'min:0',
                'required_if:type,maintenance',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $service->fill($request->only(['name_ar', 'name_en', 'type', 'parent_id', 'price']));

        if ($service->type !== 'maintenance') {
            $service->price = null;
        }

        if ($service->isDirty()) {
            $service->save();
            return response()->json([
                'message' => __('messages.service_updated'),
                'service' => $service->fresh()
            ]);
        }

        return response()->json([
            'message' => __('messages.no_changes'),
            'service' => $service
        ]);
    }

    public function destroy(Service $service)
    {
        $service->children()->delete();
        $service->delete();

        return response()->json(['message' => __('messages.service_deleted')]);
    }
}