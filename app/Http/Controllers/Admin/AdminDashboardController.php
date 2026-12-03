<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Kehadiran;
use App\Models\Pegawai;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = now(config('app.office_timezone'));
        $pegawaiByStatus = Pegawai::query()
            ->selectRaw('status_kepegawaian, count(*) as total')
            ->groupBy('status_kepegawaian')
            ->pluck('total', 'status_kepegawaian');
        $cutiByStatus = Cuti::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $kehadiranByStatus = Kehadiran::query()
            ->where('tanggal', $today->toDateString())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $cutiBulanIni = Cuti::query()->whereBetween('tanggal_mulai', [
            $today->copy()->startOfMonth()->toDateString(),
            $today->copy()->endOfMonth()->toDateString(),
        ])->count();
        $pegawaiPerDepartemen = Pegawai::query()
            ->selectRaw('departemen, count(*) as total')
            ->whereNotNull('departemen')
            ->groupBy('departemen')
            ->orderByDesc('total')
            ->orderBy('departemen')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'totalPegawai' => $pegawaiByStatus->sum(),
            'pegawaiAktif' => (int) $pegawaiByStatus->get('aktif', 0),
            'pegawaiNonAktif' => (int) $pegawaiByStatus->get('nonaktif', 0),
            'pegawaiKontrak' => (int) $pegawaiByStatus->get('kontrak', 0),
            'cutiPending' => (int) $cutiByStatus->get('pending', 0),
            'cutiDisetujui' => (int) $cutiByStatus->get('disetujui', 0),
            'cutiDitolak' => (int) $cutiByStatus->get('ditolak', 0),
            'cutiBulanIni' => $cutiBulanIni,
            'hadirHariIni' => (int) $kehadiranByStatus->get('hadir', 0),
            'izinHariIni' => (int) $kehadiranByStatus->get('izin', 0),
            'sakitHariIni' => (int) $kehadiranByStatus->get('sakit', 0),
            'alphaHariIni' => (int) $kehadiranByStatus->get('alpha', 0),
            'pegawaiPerDepartemen' => $pegawaiPerDepartemen,
        ]);
    }
}
