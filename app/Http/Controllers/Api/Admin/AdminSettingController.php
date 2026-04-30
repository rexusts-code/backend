<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Setting::all(),
        ]);
    }

    public function upsert(string $key, Request $request)
    {
        $data = $request->validate(['value' => ['nullable']]);
        $setting = Setting::updateOrCreate(['key' => $key], ['value' => $data['value'] ?? null]);

        return response()->json($setting);
    }

    public function batch(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
        ]);

        foreach ($request->settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], ['value' => $s['value']]);
        }

        return response()->json(['message' => 'Semua pengaturan berhasil disimpan']);
    }
}
