<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CutiController extends Controller
{
    public function index()
    {
        $cuti = Cuti::with('pegawai')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.cuti.index', compact('cuti'));
    }

    public function show(Cuti $cuti)
    {
        $cuti->load('pegawai.user');

        return view('admin.cuti.show', compact('cuti'));
    }

    public function updateStatus(Request $request, Cuti $cuti)
    {
        $validated = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'catatan_admin' => 'nullable|string|max:10000',
        ]);

        $error = DB::transaction(function () use ($validated, $cuti) {
            $pending = Cuti::query()->lockForUpdate()->findOrFail($cuti->id);

            if ($pending->status !== 'pending') {
                return 'Keputusan cuti sudah ditetapkan dan tidak dapat diubah lagi.';
            }

            if ($validated['status'] === 'disetujui') {
                $pegawai = $pending->pegawai()->lockForUpdate()->firstOrFail();

                if ($pegawai->sisa_cuti < $pending->jumlah_hari) {
                    return 'Sisa cuti pegawai tidak mencukupi untuk menyetujui pengajuan ini.';
                }

                $pegawai->decrement('sisa_cuti', $pending->jumlah_hari);
            }

            $pending->update([
                'status' => $validated['status'],
                'catatan_admin' => $validated['catatan_admin'] ?? null,
            ]);

            return null;
        }, 3);

        if ($error !== null) {
            return redirect()
                ->route('admin.cuti.show', $cuti)
                ->with('error', $error);
        }

        $cuti->refresh();
        $message = 'Status pengajuan cuti berhasil diperbarui.';

        try {
            $this->notifyEmployee($cuti);
        } catch (Throwable $exception) {
            Log::warning('Pengiriman email keputusan cuti gagal.', [
                'cuti_id' => $cuti->id,
                'exception_type' => $exception::class,
            ]);

            $message .= ' Email pemberitahuan gagal dikirim.';
        }

        return redirect()
            ->route('admin.cuti.show', $cuti)
            ->with('success', $message);
    }

    private function notifyEmployee(Cuti $cuti): void
    {
        $emailPegawai = $cuti->pegawai?->user?->email;

        if (! $emailPegawai) {
            return;
        }

        $statusText = ucfirst($cuti->status);
        $html = view('emails.cuti.status-pegawai', [
            'namaPegawai' => $cuti->pegawai->nama_lengkap,
            'statusText' => $statusText,
            'statusColor' => $cuti->status === 'disetujui' ? '#059669' : '#DC2626',
            'jenisCuti' => $cuti->jenis_cuti,
            'tanggalMulai' => Carbon::parse($cuti->tanggal_mulai)->translatedFormat('d M Y'),
            'tanggalSelesai' => Carbon::parse($cuti->tanggal_selesai)->translatedFormat('d M Y'),
            'jumlahHari' => $cuti->jumlah_hari,
            'catatanAdmin' => $cuti->catatan_admin,
        ])->render();

        Mail::send([], [], function ($message) use ($emailPegawai, $statusText, $html) {
            $message->to($emailPegawai)
                ->subject("📌 Status Pengajuan Cuti: {$statusText}")
                ->html($html);
        });
    }
}
