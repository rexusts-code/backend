<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Income;
use Illuminate\Http\Request;

class AdminIncomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $page = (int) request()->query('page', 1);

        return Income::query()->orderByDesc('date')->paginate(20, ['*'], 'page', $page);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string'],
            'date' => ['required', 'date'],
        ]);

        return Income::create([
            'amount' => $data['amount'],
            'description' => $data['description'],
            'date' => $data['date'],
            'created_by' => $request->user()?->id,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Income::findOrFail($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $income = Income::findOrFail($id);
        $data = $request->validate([
            'amount' => ['sometimes', 'integer', 'min:0'],
            'description' => ['sometimes', 'string'],
            'date' => ['sometimes', 'date'],
        ]);
        $income->fill($data)->save();

        return $income;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Income::findOrFail($id)->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}
