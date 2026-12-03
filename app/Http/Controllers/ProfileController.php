<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan form profil user.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user'    => $request->user(),
            'pegawai' => $request->user()->pegawai,
        ]);
    }

    /**
     * Update informasi profil user.
     *
     * Catatan:
     * - Di sistem kepegawaian, nama & NIP TIDAK boleh diubah oleh pegawai sendiri.
     * - Hanya email (jika digunakan) yang boleh diubah dari halaman profil.
     * - Nama & NIP dikelola oleh admin melalui modul pegawai.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->email = $request->validated('email');
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
            $user->save();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}
