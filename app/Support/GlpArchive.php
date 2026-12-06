<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Archivo histórico de liquidaciones (cierres de mes).
 * Cada liquidación se guarda una sola vez, identificada por su id.
 */
class GlpArchive
{
    public const TABLE = 'glp_liquidation_archive';

    /** Identificador estable de una liquidación (el suyo, o uno derivado de su contenido). */
    public static function idFor(array $liq): string
    {
        $id = trim((string) ($liq['id'] ?? $liq['createdAt'] ?? ''));

        return $id !== '' ? mb_substr($id, 0, 255) : 'hash:'.sha1(json_encode($liq, JSON_UNESCAPED_UNICODE));
    }

    public static function dateFor(array $liq): ?string
    {
        $date = substr((string) ($liq['saleDate'] ?? $liq['liqDate'] ?? ''), 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
    }

    /**
     * Guarda liquidaciones; si una ya estaba archivada no se duplica.
     *
     * @param  array<int,array<string,mixed>>  $liquidations
     * @return array{nuevas:int,existentes:int}
     */
    public static function store(array $liquidations, ?int $userId = null): array
    {
        $nuevas = 0;
        $existentes = 0;

        DB::transaction(function () use ($liquidations, $userId, &$nuevas, &$existentes) {
            foreach ($liquidations as $liq) {
                if (! is_array($liq)) {
                    continue;
                }
                $id = self::idFor($liq);
                if (DB::table(self::TABLE)->where('liq_id', $id)->exists()) {
                    $existentes++;

                    continue;
                }
                DB::table(self::TABLE)->insert([
                    'liq_id' => $id,
                    'sale_date' => self::dateFor($liq),
                    'payload' => json_encode($liq, JSON_UNESCAPED_UNICODE),
                    'archived_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $nuevas++;
            }
        });

        return ['nuevas' => $nuevas, 'existentes' => $existentes];
    }

    /** @return array<int,array<string,mixed>> */
    public static function between(?string $from, ?string $to): array
    {
        $query = DB::table(self::TABLE)->orderBy('sale_date')->orderBy('id');
        if ($from) {
            $query->where(function ($q) use ($from) {
                $q->where('sale_date', '>=', $from)->orWhereNull('sale_date');
            });
        }
        if ($to) {
            $query->where(function ($q) use ($to) {
                $q->where('sale_date', '<=', $to)->orWhereNull('sale_date');
            });
        }

        return $query->pluck('payload')
            ->map(fn ($p) => json_decode((string) $p, true))
            ->filter(fn ($p) => is_array($p))
            ->values()
            ->all();
    }
}
