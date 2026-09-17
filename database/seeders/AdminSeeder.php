<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Administrador inicial de Evaluación de Talento (Club Promesas).
 *
 * La contraseña NO va en el código (el repo es público): sale de
 * ADMIN_SEED_PASSWORD. Sin esa variable, en producción no se crea nada; en
 * local se usa una de desarrollo.
 */
class AdminSeeder extends Seeder
{
    public const EMAIL = 'talento@clubpromesas.com';

    public function run(): void
    {
        $clave = env('ADMIN_SEED_PASSWORD');
        if (! $clave) {
            if (app()->environment('production')) {
                $this->command?->warn('AdminSeeder: falta ADMIN_SEED_PASSWORD; no se crea el administrador.');
                return;
            }
            $clave = 'local2026';
        }

        User::firstOrCreate(
            ['email' => env('ADMIN_SEED_EMAIL', self::EMAIL)],
            [
                'name'     => 'Admin Promesas',
                'password' => Hash::make($clave),
                'role'     => 'admin',
            ]
        );
    }
}
