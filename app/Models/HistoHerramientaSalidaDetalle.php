<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoHerramientaSalidaDetalle extends Model
{
    use HasFactory;
    protected $table = 'histo_herramienta_salida_deta';
    public $timestamps = false;

    // Se guarda con 2 decimales; así 21.00 se muestra como 21 y 21.50 como 21.5
    protected $casts = ['cantidad' => 'float'];
}
