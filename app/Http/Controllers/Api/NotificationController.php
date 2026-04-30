<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return Notification::where('user_id', $user->id)->orderByDesc('id')->get();
    }

    public function unread(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }
        $count = Notification::where('user_id', $user->id)->where('is_read', false)->count();

        return response()->json(['count' => $count]);
    }

    public function read(string $id, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }
        $n = Notification::where('user_id', $user->id)->findOrFail($id);
        $n->is_read = true;
        $n->read_at = now();
        $n->save();

        return response()->json($n);
    }

    public function readAll(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }
        Notification::where('user_id', $user->id)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['message' => 'OK']);
    }

    public function destroy(string $id, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }
        Notification::where('user_id', $user->id)->findOrFail($id)->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}
