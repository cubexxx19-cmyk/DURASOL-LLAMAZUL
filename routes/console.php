<?php

use App\Models\User;
use App\Support\GlpArchive;
use App\Support\GlpStore;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/*
| Comandos del sistema GLP
|  php artisan glp:usuario "Nombre" correo@ejemplo.com clave123   -> crea o actualiza un usuario
|  php artisan glp:respaldo                                       -> exporta todo a storage/app/respaldos
|  php artisan glp:restaurar ruta/respaldo.json                   -> importa un respaldo del módulo Respaldo
*/

Artisan::command('glp:usuario {nombre} {email} {password}', function (string $nombre, string $email, string $password) {
    if (strlen($password) < 6) {
        $this->error('La contraseña debe tener al menos 6 caracteres.');

        return 1;
    }
    $user = User::query()->updateOrCreate(['email' => strtolower($email)], ['name' => $nombre, 'password' => $password]);
    $this->info(($user->wasRecentlyCreated ? 'Usuario creado: ' : 'Usuario actualizado: ').$user->email);

    return 0;
})->purpose('Crear o actualizar un usuario del sistema');

Artisan::command('glp:respaldo {--ruta=}', function () {
    $payload = [
        'app' => 'GLP Gestion',
        'backupVersion' => 2,
        'createdAt' => now()->toIso8601String(),
        'storage' => (object) GlpStore::all(),
        'archive' => GlpArchive::between(null, null),
    ];
    $path = $this->option('ruta') ?: storage_path('app/respaldos/respaldo_GLP_'.now()->format('Ymd_Hi').'.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $this->info('Respaldo guardado en: '.$path);

    return 0;
})->purpose('Exportar todos los datos (mismo formato que el módulo Respaldo)');

Artisan::command('glp:restaurar {archivo} {--reemplazar : Borra las claves que no estén en el respaldo}', function (string $archivo) {
    if (! is_file($archivo)) {
        $this->error('No existe el archivo: '.$archivo);

        return 1;
    }
    $json = json_decode((string) file_get_contents($archivo), true);
    $storage = is_array($json) ? ($json['storage'] ?? $json) : null;
    if (! is_array($storage)) {
        $this->error('El archivo no tiene el formato de respaldo GLP.');

        return 1;
    }
    $changes = [];
    foreach ($storage as $key => $value) {
        if (GlpStore::isValidKey((string) $key)) {
            $changes[$key] = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        }
    }
    if ($this->option('reemplazar')) {
        foreach (array_keys(GlpStore::all()) as $key) {
            $changes[$key] ??= null;
        }
    }
    GlpStore::write($changes);
    if (is_array($json) && is_array($json['archive'] ?? null)) {
        $r = GlpArchive::store($json['archive']);
        $this->info("Archivo histórico: {$r['nuevas']} liquidaciones nuevas, {$r['existentes']} ya existían.");
    }
    $this->info('Restauradas '.count(array_filter($changes, fn ($v) => $v !== null)).' colecciones.');

    return 0;
})->purpose('Importar un respaldo JSON generado por el módulo Respaldo');

Artisan::command('glp:esperar-bd {--intentos=20}', function () {
    $intentos = max(1, (int) $this->option('intentos'));
    for ($i = 1; $i <= $intentos; $i++) {
        try {
            DB::connection()->getPdo();
            $this->info('Base de datos conectada.');

            return 0;
        } catch (\Throwable $e) {
            $this->warn("Esperando la base de datos ({$i}/{$intentos}): ".$e->getMessage());
            sleep(3);
        }
    }
    $this->error('No se pudo conectar a la base de datos.');

    return 1;
})->purpose('Esperar a que la base de datos esté disponible (usado al iniciar en Render)');
