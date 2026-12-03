<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LaporanPegawaiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $pegawai = $this->query($filters)->paginate(25)->withQueryString();
        $listJabatan = Pegawai::query()->whereNotNull('jabatan')->distinct()->orderBy('jabatan')->pluck('jabatan');
        $listDepartemen = Pegawai::query()->whereNotNull('departemen')->distinct()->orderBy('departemen')->pluck('departemen');

        return view('admin.Laporan.pegawai.index', $filters + compact('pegawai', 'listJabatan', 'listDepartemen'));
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->filters($request);
        $printedAt = now(config('app.office_timezone'));
        $pdf = Pdf::loadView('admin.Laporan.pegawai.pdf', $filters + [
            'pegawai' => $this->query($filters)->get(),
            'printed_at' => $printedAt,
        ])->setPaper('A4', 'portrait');

        return $pdf->download('laporan_pegawai_'.$printedAt->format('Ymd_His').'.pdf');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:aktif,nonaktif,kontrak'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'departemen' => ['nullable', 'string', 'max:100'],
        ]);

        return $data + ['status' => null, 'jabatan' => null, 'departemen' => null];
    }

    private function query(array $filters): Builder
    {
        return Pegawai::query()
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status_kepegawaian', $status))
            ->when($filters['jabatan'] !== null, fn (Builder $query) => $query->where('jabatan', $filters['jabatan']))
            ->when($filters['departemen'] !== null, fn (Builder $query) => $query->where('departemen', $filters['departemen']))
            ->orderBy('nama_lengkap')
            ->orderBy('id');
    }
}
