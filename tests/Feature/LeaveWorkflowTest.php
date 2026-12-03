<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_malformed_dates_and_unknown_leave_types_return_validation_errors(): void
    {
        $employee = $this->createEmployee();
        $this->travelTo(Carbon::parse('2026-12-07 09:00:00'));

        $this->actingAs($employee->user)
            ->from(route('pegawai.cuti.create'))
            ->post(route('pegawai.cuti.store'), [
                'tanggal_mulai' => 'tanggal-tidak-valid',
                'tanggal_selesai' => '2026-12-08',
                'jenis_cuti' => 'Di luar pilihan formulir',
                'alasan' => 'Keperluan keluarga',
            ])
            ->assertRedirect(route('pegawai.cuti.create'))
            ->assertSessionHasErrors(['tanggal_mulai', 'jenis_cuti']);

        $this->assertDatabaseCount('cuti', 0);
    }

    public function test_submission_counts_weekdays_and_survives_notification_failure(): void
    {
        $employee = $this->createEmployee();
        User::factory()->create(['role' => 'admin']);
        $this->travelTo(Carbon::parse('2026-12-07 09:00:00'));
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('SMTP unavailable'));

        $this->actingAs($employee->user)
            ->post(route('pegawai.cuti.store'), [
                'tanggal_mulai' => '2026-12-11',
                'tanggal_selesai' => '2026-12-14',
                'jenis_cuti' => 'Cuti Tahunan',
                'alasan' => 'Keperluan keluarga',
            ])
            ->assertRedirect(route('pegawai.cuti.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cuti', [
            'nip' => $employee->nip,
            'jumlah_hari' => 2,
            'status' => 'pending',
        ]);
        $this->assertSame(12, $employee->fresh()->sisa_cuti);
    }

    public function test_leave_dates_use_the_office_day_at_midnight(): void
    {
        config(['app.office_timezone' => 'Asia/Jakarta']);
        $employee = $this->createEmployee();
        $this->travelTo(Carbon::parse('2026-12-07 17:00:00', 'UTC'));

        $this->actingAs($employee->user)
            ->from(route('pegawai.cuti.create'))
            ->post(route('pegawai.cuti.store'), [
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-08',
                'jenis_cuti' => 'Cuti Tahunan',
                'alasan' => 'Keperluan keluarga',
            ])
            ->assertRedirect(route('pegawai.cuti.create'))
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('cuti', 0);
    }

    public function test_admin_decision_survives_notification_failure_and_a_stale_request_cannot_debit_again(): void
    {
        $employee = $this->createEmployee(3);
        $cuti = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-08',
            'jenis_cuti' => 'Cuti Tahunan',
            'jumlah_hari' => 2,
        ]);
        $staleCuti = $cuti->fresh();
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('SMTP unavailable'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.cuti.updateStatus', $cuti), ['status' => 'disetujui'])
            ->assertRedirect(route('admin.cuti.show', $cuti))
            ->assertSessionHas('success');

        Route::bind('cuti', fn () => $staleCuti);

        $this->post(route('admin.cuti.updateStatus', $cuti), ['status' => 'disetujui'])
            ->assertRedirect(route('admin.cuti.show', $cuti))
            ->assertSessionHas('error');

        $this->assertSame('disetujui', $cuti->fresh()->status);
        $this->assertSame(1, $employee->fresh()->sisa_cuti);
    }

    public function test_second_pending_request_stays_pending_if_previous_approval_spent_the_balance(): void
    {
        $employee = $this->createEmployee(2);
        $first = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-08',
            'jenis_cuti' => 'Cuti Tahunan',
            'jumlah_hari' => 2,
        ]);
        $second = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-09',
            'jenis_cuti' => 'Cuti Tahunan',
            'jumlah_hari' => 1,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.cuti.updateStatus', $first), ['status' => 'disetujui'])
            ->assertSessionHas('success');

        $this->post(route('admin.cuti.updateStatus', $second), ['status' => 'disetujui'])
            ->assertSessionHas('error');

        $this->assertSame('pending', $second->fresh()->status);
        $this->assertSame(0, $employee->fresh()->sisa_cuti);
    }

    private function createEmployee(int $balance = 12): Pegawai
    {
        $user = User::factory()->create();

        return $user->pegawai()->create([
            'nip' => $user->nip,
            'nama_lengkap' => $user->name,
            'sisa_cuti' => $balance,
        ]);
    }
}
