<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberPortfolio;
use Illuminate\Http\Request;

class BarberPortfolioController extends Controller
{
    public function index(string $barberId)
    {
        return BarberPortfolio::where('barber_id', $barberId)->get();
    }

    public function store(string $barberId, Request $request)
    {
        $user = $request->user();
        $barber = Barber::findOrFail($barberId);

        if ($user->role !== 'admin' && $barber->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'image' => ['required', 'string'], // Expecting a URL or path from UploadController
            'description' => ['nullable', 'string'],
        ]);

        $portfolio = BarberPortfolio::create([
            'barber_id' => $barber->id,
            'image' => $data['image'],
            'description' => $data['description'] ?? null,
        ]);

        return response()->json($portfolio, 201);
    }

    public function destroy(string $id, Request $request)
    {
        $user = $request->user();
        $portfolio = BarberPortfolio::with('barber')->findOrFail($id);

        if ($user->role !== 'admin' && $portfolio->barber?->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $portfolio->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}
