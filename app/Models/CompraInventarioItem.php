<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CompraInventarioItem extends Model
{
    protected $table = 'compras_inventario_items';

    protected $fillable = [
        'compra_inventario_id', 'catalogo_pieza_id', 'producto_id', 'consumible_id', 'catalogo_equipo_id',
        'cantidad', 'precio_unitario', 'almacen_id', 'notas',
    ];

    protected $casts = [
        'precio_unitario' => 'decimal:2',
    ];

    public function compra(): BelongsTo
    {
        return $this->belongsTo(CompraInventario::class, 'compra_inventario_id');
    }

    
    public function catalogoEquipo(): BelongsTo
    {
        return $this->belongsTo(CatalogoEquipo::class, 'catalogo_equipo_id');
    }

    public function catalogoPieza(): BelongsTo
    {
        return $this->belongsTo(CatalogoPieza::class, 'catalogo_pieza_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function consumible(): BelongsTo
    {
        return $this->belongsTo(Consumible::class, 'consumible_id');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'almacen_id');
    }

    public function inventarioPieza(): HasOne
    {
        return $this->hasOne(InventarioPieza::class, 'compra_item_id');
    }

    public function inventarioPiezas(): HasMany
    {
        return $this->hasMany(InventarioPieza::class, 'compra_item_id');
    }

    public function solicitudesPiezas(): HasMany
    {
        return $this->hasMany(SolicitudPieza::class, 'compra_inventario_item_id');
    }

    public function subtotal(): float
    {
        if (! $this->precio_unitario) {
            return 0;
        }

        return (float) ($this->precio_unitario * $this->cantidad);
    }

    /**
     * Determina si el item corresponde a un lote/partida de cargadores.
     */
    public function esCargador(): bool
    {
        if ($this->catalogo_equipo_id || $this->catalogo_pieza_id || $this->producto_id || $this->consumible_id) {
            return false;
        }

        if (empty($this->notas)) {
            return false;
        }

        $decoded = json_decode($this->notas, true);
        if (is_array($decoded) && ($decoded['tipo'] ?? '') === 'cargador') {
            return true;
        }

        return str_contains(strtolower($this->notas), 'cargador');
    }

    /**
     * Retorna especificaciones del cargador si vienen en JSON o notas.
     */
    public function datosCargador(): array
    {
        $decoded = json_decode($this->notas, true);
        if (is_array($decoded) && ($decoded['tipo'] ?? '') === 'cargador') {
            return [
                'tipo'     => 'cargador',
                'marca'    => $decoded['marca'] ?? 'GENÉRICO',
                'voltaje'  => $decoded['voltaje'] ?? '',
                'amperaje' => $decoded['amperaje'] ?? '',
                'punta'    => $decoded['punta'] ?? '',
            ];
        }

        return [
            'tipo'     => 'cargador',
            'marca'    => 'GENÉRICO',
            'voltaje'  => '',
            'amperaje' => '',
            'punta'    => '',
        ];
    }
}
