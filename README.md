# DURASOL Gestión GLP (Laravel)

Sistema de liquidaciones, créditos, cobranzas, control de balones, bonificaciones y clientes para la distribución de GLP.

La interfaz es exactamente la del HTML original. Laravel le agrega:

- **Base de datos.** Todo lo que se registra (clientes, zonas, liquidaciones, créditos, balones, bonificaciones, prevención) se guarda en PostgreSQL o MySQL, no solo en el navegador.
- **Varias computadoras a la vez.** Cada pantalla trae los cambios de las demás cada 15 segundos, sin recargar.
- **Usuarios con contraseña.** Hay una pantalla de ingreso y cada cambio queda registrado con el usuario que lo hizo.
- **Sin pérdida de datos si se cae internet o vence la sesión.** Los cambios pendientes quedan guardados en el navegador y se envían al volver.
- **Respaldos desde el servidor.** Se hacen con comandos `artisan`, en el mismo formato JSON que el módulo *Respaldo*.

## Estructura

| Ruta | Qué es |
|---|---|
| `resources/glp/app.html` | Pantalla principal (menú y cabecera originales) |
| `resources/glp/modulos/*.html` | Los 9 módulos originales, sin cambios |
| `public/js/glp-sync.js` | Conexión entre la interfaz y la base de datos |
| `app/Http/Controllers/` | Ingreso, pantallas y API (`/api/datos`) |
| `app/Support/GlpStore.php` | Guardado y sincronización en la base de datos |
| `database/migrations/` | Tablas: `users`, `sessions`, `glp_storage`, `glp_sync_counter` |
| `Dockerfile`, `docker/`, `render.yaml` | Despliegue en Render |

## Instalar en tu computadora (opcional)

Necesitas PHP 8.2 o superior y Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # en Windows: crea el archivo vacío a mano
php artisan migrate --seed
php artisan serve
```

Abre http://localhost:8000 e ingresa con el usuario de `.env` (`ADMIN_EMAIL` / `ADMIN_PASSWORD`).

## Comandos útiles

```bash
php artisan glp:usuario "María López" maria@durasol.pe claveSegura   # crear o cambiar la clave de un usuario
php artisan glp:respaldo                                            # exporta todo a storage/app/respaldos
php artisan glp:restaurar respaldo_GLP_20261203_1015.json           # importa un respaldo del módulo Respaldo
```

## Pasar los datos del HTML antiguo

1. En el HTML antiguo, abre **Respaldo** y descarga el respaldo (`respaldo_GLP_....json`).
2. En el sistema nuevo, abre **Respaldo**, elige ese archivo y restaura. Los datos se guardan en la base de datos.

## Despliegue en Render

Render lee el archivo `render.yaml` y crea solo la base de datos PostgreSQL y el servicio web (Docker). Los pasos están en `GUIA_GITHUB_Y_RENDER.md`.
