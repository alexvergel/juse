<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 8)->nullable()->unique();
            $table->string('first_names')->nullable();
            $table->string('paternal_surname')->nullable();
            $table->string('maternal_surname')->nullable();
            $table->boolean('is_approved')->default(true)->index();
        });

        $users = DB::table('users')
            ->select(['id', 'name'])
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            $base = preg_replace('/[^a-z]/', '', Str::lower(Str::ascii($user->name))) ?: 'usuario';
            $username = Str::substr(str_repeat($base, (int) ceil(8 / Str::length($base))), 0, 8);
            $attempt = 0;

            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                if ($attempt >= 456976) {
                    throw new RuntimeException('No se pudo generar un usuario único para las cuentas existentes.');
                }

                $suffix = '';
                $suffixNumber = $attempt++;

                for ($position = 0; $position < 4; $position++) {
                    $suffix = chr(97 + ($suffixNumber % 26)).$suffix;
                    $suffixNumber = intdiv($suffixNumber, 26);
                }

                $username = Str::substr($base, 0, 4).$suffix;
            }

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'username' => $username,
                    'first_names' => $user->name,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropIndex('users_is_approved_index');
            $table->dropColumn([
                'username',
                'first_names',
                'paternal_surname',
                'maternal_surname',
                'is_approved',
            ]);
        });
    }
};
