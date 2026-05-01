<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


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
        $value = $request->input('value');
        $type = $request->input('type', 'string');

        if ($request->hasFile('value')) {
            $path = $request->file('value')->store('settings', ['disk' => 'public']);
            $value = Storage::url($path);
            $type = 'string'; // File paths are always strings
        }

        $setting = Setting::updateOrCreate(['key' => $key], [
            'value' => $value,
            'type' => $type
        ]);

        return response()->json($setting);
    }


    public function batch(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
            'settings.*.type' => 'nullable|string',
        ]);

        foreach ($request->settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], [
                'value' => $s['value'],
                'type' => $s['type'] ?? 'string'
            ]);
        }

        return response()->json(['message' => 'Semua pengaturan berhasil disimpan']);
    }
}
