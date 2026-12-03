<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Kehadiran;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $pegawai = $user->pegawai;

        $totalCutiDisetujui = 0;
        $totalCutiPending = 0;
        $totalCutiDitolak = 0;
        $totalHadirBulanIni = 0;
        $sisaCuti = 0;
        $kuotaCuti = 0;
        $kehadiranBulanIni = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
        ];
        $riwayatCutiTerbaru = collect();
        $riwayatKehadiranTerbaru = collect();

        if ($pegawai) {
            $cutiByStatus = Cuti::where('nip', $pegawai->nip)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
            $totalCutiDisetujui = (int) $cutiByStatus->get('disetujui', 0);
            $totalCutiPending = (int) $cutiByStatus->get('pending', 0);
            $totalCutiDitolak = (int) $cutiByStatus->get('ditolak', 0);

            $kuotaCuti = (int) ($pegawai->kuota_cuti ?? 0);
            $sisaCuti = (int) ($pegawai->sisa_cuti ?? 0);

            $today = now(config('app.office_timezone'));
            $kehadiranBulanIni = Kehadiran::where('nip', $pegawai->nip)
                ->whereBetween('tanggal', [
                    $today->copy()->startOfMonth()->toDateString(),
                    $today->copy()->endOfMonth()->toDateString(),
                ])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all() + $kehadiranBulanIni;
            $totalHadirBulanIni = (int) $kehadiranBulanIni['hadir'];

            $riwayatCutiTerbaru = Cuti::where('nip', $pegawai->nip)
                ->latest()
                ->limit(5)
                ->get();

            $riwayatKehadiranTerbaru = Kehadiran::where('nip', $pegawai->nip)
                ->orderByDesc('tanggal')
                ->limit(7)
                ->get();
        }

        return view('pegawai.dashboard', compact(
            'user',
            'pegawai',
            'totalCutiDisetujui',
            'totalCutiPending',
            'totalCutiDitolak',
            'totalHadirBulanIni',
            'kuotaCuti',
            'sisaCuti',
            'kehadiranBulanIni',
            'riwayatCutiTerbaru',
            'riwayatKehadiranTerbaru',
        ));
    }
}
