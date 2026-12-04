<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cada fila guarda una "colección" del sistema (clientes, zonas, liquidaciones,
 * créditos, balones, bonificaciones...). La clave es la misma que usa la
 * interfaz (glp_clients_v3, glp_liquidations_v2, ...) y el valor es el JSON
 * que la interfaz genera. value = null significa que la colección se eliminó.
 */
class StorageItem extends Model
{
    protected $table = 'glp_storage';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'revision', 'updated_by'];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'updated_by' => 'integer',
        ];
    }
}
