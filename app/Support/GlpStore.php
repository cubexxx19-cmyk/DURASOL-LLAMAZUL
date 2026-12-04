<?php

namespace App\Support;

use App\Models\StorageItem;
use Illuminate\Support\Facades\DB;

/**
 * Almacén central de los datos del sistema GLP.
 *
 * Toda escritura recibe un número de revisión creciente; así cada navegador
 * conectado puede pedir "lo que cambió desde la revisión N" y mantenerse al día.
 */
class GlpStore
{
    public const KEY_PATTERN = '/^glp_[A-Za-z0-9_\-]{1,120}$/';

    public static function isValidKey(string $key): bool
    {
        return (bool) preg_match(self::KEY_PATTERN, $key);
    }

    public static function currentRevision(): int
    {
        return (int) DB::table('glp_sync_counter')->where('id', 1)->value('value');
    }

    /** @return array<string,string> Colecciones existentes (sin las eliminadas). */
    public static function all(): array
    {
        return StorageItem::query()
            ->whereNotNull('value')
            ->orderBy('key')
            ->pluck('value', 'key')
            ->all();
    }

    /** @return array<int,array{key:string,value:?string,revision:int}> */
    public static function changesSince(int $revision): array
    {
        return StorageItem::query()
            ->where('revision', '>', $revision)
            ->orderBy('revision')
            ->get(['key', 'value', 'revision'])
            ->map(fn (StorageItem $i) => ['key' => $i->key, 'value' => $i->value, 'revision' => $i->revision])
            ->all();
    }

    /**
     * Guarda varios cambios en una sola transacción.
     *
     * @param  array<string,?string>  $changes  clave => valor (null para eliminar)
     */
    public static function write(array $changes, ?int $userId = null): int
    {
        if ($changes === []) {
            return self::currentRevision();
        }

        return DB::transaction(function () use ($changes, $userId) {
            $counter = DB::table('glp_sync_counter')->where('id', 1)->lockForUpdate()->first();
            $revision = (int) ($counter->value ?? 0);

            foreach ($changes as $key => $value) {
                $revision++;
                StorageItem::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'revision' => $revision, 'updated_by' => $userId],
                );
            }

            DB::table('glp_sync_counter')->where('id', 1)->update(['value' => $revision]);

            return $revision;
        });
    }
}
