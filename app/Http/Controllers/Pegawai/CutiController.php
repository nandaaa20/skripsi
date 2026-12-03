<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Cuti;
use App\Models\Pegawai;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CutiController extends Controller
{
    private const JENIS_CUTI = [
        'Cuti Tahunan',
        'Cuti Sakit',
        'Cuti Melahirkan',
        'Cuti Menikah',
        'Cuti Besar',
        'Cuti Khusus',
    ];

    public function index()
    {
        $pegawai = auth()->user()->pegawai;

        if (! $pegawai) {
            $cuti = collect();
        } else {
            $cuti = Cuti::where('nip', $pegawai->nip)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('pegawai.cuti.index', compact('cuti', 'pegawai'));
    }

    public function create()
    {
        $pegawai = auth()->user()->pegawai;

        if (! $pegawai) {
            abort(403, 'Data pegawai belum terdaftar');
        }

        return view('pegawai.cuti.create', [
            'pegawai' => $pegawai,
            'jenisCuti' => self::JENIS_CUTI,
            'tanggalHariIni' => now(config('app.office_timezone'))->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $pegawai = $user->pegawai;

        if (! $pegawai) {
            abort(403, 'Data pegawai belum terdaftar');
        }

        $validated = $request->validate([
            'tanggal_mulai' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.now(config('app.office_timezone'))->toDateString(),
                function ($attribute, $value, $fail) {
                    $date = Carbon::parse($value);
                    if ($date->isWeekend()) {
                        $fail('Tanggal mulai cuti harus di hari kerja (Senin-Jumat), tidak boleh di akhir pekan.');
                    }
                },
            ],
            'tanggal_selesai' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
                function ($attribute, $value, $fail) {
                    $date = Carbon::parse($value);
                    if ($date->isWeekend()) {
                        $fail('Tanggal selesai cuti harus di hari kerja (Senin-Jumat), tidak boleh di akhir pekan.');
                    }
                },
            ],
            'jenis_cuti' => ['required', 'string', Rule::in(self::JENIS_CUTI)],
            'alasan' => 'required|string|max:10000',
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai cuti harus diisi.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai cuti tidak boleh di masa lampau.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti harus diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'jenis_cuti.required' => 'Jenis cuti harus dipilih.',
            'alasan.required' => 'Alasan pengajuan cuti harus diisi.',
        ]);

        $start = Carbon::parse($validated['tanggal_mulai']);
        $end = Carbon::parse($validated['tanggal_selesai']);

        $totalHari = (int) $start->diffInDays($end) + 1;
        $jumlahHariKerja = intdiv($totalHari, 7) * 5;
        $hariTersisa = $totalHari % 7;

        for ($offset = 0; $offset < $hariTersisa; $offset++) {
            if (! $start->copy()->addDays($offset)->isWeekend()) {
                $jumlahHariKerja++;
            }
        }

        $cuti = DB::transaction(function () use ($pegawai, $validated, $jumlahHariKerja) {
            $currentEmployee = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);
            abort_if($currentEmployee->status_kepegawaian === 'nonaktif', 403, 'Akun pegawai hanya dapat membaca data.');

            if ($jumlahHariKerja > $currentEmployee->sisa_cuti) {
                $kekuranganHari = $jumlahHariKerja - $currentEmployee->sisa_cuti;
                throw ValidationException::withMessages([
                    'jumlah_hari' => "Sisa cuti tidak mencukupi. Anda mengajukan {$jumlahHariKerja} hari, sisa saat ini {$currentEmployee->sisa_cuti} hari, kurang {$kekuranganHari} hari.",
                ]);
            }

            return $currentEmployee->cuti()->create($validated + [
                'status' => 'pending',
                'jumlah_hari' => $jumlahHariKerja,
            ]);
        }, 3);

        $message = "Pengajuan cuti berhasil dikirim ({$jumlahHariKerja} hari kerja) dan menunggu persetujuan admin.";

        try {
            $this->notifyAdmins($cuti);
        } catch (Throwable $exception) {
            Log::warning('Pengiriman email pengajuan cuti gagal.', [
                'cuti_id' => $cuti->id,
                'exception_type' => $exception::class,
            ]);

            $message .= ' Email pemberitahuan gagal dikirim.';
        }

        return redirect()
            ->route('pegawai.cuti.index')
            ->with('success', $message);
    }

    private function notifyAdmins(Cuti $cuti): void
    {
        $admins = User::where('role', 'admin')
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        if ($admins === []) {
            return;
        }

        $html = view('emails.cuti.pengajuan-admin', [
            'namaPegawai' => $cuti->pegawai->nama_lengkap,
            'nipPegawai' => $cuti->nip,
            'jenisCuti' => $cuti->jenis_cuti,
            'tanggalMulai' => Carbon::parse($cuti->tanggal_mulai)->translatedFormat('d M Y'),
            'tanggalSelesai' => Carbon::parse($cuti->tanggal_selesai)->translatedFormat('d M Y'),
            'jumlahHari' => $cuti->jumlah_hari,
            'alasan' => $cuti->alasan,
        ])->render();

        Mail::send([], [], function ($message) use ($admins, $html) {
            $message->to($admins)
                ->subject('📩 Pengajuan Cuti Baru - SIMPEG')
                ->html($html);
        });
    }
}
