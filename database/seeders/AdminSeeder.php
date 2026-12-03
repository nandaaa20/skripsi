<?php

namespace Database\Seeders;

use Illuminate\Console\Command;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->command === null || $this->command->option('no-interaction')) {
            throw new RuntimeException('Jalankan AdminSeeder dari terminal interaktif.');
        }

        $nip = trim((string) $this->command->ask('NIP admin'));

        if ($this->command->call('simpeg:admin', ['nip' => $nip]) !== Command::SUCCESS) {
            throw new RuntimeException('Akun admin gagal dibuat.');
        }
    }
}
