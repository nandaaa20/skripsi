<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_bootstrap_command_creates_and_rotates_an_admin_account(): void
    {
        $this->artisan('simpeg:admin', ['nip' => '000001'])
            ->expectsQuestion('Nama admin', 'Admin Uji')
            ->expectsQuestion('Password baru', 'admin-first-password')
            ->expectsQuestion('Ulangi password baru', 'admin-first-password')
            ->assertSuccessful();

        $admin = User::where('nip', '000001')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('admin-first-password', $admin->password));

        $this->artisan('simpeg:admin', ['nip' => '000001'])->assertFailed();
        $this->artisan('simpeg:admin', ['nip' => '000001', '--rotate' => true])
            ->expectsQuestion('Password baru', 'admin-rotated-password')
            ->expectsQuestion('Ulangi password baru', 'admin-rotated-password')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('admin-rotated-password', $admin->refresh()->password));
        $this->assertFalse(Hash::check('admin-first-password', $admin->password));
    }

    public function test_admin_creates_an_employee_without_email_and_employee_must_replace_temporary_password(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.pegawai.store'), ['nip' => '000001', 'nama_lengkap' => 'Pegawai Uji'])
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('temporary_password');

        $password = session('temporary_password');
        $employee = User::where('nip', '000001')->firstOrFail();
        $this->assertTrue($employee->must_change_password);
        $this->assertTrue(Hash::check($password, $employee->password));
        $this->assertSame('000001', $employee->pegawai->nip);

        $this->post(route('logout'));
        $this->post(route('login'), ['nip' => $employee->nip, 'password' => $password])
            ->assertRedirect(route('dashboard'));
        $this->get(route('pegawai.dashboard'))->assertRedirect(route('profile.edit'));
        $this->patch(route('profile.update'), ['email' => 'pegawai@example.test'])
            ->assertRedirect(route('profile.edit'));
        $this->put(route('password.update'), [
            'current_password' => $password,
            'password' => 'changed-long-password',
            'password_confirmation' => 'changed-long-password',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($employee->refresh()->must_change_password);
        $this->assertFalse(Hash::check($password, $employee->password));
        $this->get(route('pegawai.dashboard'))->assertOk();
    }

    public function test_admin_correction_and_deactivation_preserve_employee_history(): void
    {
        $user = User::factory()->create();
        $employee = $user->pegawai()->create(['nip' => $user->nip, 'nama_lengkap' => $user->name]);
        $leave = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'jumlah_hari' => 1,
        ]);
        $attendance = $employee->kehadiran()->create(['tanggal' => '2026-12-07', 'status' => 'hadir']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put(route('admin.pegawai.update', $employee), ['nip' => '000002', 'nama_lengkap' => $user->name])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.pegawai.index'));
        $this->patch(route('admin.pegawai.deactivate', $employee))->assertRedirect(route('admin.pegawai.index'));

        $this->assertSame('000002', $user->refresh()->nip);
        $this->assertSame('000002', $leave->refresh()->nip);
        $this->assertSame('000002', $attendance->refresh()->nip);
        $this->assertSame('nonaktif', $employee->refresh()->status_kepegawaian);

        $this->post(route('logout'));
        $this->actingAs($user);
        $this->get(route('pegawai.dashboard'))->assertOk();
        $this->get(route('pegawai.cuti.index'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('pegawai.cuti.create'))->assertForbidden();
        $this->post(route('pegawai.cuti.store'))->assertForbidden();
        $this->patch(route('profile.update'), ['email' => null])->assertForbidden();
        $this->put(route('password.update'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect('/');
    }

    public function test_admin_reset_issues_a_new_password_for_only_that_employee(): void
    {
        $employeeUser = User::factory()->create();
        $otherUser = User::factory()->create();
        $employee = $employeeUser->pegawai()->create(['nip' => $employeeUser->nip, 'nama_lengkap' => $employeeUser->name]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.pegawai.reset-password', $employee))->assertSessionHas('temporary_password');
        $firstPassword = session('temporary_password');
        $this->post(route('admin.pegawai.reset-password', $employee))->assertSessionHas('temporary_password');
        $secondPassword = session('temporary_password');

        $this->assertNotSame($firstPassword, $secondPassword);
        $this->assertTrue(Hash::check($secondPassword, $employeeUser->refresh()->password));
        $this->assertFalse(Hash::check($firstPassword, $employeeUser->password));
        $this->assertTrue(Hash::check('password', $otherUser->refresh()->password));
    }
}
