<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceForeignKeys('cascade', 'restrict');
    }

    public function down(): void
    {
        $this->replaceForeignKeys('restrict', 'cascade');
    }

    private function replaceForeignKeys(string $onUpdate, string $onDelete): void
    {
        Schema::table('pegawai', function (Blueprint $table) use ($onDelete) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete($onDelete);
        });

        foreach (['cuti', 'kehadiran'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($onUpdate, $onDelete) {
                $table->dropForeign(['nip']);
                $table->foreign('nip')->references('nip')->on('pegawai')->onDelete($onDelete)->onUpdate($onUpdate);
            });
        }
    }
};
