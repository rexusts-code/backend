<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        $pairs = Setting::query()->get(['key', 'value']);
        $out = [];
        foreach ($pairs as $row) {
            $out[$row->key] = $row->value;
        }

        return response()->json($out);
    }
}
