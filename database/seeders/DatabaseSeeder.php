<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Crea (o actualiza) el usuario administrador con las variables de entorno
     * ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD. Así, en Render basta con
     * cambiar esas variables y volver a publicar para cambiar la clave.
     */
    public function run(): void
    {
        $email = strtolower(trim((string) env('ADMIN_EMAIL', ''))) ?: 'admin@durasol.pe';
        $password = (string) env('ADMIN_PASSWORD', '') ?: 'durasol2026';

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => (string) env('ADMIN_NAME', 'Administrador'), 'password' => $password],
        );

        $this->command?->info(($user->wasRecentlyCreated ? 'Administrador creado: ' : 'Administrador actualizado: ').$email);
    }
}
