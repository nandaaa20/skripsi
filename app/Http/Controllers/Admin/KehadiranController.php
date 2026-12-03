<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kehadiran;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KehadiranController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = $filters['tanggal'] ?? now(config('app.office_timezone'))->toDateString();

        $kehadiran = Kehadiran::with(['pegawai', 'corrections.actor:id,name'])
            ->where('tanggal', $tanggal)
            ->orderBy('nip')
            ->get();

        return view('admin.kehadiran.index', compact('kehadiran', 'tanggal'));
    }

    public function create()
    {
        $pegawai = Pegawai::orderBy('nama_lengkap')->get();
        $tanggalDefault = now(config('app.office_timezone'))->toDateString();

        return view('admin.kehadiran.create', compact('pegawai', 'tanggalDefault'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nip' => ['required', 'string', 'max:50', 'exists:pegawai,nip'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', 'in:hadir,izin,sakit,alpha'],
            'keterangan' => ['nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $data) {
            // The employee row exists even before the first attendance entry for a date.
            $pegawai = Pegawai::where('nip', $data['nip'])->lockForUpdate()->firstOrFail();

            $kehadiran = Kehadiran::lockForUpdate()->firstOrNew([
                'nip' => $pegawai->nip,
                'tanggal' => $data['tanggal'],
            ]);
            $kehadiran->fill([
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            if ($kehadiran->exists && $kehadiran->isDirty(['status', 'keterangan'])) {
                $kehadiran->corrections()->create([
                    'user_id' => $request->user()->id,
                    'previous_status' => $kehadiran->getOriginal('status'),
                    'new_status' => $kehadiran->status,
                    'previous_note' => $kehadiran->getOriginal('keterangan'),
                    'new_note' => $kehadiran->keterangan,
                ]);
            }

            $kehadiran->save();
        }, 3);

        return redirect()
            ->route('admin.kehadiran.index', ['tanggal' => $data['tanggal']])
            ->with('success', 'Data kehadiran berhasil disimpan.');
    }
}
