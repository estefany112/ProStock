<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaConfig extends Model
{
    protected $table = 'empresa_configs';

    protected $fillable = [
        'nombre',
        'nit',
        'propietario',
        'contador',
        'regimen_isr',
        'direccion',
        'telefono',
        'correo',
        'cuenta_bancaria',
    ];

    public function cuentasBancarias()
    {
        return $this->hasMany(CuentaBancaria::class, 'empresa_config_id');
    }
}
