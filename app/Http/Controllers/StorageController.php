<?php

namespace App\Http\Controllers;

use App\Support\GlpStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * API que usa la interfaz para guardar y leer los datos en la base de datos.
 *
 * GET  /api/datos?desde=N  -> cambios posteriores a la revisión N
 * POST /api/datos          -> {"items":[{"key":"glp_clients_v3","value":"[...]"}]}
 */
class StorageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ($request->has('desde')) {
            $since = max(0, (int) $request->query('desde'));
            $current = GlpStore::currentRevision();

            return response()->json([
                'revision' => $current,
                'items' => $since >= $current ? [] : GlpStore::changesSince($since),
            ]);
        }

        return response()->json([
            'revision' => GlpStore::currentRevision(),
            'data' => (object) GlpStore::all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.key' => ['required', 'string', 'regex:'.GlpStore::KEY_PATTERN],
            'items.*.value' => ['present', 'nullable', 'string'],
        ]);

        $changes = [];
        foreach ($request->input('items') as $item) {
            $value = $item['value'];
            if ($value !== null && ! $this->looksValid($item['key'], $value)) {
                throw ValidationException::withMessages(['items' => "Valor inválido para {$item['key']}."]);
            }
            $changes[$item['key']] = $value;
        }

        $revision = GlpStore::write($changes, $request->user()?->id);

        return response()->json(['ok' => true, 'revision' => $revision]);
    }

    /** Se acepta cualquier texto que genere la interfaz, con un límite de tamaño. */
    private function looksValid(string $key, string $value): bool
    {
        return strlen($value) <= 50 * 1024 * 1024;
    }
}
