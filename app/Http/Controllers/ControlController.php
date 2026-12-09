<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Services\GudangControlService;
use Inertia\Inertia;

class ControlController extends Controller
{
    public function __construct(
        private readonly GudangControlService $controlService,
    ) {}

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
                $latestLog = $gudang->logLingkungan()->latest()->first();
                $latestSuhu = $latestLog?->suhu !== null ? (float) $latestLog->suhu : null;
                $latestKelembaban = $latestLog?->kelembaban !== null ? (float) $latestLog->kelembaban : null;
                $resolved = $this->controlService->resolve($gudang, $latestSuhu, $latestKelembaban);

                return [
                    'id' => $gudang->id,
                    'nama' => $gudang->nama,
                    'kode' => $gudang->kode,
                    'ventilasi' => (int) $gudang->ventilasi,
                    'kipas' => (int) $gudang->kipas,
                    'kipas2' => (bool) $gudang->kipas2,
                    'pemanas' => (bool) $gudang->pemanas,
                    'alarm' => (bool) $gudang->alarm,
                    'is_manual_ventilasi' => (bool) $gudang->is_manual_ventilasi,
                    'is_manual_kipas' => (bool) $gudang->is_manual_kipas,
                    'is_manual_kipas2' => (bool) $gudang->is_manual_kipas2,
                    'is_manual_pemanas' => (bool) $gudang->is_manual_pemanas,
                    'effective_controls' => [
                        'ventilasi' => $resolved['payload']['ventilasi'],
                        'kipas' => $resolved['payload']['kipas'],
                        'kipas2' => $resolved['payload']['kipas2'] === 1,
                        'pemanas' => $resolved['payload']['pemanas'] === 1,
                        'kipas2_locked_by_pemanas' => $resolved['kipas2_locked_by_pemanas'],
                    ],
                    'latest_suhu' => $latestSuhu,
                    'latest_kelembaban' => $latestKelembaban,
                    'min_suhu' => $gudang->min_suhu !== null ? (float) $gudang->min_suhu : null,
                    'max_suhu' => $gudang->max_suhu !== null ? (float) $gudang->max_suhu : null,
                    'min_kelembaban' => $gudang->min_kelembaban !== null ? (float) $gudang->min_kelembaban : null,
                    'max_kelembaban' => $gudang->max_kelembaban !== null ? (float) $gudang->max_kelembaban : null,
                ];
            });

        return Inertia::render('kontrol/Index', [
            'gudangList' => $gudangList,
        ]);
    }
}
