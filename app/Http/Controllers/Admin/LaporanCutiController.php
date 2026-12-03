<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanCutiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $cuti = $this->query($filters)->paginate(25)->withQueryString();
        $listJenis = Cuti::query()->whereNotNull('jenis_cuti')->distinct()->orderBy('jenis_cuti')->pluck('jenis_cuti');
        $listDepartemen = Pegawai::query()
            ->whereHas('cuti')
            ->whereNotNull('departemen')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen');

        return view('admin.Laporan.cuti.index', $filters + compact('cuti', 'listJenis', 'listDepartemen'));
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $printedAt = now(config('app.office_timezone'));
        $pdf = Pdf::loadView('admin.Laporan.cuti.pdf', $filters + [
            'cuti' => $this->query($filters)->get(),
            'printed_at' => $printedAt,
        ])->setPaper('A4', 'landscape');

        return $pdf->download('laporan_cuti_'.$printedAt->format('Ymd_His').'.pdf');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,disetujui,ditolak'],
            'jenis_cuti' => ['nullable', 'string', 'max:50'],
            'departemen' => ['nullable', 'string', 'max:100'],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('tanggal_dari'), 'after_or_equal:tanggal_dari'),
            ],
        ]);

        return [
            'status' => $data['status'] ?? null,
            'jenis' => $data['jenis_cuti'] ?? null,
            'departemen' => $data['departemen'] ?? null,
            'tanggalDari' => $data['tanggal_dari'] ?? null,
            'tanggalSampai' => $data['tanggal_sampai'] ?? null,
        ];
    }

    private function query(array $filters): Builder
    {
        return Cuti::with('pegawai')
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['jenis'] !== null, fn (Builder $query) => $query->where('jenis_cuti', $filters['jenis']))
            ->when($filters['departemen'] !== null, fn (Builder $query) => $query
                ->whereHas('pegawai', fn (Builder $pegawai) => $pegawai->where('departemen', $filters['departemen'])))
            ->when($filters['tanggalDari'], fn (Builder $query, string $tanggal) => $query->where('tanggal_mulai', '>=', $tanggal))
            ->when($filters['tanggalSampai'], fn (Builder $query, string $tanggal) => $query->where('tanggal_selesai', '<=', $tanggal))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id');
    }
}
