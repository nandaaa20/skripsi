<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProvisionAdmin extends Command
{
    protected $signature = 'simpeg:admin {nip} {--rotate : Replace the password of an existing admin}';

    protected $description = 'Create an admin account or rotate its password interactively';

    public function handle(): int
    {
        $nip = $this->argument('nip');
        $user = User::where('nip', $nip)->first();
        $rotate = $this->option('rotate');

        if (($rotate && $user?->role !== 'admin') || (! $rotate && $user)) {
            $this->error('NIP tidak dapat dipakai untuk operasi ini.');

            return self::FAILURE;
        }

        $data = [
            'nip' => $nip,
            'name' => $user?->name ?? $this->ask('Nama admin'),
            'password' => $this->secret('Password baru'),
            'password_confirmation' => $this->secret('Ulangi password baru'),
        ];

        $validator = Validator::make($data, [
            'nip' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user ??= new User(['nip' => $nip, 'name' => $data['name'], 'role' => 'admin']);
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->info('Akun admin siap digunakan.');

        return self::SUCCESS;
    }
}
