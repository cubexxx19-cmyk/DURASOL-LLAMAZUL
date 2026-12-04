<?php

namespace App\Http\Controllers;

use App\Support\GlpStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sirve la interfaz original (sin cambios visuales) y le agrega la conexión
 * con la base de datos a través de public/js/glp-sync.js.
 */
class AppController extends Controller
{
    public const MODULES = [
        'resumen', 'clientes', 'zonas', 'liquidacion', 'bonificacion',
        'creditos', 'balones', 'prevencion', 'respaldo',
    ];

    public function index(Request $request): Response
    {
        $html = file_get_contents(resource_path('glp/app.html'));

        $config = [
            'csrf' => csrf_token(),
            'apiUrl' => url('/api/datos'),
            'modulesUrl' => url('/modulos'),
            'loginUrl' => route('login'),
            'pollMs' => (int) config('glp.poll_ms', 15000),
            'user' => $request->user()?->name,
            'revision' => GlpStore::currentRevision(),
            'data' => (object) GlpStore::all(),
        ];

        $head = '<meta name="csrf-token" content="'.e(csrf_token()).'">'
            .'<link rel="icon" href="'.e(asset('img/durasol-logo.webp')).'">'
            .'<script>window.GLP_CONFIG='.$this->json($config).';</script>'
            .'<script src="'.e($this->syncScriptUrl()).'"></script>';

        $html = str_replace(
            ['{{GLP_HEAD}}', '{{ASSET_LOGO}}', '{{USER_NAME}}', '{{LOGOUT_URL}}'],
            [$head, e(asset('img/durasol-logo.webp')), e($request->user()?->name ?? ''), e(route('logout'))],
            $html,
        );

        return $this->noStore($html);
    }

    public function module(string $modulo): Response
    {
        abort_unless(in_array($modulo, self::MODULES, true), 404);

        $html = file_get_contents(resource_path("glp/modulos/{$modulo}.html"));

        // Si alguien abre el módulo suelto, lo llevamos al sistema completo.
        $inject = '<script>if(window.top===window){location.replace('.$this->json(route('home')).');}</script>'
            .'<script src="'.e($this->syncScriptUrl()).'"></script>';

        $html = preg_replace('/<head>/i', '<head>'.$inject, $html, 1);
        $html = preg_replace('/<html\\b/i', '<html data-modulo="'.$modulo.'"', $html, 1);
        $html = preg_replace('#</head>#i', '<link rel="stylesheet" href="'.e($this->assetUrl('css/glp-modulos.css')).'"></head>', $html, 1);

        return $this->noStore($html);
    }

    private function syncScriptUrl(): string
    {
        return $this->assetUrl('js/glp-sync.js');
    }

    /** URL de un archivo de public/ con versión, para que el navegador no use uno viejo. */
    private function assetUrl(string $path): string
    {
        $file = public_path($path);
        $version = is_file($file) ? filemtime($file) : '1';

        return asset($path).'?v='.$version;
    }

    private function json(mixed $value): string
    {
        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function noStore(string $html): Response
    {
        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
