<?php

return [
    // Cada cuántos milisegundos la pantalla consulta cambios hechos desde otras computadoras.
    'poll_ms' => (int) env('GLP_POLL_MS', 15000),
];
