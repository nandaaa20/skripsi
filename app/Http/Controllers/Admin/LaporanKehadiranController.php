<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kehadiran;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LaporanKehadiranController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $rekap = $this->totals($query);
        $kehadiran = $this->ordered($query)->paginate(25)->withQueryString();
        $listTahun = Kehadiran::query()->selectRaw('DISTINCT YEAR(tanggal) as tahun')
            ->pluck('tahun')
            ->push((int) $filters['tahun'])
            ->unique()
            ->sortDesc();
        $listDepartemen = Pegawai::query()
            ->whereHas('kehadiran')
            ->whereNotNull('departemen')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen');

        return view('admin.Laporan.Kehadiran.index', $filters + compact('kehadiran', 'listTahun', 'listDepartemen', 'rekap'));
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);
        $printedAt = now(config('app.office_timezone'));
        $pdf = Pdf::loadView('admin.Laporan.Kehadiran.pdf', $filters + [
            'rekap' => $this->totals($query),
            'kehadiran' => $this->ordered($query)->get(),
            'printed_at' => $printedAt,
        ])->setPaper('A4', 'landscape');

        return $pdf->download('laporan_kehadiran_'.$printedAt->format('Ymd_His').'.pdf');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'bulan' => ['nullable', 'regex:/\A(?:0?[1-9]|1[0-2])\z/'],
            'tahun' => ['nullable', 'integer', 'between:1000,9999'],
            'departemen' => ['nullable', 'string', 'max:100'],
        ]);
        $today = now(config('app.office_timezone'));

        return [
            'bulan' => sprintf('%02d', $data['bulan'] ?? $today->month),
            'tahun' => (int) ($data['tahun'] ?? $today->year),
            'departemen' => $data['departemen'] ?? null,
        ];
    }

    private function query(array $filters): Builder
    {
        $month = CarbonImmutable::create($filters['tahun'], (int) $filters['bulan'], 1);

        return Kehadiran::with('pegawai')
            ->whereBetween('tanggal', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->when($filters['departemen'] !== null, fn (Builder $query) => $query
                ->whereHas('pegawai', fn (Builder $pegawai) => $pegawai->where('departemen', $filters['departemen'])));
    }

    private function totals(Builder $query): array
    {
        return (clone $query)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all() + ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
    }

    private function ordered(Builder $query): Builder
    {
        return $query->orderBy('tanggal')->orderBy('nip');
    }
}
