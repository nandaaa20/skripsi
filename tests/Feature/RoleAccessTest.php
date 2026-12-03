<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_both_dashboards(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('pegawai.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_is_routed_to_the_admin_dashboard_and_cannot_submit_leave(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('pegawai.cuti.store'))->assertForbidden();
    }

    public function test_employee_is_routed_to_the_employee_dashboard_and_cannot_access_admin_functions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('pegawai.dashboard'));
        $this->get(route('admin.pegawai.index'))->assertForbidden();
        $this->post(route('admin.pegawai.reset-password', $this->createEmployee($user)))->assertForbidden();
    }

    public function test_employee_leave_history_contains_only_their_own_requests(): void
    {
        $user = User::factory()->create();
        $employee = $this->createEmployee($user);
        $otherEmployee = $this->createEmployee(User::factory()->create());

        $ownLeave = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'jenis_cuti' => 'Tahunan',
            'jumlah_hari' => 1,
        ]);
        $otherEmployee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'jenis_cuti' => 'Tahunan',
            'jumlah_hari' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('pegawai.cuti.index'))
            ->assertOk()
            ->assertViewHas('cuti', fn ($requests) => $requests->pluck('id')->all() === [$ownLeave->id]);
    }

    private function createEmployee(User $user): Pegawai
    {
        return $user->pegawai()->create([
            'nip' => $user->nip,
            'nama_lengkap' => $user->name,
        ]);
    }
}
