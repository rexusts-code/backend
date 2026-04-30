<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use Illuminate\Http\Request;

class AdminBarberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Barber::query()->orderByDesc('id')->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nickname' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'experience_years' => ['nullable', 'integer', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        return Barber::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'nickname' => $data['nickname'],
            'bio' => $data['bio'] ?? null,
            'image' => $data['image'] ?? null,
            'experience' => $data['experience_years'] ?? 0,
            'is_available' => $data['is_available'] ?? true,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Barber::with(['schedules', 'portfolio'])->findOrFail($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $barber = Barber::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'nickname' => ['sometimes', 'string', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string'],
            'specialty' => ['sometimes', 'nullable', 'string', 'max:255'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experience_years' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('experience_years', $data)) {
            $data['experience'] = $data['experience_years'];
            unset($data['experience_years']);
        }

        $barber->fill($data)->save();

        return $barber;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Barber::findOrFail($id)->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }

    public function toggle(string $id)
    {
        $barber = Barber::findOrFail($id);
        $barber->is_available = ! $barber->is_available;
        $barber->save();

        return response()->json($barber);
    }
}
