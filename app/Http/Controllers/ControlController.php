<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ControlController extends Controller
{
    /**
     * Display the control page.
     */
    public function index()
    {
        if (auth()->user()->role === 'owner') {
            return redirect()->route('dashboard')->with('flash', [
                'type' => 'error',
                'message' => 'Anda tidak diizinkan mengakses halaman kontrol.',
            ]);
        }

        $gudangList = Gudang::active()
            ->get()
            ->map(function ($gudang) {
                return [
                    'id' => $gudang->id,
                    'nama' => $gudang->nama,
                    'kode' => $gudang->kode,
                    'ventilasi' => $gudang->ventilasi,
                    'kipas' => $gudang->kipas,
                    'alarm' => (bool) $gudang->alarm,
                    'is_manual_ventilasi' => (bool) $gudang->is_manual_ventilasi,
                    'is_manual_kipas' => (bool) $gudang->is_manual_kipas,
                    'latest_suhu' => (float) $gudang->logLingkungan()->latest()->value('suhu'),
                    'latest_kelembaban' => (float) $gudang->logLingkungan()->latest()->value('kelembaban'),
                    'min_suhu' => (float) $gudang->min_suhu,
                    'max_suhu' => (float) $gudang->max_suhu,
                    'min_kelembaban' => (float) $gudang->min_kelembaban,
                    'max_kelembaban' => (float) $gudang->max_kelembaban,
                ];
            });

        return Inertia::render('kontrol/Index', [
            'gudangList' => $gudangList,
        ]);
    }
}
