<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PegawaiController extends Controller
{
    /**
     * Tampilkan daftar pegawai.
     */
// app/Http/Controllers/Admin/PegawaiController.php

    public function index(Request $request)
    {
        $query = Pegawai::query()->with('user');

        // Search: NIP, Nama, Jabatan, Departemen
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                ->orWhere('nama_lengkap', 'like', "%{$search}%")
                ->orWhere('jabatan', 'like', "%{$search}%")
                ->orWhere('departemen', 'like', "%{$search}%");
            });
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status_kepegawaian', $request->status);
        }

        // Pagination dengan query string (preserve query parameters for pagination links)
        $pegawai = $query->latest()
                        ->paginate(10)
                        ->appends($request->query());

        return view('admin.pegawai.index', compact('pegawai'));
    }


    /**
     * Form tambah pegawai.
     */
    public function create()
    {
        $listJabatan    = $this->getListJabatan();
        $listDepartemen = $this->getListDepartemen();

        // $pegawai = null untuk form gabungan create/edit
        $pegawai = null;

        return view('admin.pegawai.create', compact('listJabatan', 'listDepartemen', 'pegawai'));
    }

     // * Simpan pegawai baru + auto buat akun user.
    public function store(Request $request)
    {
        $request->validate([
            'nip'               => 'required|string|max:50|unique:pegawai,nip|unique:users,nip',
            'nama_lengkap'      => 'required|string|max:150',
            'jabatan'           => 'nullable|string|max:100',
            'departemen'        => 'nullable|string|max:100',
            'jenis_kelamin'     => 'nullable|in:L,P',
            'tanggal_lahir'     => 'nullable|date',
            'email'             => 'nullable|email:rfc,dns|max:255|unique:users,email',
            'no_telepon'        => 'nullable|string|max:20',
            'alamat'            => 'nullable|string',
            'tanggal_masuk'     => 'nullable|date',
            'status_kepegawaian'=> 'nullable|in:aktif,nonaktif,kontrak',
        ]);

        $passwordAwal = Str::random(24);

        DB::transaction(function () use ($request, $passwordAwal) {
            $user = new User([
                'nip' => $request->nip,
                'name' => $request->nama_lengkap,
                'email' => $request->email,
                'password' => $passwordAwal,
                'role' => 'pegawai',
            ]);
            $user->must_change_password = true;
            $user->save();

            $user->pegawai()->create([
                'nip' => $request->nip,
                'nama_lengkap' => $request->nama_lengkap,
                'jabatan' => $request->jabatan,
                'departemen' => $request->departemen,
                'jenis_kelamin' => $request->jenis_kelamin,
                'tanggal_lahir' => $request->tanggal_lahir,
                'no_telepon' => $request->no_telepon,
                'alamat' => $request->alamat,
                'tanggal_masuk' => $request->tanggal_masuk,
                'status_kepegawaian' => $request->status_kepegawaian ?? 'aktif',
                'kuota_cuti' => 12,
                'sisa_cuti' => 12,
            ]);
        });

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', 'Data pegawai dan akun login berhasil dibuat.')
            ->with('temporary_password', $passwordAwal);
    }

    /**
     * Detail pegawai.
     */
    public function show(Pegawai $pegawai)
    {
        $pegawai->load('user');

        return view('admin.pegawai.show', compact('pegawai'));
    }

    /**
     * Form edit pegawai.
     */
    public function edit(Pegawai $pegawai)
    {
        $pegawai->load('user');

        $listJabatan    = $this->getListJabatan();
        $listDepartemen = $this->getListDepartemen();

        return view('admin.pegawai.edit', compact('pegawai', 'listJabatan', 'listDepartemen'));
    }

    /**
     * Update data pegawai + update akun user.
     */
    public function update(Request $request, Pegawai $pegawai)
    {
        $request->validate([
            'nip'               => 'required|string|max:50|unique:pegawai,nip,' . $pegawai->id
                                                        . '|unique:users,nip,' . $pegawai->user_id,
            'nama_lengkap'      => 'required|string|max:150',
            'jabatan'           => 'nullable|string|max:100',
            'departemen'        => 'nullable|string|max:100',
            'jenis_kelamin'     => 'nullable|in:L,P',
            'tanggal_lahir'     => 'nullable|date',
            'email'             => 'nullable|email:rfc,dns|max:255|unique:users,email,' . $pegawai->user_id,
            'no_telepon'        => 'nullable|string|max:20',
            'alamat'            => 'nullable|string',
            'tanggal_masuk'     => 'nullable|date',
            'status_kepegawaian'=> 'nullable|in:aktif,nonaktif,kontrak',
        ]);

        DB::transaction(function () use ($request, $pegawai) {
            if ($user = $pegawai->user) {
                $user->fill(['nip' => $request->nip, 'name' => $request->nama_lengkap, 'email' => $request->email]);
                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }
                $user->save();
            }

            $pegawai->update([
                'nip' => $request->nip,
                'nama_lengkap' => $request->nama_lengkap,
                'jabatan' => $request->jabatan,
                'departemen' => $request->departemen,
                'jenis_kelamin' => $request->jenis_kelamin,
                'tanggal_lahir' => $request->tanggal_lahir,
                'no_telepon' => $request->no_telepon,
                'alamat' => $request->alamat,
                'tanggal_masuk' => $request->tanggal_masuk,
                'status_kepegawaian' => $request->status_kepegawaian ?? $pegawai->status_kepegawaian,
            ]);
        });

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function deactivate(Pegawai $pegawai)
    {
        $pegawai->update(['status_kepegawaian' => 'nonaktif']);

        return redirect()
            ->route('admin.pegawai.index')
            ->with('success', 'Pegawai dinonaktifkan. Riwayat tetap tersedia.');
    }

    /**
     * List jabatan (bisa disesuaikan dengan instansi).
     */
    protected function getListJabatan(): array
    {
        return [
            'Staff',
            'Supervisor',
            'Manager',
            'Kepala Bagian',
        ];
    }

    /**
     * List departemen (bisa disesuaikan dengan instansi).
     */
    protected function getListDepartemen(): array
    {
        return [
            'Keuangan',
            'SDM',
            'Umum',
            'IT',
            'Produksi',
        ];
    }

    public function resetPassword(Pegawai $pegawai)
    {
        if ($user = $pegawai->user) {
            $password = Str::random(24);
            $user->password = $password;
            $user->must_change_password = true;
            $user->setRememberToken(Str::random(60));
            $user->save();

            return redirect()->route('admin.pegawai.show', $pegawai)
                ->with('temporary_password', $password);
        }

        return back()->with('error', 'Akun user belum terhubung dengan pegawai ini.');
    }

}
