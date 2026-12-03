<?php

namespace Tests\Feature;

use App\Models\Kehadiran;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_uses_office_date_and_corrects_the_same_record(): void
    {
        config(['app.office_timezone' => 'Asia/Jakarta']);
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(17, 1));
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $pegawai = $this->createEmployee('SDM');

        $this->get(route('admin.kehadiran.index'))
            ->assertOk()
            ->assertViewHas('tanggal', '2026-12-02');

        $data = [
            'nip' => $pegawai->nip,
            'tanggal' => '2026-12-02',
        ];

        $this->post(route('admin.kehadiran.store'), $data + ['status' => 'hadir', 'keterangan' => 'Piket'])
            ->assertRedirect(route('admin.kehadiran.index', ['tanggal' => $data['tanggal']]));
        $this->assertDatabaseCount('kehadiran_corrections', 0);

        $this->get(route('admin.dashboard'))->assertViewHas('hadirHariIni', 1);

        $correction = $data + ['status' => 'izin', 'keterangan' => 'Izin disetujui'];
        $this->post(route('admin.kehadiran.store'), $correction)
            ->assertSessionHasNoErrors();
        $this->post(route('admin.kehadiran.store'), $correction)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('kehadiran', 1);
        $this->assertDatabaseHas('kehadiran', $correction);
        $this->assertDatabaseCount('kehadiran_corrections', 1);
        $this->assertDatabaseHas('kehadiran_corrections', [
            'kehadiran_id' => Kehadiran::firstOrFail()->id,
            'user_id' => $admin->id,
            'previous_status' => 'hadir',
            'new_status' => 'izin',
            'previous_note' => 'Piket',
            'new_note' => 'Izin disetujui',
        ]);
        $this->get(route('admin.kehadiran.index', ['tanggal' => $data['tanggal']]))
            ->assertSee('Riwayat koreksi')
            ->assertSee('Piket');
        $this->get(route('admin.dashboard'))
            ->assertViewHas('hadirHariIni', 0)
            ->assertViewHas('izinHariIni', 1);
    }

    public function test_report_validation_rejects_invalid_filters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson(route('admin.laporan.pegawai', ['status' => 'unknown']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->getJson(route('admin.laporan.kehadiran.pdf', ['bulan' => 13]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('bulan');

        $this->getJson(route('admin.laporan.cuti', [
            'tanggal_dari' => '2026-12-09',
            'tanggal_sampai' => '2026-12-01',
        ]))->assertUnprocessable()->assertJsonValidationErrors('tanggal_sampai');
    }

    public function test_each_report_can_render_and_export_a_pdf(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $included = $this->createEmployee('SDM');
        $excluded = $this->createEmployee('IT');

        foreach ([$included, $excluded] as $pegawai) {
            $pegawai->cuti()->create([
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'jenis_cuti' => 'Tahunan',
                'jumlah_hari' => 1,
            ]);
            Kehadiran::create([
                'nip' => $pegawai->nip,
                'tanggal' => '2026-12-03',
                'status' => 'hadir',
            ]);
        }

        $reports = [
            'pegawai' => ['departemen' => 'SDM'],
            'cuti' => ['departemen' => 'SDM', 'tanggal_sampai' => '2026-12-03'],
            'kehadiran' => ['departemen' => 'SDM', 'bulan' => '12', 'tahun' => '2026'],
        ];

        foreach ($reports as $report => $filters) {
            $this->get(route("admin.laporan.{$report}", $filters))
                ->assertOk()
                ->assertSee($included->nip)
                ->assertDontSee($excluded->nip);

            $pdf = $this->get(route("admin.laporan.{$report}.pdf", $filters));
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
    }

    private function createEmployee(string $department): Pegawai
    {
        $user = User::factory()->create();

        return $user->pegawai()->create([
            'nip' => $user->nip,
            'nama_lengkap' => $user->name,
            'departemen' => $department,
        ]);
    }
}
