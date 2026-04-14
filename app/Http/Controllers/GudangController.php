<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGudangRequest;
use App\Http\Requests\UpdateGudangRequest;
use App\Models\Gudang;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GudangController extends Controller
{
    /**
     * Display a listing of gudang.
     */
    public function index()
    {
        $query = Gudang::query();

        if ($search = request('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%");
            });
        }

        $gudang = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('gudang/Index', [
            'gudang' => $gudang,
            'filters' => [
                'search' => request('search', ''),
            ],
        ]);
    }

    /**
     * Show the form for creating a new gudang.
     */
    public function create()
    {
        return Inertia::render('gudang/Create');
    }

    /**
     * Store a newly created gudang.
     */
    public function store(StoreGudangRequest $request)
    {
        DB::transaction(function () use ($request) {
            Gudang::create($request->validated());
        });

        return redirect()->route('gudang.index')->with('flash', [
            'type' => 'success',
            'message' => 'Gudang berhasil ditambahkan.',
        ]);
    }

    /**
     * Show the form for editing a gudang.
     */
    public function edit(Gudang $gudang)
    {
        return Inertia::render('gudang/Edit', [
            'gudang' => $gudang,
        ]);
    }

    /**
     * Update the specified gudang.
     */
    public function update(UpdateGudangRequest $request, Gudang $gudang)
    {
        DB::transaction(function () use ($request, $gudang) {
            $gudang->update($request->validated());
        });

        return redirect()->route('gudang.index')->with('flash', [
            'type' => 'success',
            'message' => 'Gudang berhasil diperbarui.',
        ]);
    }

    /**
     * Remove the specified gudang.
     */
    public function destroy(Gudang $gudang)
    {
        $logCount = $gudang->logLingkungan()->count();

        if ($logCount > 0) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => "Tidak dapat menghapus gudang, masih memiliki {$logCount} log lingkungan.",
            ]);
        }

        DB::transaction(function () use ($gudang) {
            $gudang->delete();
        });

        return redirect()->route('gudang.index')->with('flash', [
            'type' => 'success',
            'message' => 'Gudang berhasil dihapus.',
        ]);
    }
}
