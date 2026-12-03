<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_provisions_an_admin_without_an_employee_profile(): void
    {
        $this->artisan('db:seed', ['--class' => AdminSeeder::class])
            ->expectsQuestion('NIP admin', '000001')
            ->expectsQuestion('Nama admin', 'Admin Uji')
            ->expectsQuestion('Password baru', 'admin-test-password')
            ->expectsQuestion('Ulangi password baru', 'admin-test-password')
            ->assertSuccessful();

        $admin = User::where('nip', '000001')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('admin-test-password', $admin->password));
        $this->assertNull($admin->pegawai);
    }
}
