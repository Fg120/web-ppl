<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\LogLingkungan;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isOwner = $user->role === 'owner';

        $gudangList = Gudang::active()
            ->get()
            ->map(function ($gudang) use ($isOwner) {
                $latestLog = $isOwner ? null : $gudang->logLingkungan()->latest()->first();

                return [
                    'id' => $gudang->id,
                    'nama' => $gudang->nama,
                    'kode' => $gudang->kode,
                    'latest_suhu' => $latestLog?->suhu,
                    'latest_kelembaban' => $latestLog?->kelembaban,
                    'latest_time' => $latestLog?->created_at?->toISOString(),
                    'is_active' => $gudang->is_active,
                    'min_suhu' => $gudang->min_suhu,
                    'max_suhu' => $gudang->max_suhu,
                    'min_kelembaban' => $gudang->min_kelembaban,
                    'max_kelembaban' => $gudang->max_kelembaban,
                ];
            });

        $totalGudang = Gudang::count();
        $gudangAktif = Gudang::active()->count();
        
        $avgSuhu = $isOwner ? null : LogLingkungan::where('created_at', '>=', now()->subHours(24))->avg('suhu');
        $avgKelembaban = $isOwner ? null : LogLingkungan::where('created_at', '>=', now()->subHours(24))->avg('kelembaban');

        $totalMandor = $isOwner ? User::where('role', User::ROLE_MANDOR)->count() : 0;

        return Inertia::render('Dashboard', [
            'gudangList' => $gudangList,
            'stats' => [
                'total_gudang' => $totalGudang,
                'gudang_aktif' => $gudangAktif,
                'avg_suhu' => $isOwner ? 0 : round((float) $avgSuhu, 1),
                'avg_kelembaban' => $isOwner ? 0 : round((float) $avgKelembaban, 1),
                'total_mandor' => $totalMandor,
            ],
        ]);
    }
}
