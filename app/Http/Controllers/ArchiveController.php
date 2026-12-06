<?php

namespace App\Http\Controllers;

use App\Support\GlpArchive;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET  /api/archivo?desde=YYYY-MM-DD&hasta=YYYY-MM-DD -> liquidaciones archivadas
 * POST /api/archivo {"liquidations":[...]}              -> archiva (sin duplicar)
 */
class ArchiveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'liquidations' => GlpArchive::between($request->query('desde'), $request->query('hasta')),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'liquidations' => ['present', 'array', 'max:20000'],
        ]);

        $result = GlpArchive::store($request->input('liquidations', []), $request->user()?->id);

        return response()->json(['ok' => true] + $result);
    }
}
