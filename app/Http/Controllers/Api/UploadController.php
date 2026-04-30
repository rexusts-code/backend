<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function image(Request $request)
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'max:5120'],
            'folder' => ['nullable', 'string'],
        ]);

        $folder = $data['folder'] ?? 'uploads/images';
        $path = $request->file('image')->store($folder, ['disk' => config('filesystems.default')]);

        return response()->json(['path' => $path, 'url' => $this->url($path)]);
    }

    public function file(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'folder' => ['nullable', 'string'],
        ]);

        $folder = $data['folder'] ?? 'uploads/files';
        $path = $request->file('file')->store($folder, ['disk' => config('filesystems.default')]);

        return response()->json(['path' => $path, 'url' => $this->url($path)]);
    }

    public function multiple(Request $request)
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:10240'],
            'folder' => ['nullable', 'string'],
        ]);

        $folder = $data['folder'] ?? 'uploads/multiple';
        $out = [];
        foreach ($request->file('files', []) as $file) {
            $path = $file->store($folder, ['disk' => config('filesystems.default')]);
            $out[] = ['path' => $path, 'url' => $this->url($path)];
        }

        return response()->json(['files' => $out]);
    }

    private function url(string $path): string
    {
        try {
            return Storage::url($path);
        } catch (\Throwable) {
            return '/storage/'.$path;
        }
    }
}
