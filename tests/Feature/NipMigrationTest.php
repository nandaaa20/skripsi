<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NipMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_rollback_and_reapply_preserve_leave_and_attendance(): void
    {
        $user = User::factory()->create();
        $employee = $user->pegawai()->create(['nip' => $user->nip, 'nama_lengkap' => $user->name]);
        $leave = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'jumlah_hari' => 1,
        ]);
        $attendance = $employee->kehadiran()->create(['tanggal' => '2026-12-07', 'status' => 'hadir']);
        $steps = DB::table('migrations')->where('migration', '>=', '2026_02_24_000001')->count();

        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
        $this->assertDatabaseHas('cuti', ['id' => $leave->id, 'pegawai_id' => $employee->id]);
        $this->assertDatabaseHas('kehadiran', ['id' => $attendance->id, 'pegawai_id' => $employee->id]);

        $this->artisan('migrate')->assertSuccessful();
        $this->assertDatabaseHas('cuti', ['id' => $leave->id, 'nip' => $employee->nip]);
        $this->assertDatabaseHas('kehadiran', ['id' => $attendance->id, 'nip' => $employee->nip]);
    }
}
