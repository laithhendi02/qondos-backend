<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        $contents = Content::when($type, fn($q) => $q->where('type', $type))
            ->latest()
            ->get();
        return response()->json($contents);
    }

    public function show(Content $content)
    {
        return response()->json($content);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type'  => 'required|in:terms,contact',
            'title' => 'nullable|string|max:255',
            'body'  => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $content = Content::create($request->only(['type', 'title', 'body']));
        return response()->json([
            'message' => __('messages.content_added'),
            'content' => $content
        ], 201);
    }

    public function update(Request $request, Content $content)
    {
        $validator = Validator::make($request->all(), [
            'type'  => 'sometimes|in:terms,contact',
            'title' => 'nullable|string|max:255',
            'body'  => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $content->fill($request->only(['type', 'title', 'body']));
        if ($content->isDirty()) {
            $content->save();
            return response()->json([
                'message' => __('messages.content_updated'),
                'content' => $content->fresh()
            ]);
        }
        return response()->json([
            'message' => __('messages.no_changes'),
            'content' => $content
        ]);
    }

    public function destroy(Content $content)
    {
        $content->delete();
        return response()->json(['message' => __('messages.content_deleted')]);
    }
}