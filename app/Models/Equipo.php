<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipo extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // =========================================================
    // CONSTANTES DE ESTATUS
    // =========================================================

    /**
     * estatus_ciclo — dónde está el equipo en su vida dentro de TecnoByte.
     * Lo ven todos los módulos del ERP.
     */
    const CICLO_CEDIS = 'CEDIS';

    const CICLO_PREPARACION = 'PREPARACION';

    const CICLO_CALIDAD = 'CALIDAD';

    const CICLO_VENTAS = 'VENTAS';

    const CICLO_APARTADO = 'APARTADO';

    const CICLO_VENDIDO = 'VENDIDO';

    const CICLO_SCRAP = 'SCRAP';

    /**
     * estatus_area — detalle interno dentro del área que lo tiene.
     * Preparación lo usa para saber en qué etapa está el trabajo.
     */
    const AREA_EN_ESPERA = 'EN_ESPERA';

    const AREA_SIN_ASIGNAR = 'SIN_ASIGNAR';

    const AREA_ASIGNADO = 'ASIGNADO';

    const AREA_EN_PROCESO = 'EN_PROCESO';

    const AREA_EN_CALIDAD = 'EN_CALIDAD';

    const AREA_FINALIZADO = 'FINALIZADO';

    const AREA_TRANSFERIDO = 'TRANSFERIDO';

    const AREA_PENDIENTE_PIEZA = 'PENDIENTE_PIEZA';

    const AREA_PENDIENTE_GARANTIA = 'PENDIENTE_GARANTIA';

    const AREA_PENDIENTE_DESARME = 'PENDIENTE_DESARME';

    const AREA_GARANTIA_INT = 'GARANTIA_INT';

    const AREA_GARANTIA_EXT = 'GARANTIA_EXT';

    // Ventas
    const AREA_DISPONIBLE_VENTA    = 'DISPONIBLE_VENTA';

    const AREA_EN_PISO_VENTA       = 'EN_PISO_VENTA';

    const AREA_APARTADO_CLIENTE    = 'APARTADO_CLIENTE';

    const AREA_EN_GARANTIA_CLIENTE = 'EN_GARANTIA_CLIENTE';

    /**
     * Estado del equipo ORIGINAL que fue reemplazado físicamente por el
     * proveedor en una garantía externa. El proveedor se queda con él.
     * Es diferente a SCRAP (baja propia) y a GARANTIA_EXT (en trámite).
     */
    const AREA_GARANTIA_CAMBIO = 'GARANTIA_CAMBIO';

    // =========================================================
    // REGLAS DE TRANSICIÓN
    // Por ahora son informativas/suaves — no bloquean el guardado.
    // En una siguiente iteración se pueden hacer duras (throw).
    // =========================================================

    /**
     * Transiciones válidas para estatus_ciclo.
     * Clave = estado actual, Valor = estados a los que puede ir.
     */
    private array $transicionesCiclo = [
        self::CICLO_CEDIS => [self::CICLO_PREPARACION],
        self::CICLO_PREPARACION => [self::CICLO_CALIDAD, self::CICLO_VENTAS, self::CICLO_SCRAP],
        self::CICLO_CALIDAD => [self::CICLO_VENTAS, self::CICLO_PREPARACION],
        self::CICLO_VENTAS => [self::CICLO_APARTADO, self::CICLO_VENDIDO],
        self::CICLO_APARTADO => [self::CICLO_VENTAS, self::CICLO_VENDIDO],
        self::CICLO_VENDIDO => [], // Estado final
        self::CICLO_SCRAP => [], // Estado final
    ];

    /**
     * Transiciones válidas para estatus_area dentro de preparación.
     */
    private array $transicionesArea = [
        self::AREA_EN_ESPERA => [self::AREA_ASIGNADO, self::AREA_EN_PROCESO],
        self::AREA_SIN_ASIGNAR => [self::AREA_ASIGNADO, self::AREA_EN_PROCESO],
        self::AREA_ASIGNADO => [self::AREA_EN_PROCESO],
        self::AREA_EN_PROCESO => [
            self::AREA_EN_CALIDAD,
            self::AREA_PENDIENTE_PIEZA,
            self::AREA_PENDIENTE_GARANTIA,
            self::AREA_PENDIENTE_DESARME,
            self::AREA_GARANTIA_INT,
            self::AREA_GARANTIA_EXT,
        ],
        self::AREA_EN_CALIDAD => [self::AREA_FINALIZADO, self::AREA_EN_PROCESO],
        self::AREA_FINALIZADO => [self::AREA_TRANSFERIDO],
        self::AREA_TRANSFERIDO => [], // Final para preparacion
        self::AREA_PENDIENTE_PIEZA => [self::AREA_EN_PROCESO, self::AREA_EN_CALIDAD],
        self::AREA_PENDIENTE_GARANTIA => [self::AREA_EN_PROCESO],
        self::AREA_PENDIENTE_DESARME => [self::AREA_EN_PROCESO],
        self::AREA_GARANTIA_INT => [self::AREA_EN_PROCESO],
        self::AREA_GARANTIA_EXT => [self::AREA_EN_PROCESO, self::AREA_GARANTIA_CAMBIO],
        self::AREA_GARANTIA_CAMBIO => [], // Estado final — el proveedor se quedó con el equipo
    ];

    /**
     * Verifica si el equipo puede transicionar su estatus_ciclo
     * al valor indicado según las reglas definidas.
     */
    public function puedeTransicionarCicloA(string $nuevoEstatus): bool
    {
        $permitidos = $this->transicionesCiclo[$this->estatus_ciclo] ?? [];

        return in_array($nuevoEstatus, $permitidos, true);
    }

    /**
     * Verifica si el equipo puede transicionar su estatus_area
     * al valor indicado según las reglas definidas.
     */
    public function puedeTransicionarAreaA(string $nuevoEstatus): bool
    {
        $permitidos = $this->transicionesArea[$this->estatus_area] ?? [];

        return in_array($nuevoEstatus, $permitidos, true);
    }

    /**
     * Retorna los estatus_ciclo a los que puede ir desde el actual.
     * Útil para poblar selects en la UI.
     */
    public function transicionesCicloDisponibles(): array
    {
        return $this->transicionesCiclo[$this->estatus_ciclo] ?? [];
    }

    /**
     * Retorna los estatus_area a los que puede ir desde el actual.
     */
    public function transicionesAreaDisponibles(): array
    {
        return $this->transicionesArea[$this->estatus_area] ?? [];
    }

    /**
     * Dado un estatus_area, retorna el estatus_ciclo que le corresponde.
     * Centraliza el mapeo para que cualquier parte del sistema lo use.
     */
    public static function cicloParaArea(string $estatusArea): string
    {
        return match ($estatusArea) {
            self::AREA_EN_CALIDAD,
            self::AREA_FINALIZADO,
            self::AREA_TRANSFERIDO => self::CICLO_CALIDAD,
            self::AREA_DISPONIBLE_VENTA,
            self::AREA_EN_PISO_VENTA,
            self::AREA_APARTADO_CLIENTE => self::CICLO_VENTAS,
            self::AREA_EN_GARANTIA_CLIENTE => self::CICLO_PREPARACION,
            default => self::CICLO_PREPARACION,
        };
    }

    public function asignacionEquipos(): HasMany
    {
        return $this->hasMany(\App\Models\AsignacionEquipo::class, 'equipo_id');
    }

    public function validacionesCalidad(): HasMany
    {
        return $this->hasMany(\App\Models\ValidacionCalidad::class, 'equipo_id');
    }

    public function getTecnicoAsignadoAttribute(): ?\App\Models\User
    {
        $ae = $this->asignacionEquipos()->with('asignacion.tecnico')->latest('id')->first();
        return $ae?->asignacion?->tecnico;
    }

    public function getEstatusAreaLabelAttribute(): string
    {
        return static::labelsArea()[$this->estatus_area] ?? ($this->estatus_area ?: 'Sin Asignar');
    }

    public function getEstatusCicloLabelAttribute(): string
    {
        return static::labelsCiclo()[$this->estatus_ciclo] ?? ($this->estatus_ciclo ?: 'Preparación');
    }

    public function getLoteIdAttribute(): ?int
    {
        return $this->loteModelo?->lote_id;
    }

    public function getLoteNombreAttribute(): ?string
    {
        return $this->loteModelo?->lote?->nombre_lote ?? ($this->lote_id ? "Lote #{$this->lote_id}" : null);
    }

    /**
     * Determina si el equipo requiere cargador o eliminador externo.
     * Verdadero para Laptops, 2 en 1 y Desktops compactos tipo Tiny / Micro / Mini / USFF.
     * Falso para Torres, gabinetes SFF y All in One con fuente de poder interna.
     */
    public function getRequiereCargadorExternoAttribute(): bool
    {
        $tipo = strtoupper(trim($this->tipo_equipo ?? ''));
        $modelo = strtoupper(trim($this->modelo ?? ''));

        // 1. Laptops y portátiles siempre requieren cargador externo
        if (in_array($tipo, ['LAPTOP', '2 EN 1', 'GAMER'], true)) {
            return true;
        }

        // 2. Mini PCs / Desktops compactos que usan eliminador externo
        $keywordsMini = ['MICRO', 'TINY', 'MINI', 'USFF', 'DM', 'NUC'];
        foreach ($keywordsMini as $kw) {
            if (str_contains($modelo, $kw) || str_contains($tipo, $kw)) {
                return true;
            }
        }

        // 3. Si no tiene tipo asignado, deducir por modelo
        if (empty($tipo)) {
            if (str_contains($modelo, 'TOWER') || str_contains($modelo, 'SFF') || str_contains($modelo, 'DESK') || str_contains($modelo, 'ALL IN ONE') || str_contains($modelo, 'AIO')) {
                return false;
            }
            return true; // Predeterminado para laptops
        }

        // 4. Torres, SFF tradicionales y All In One con fuente interna
        return false;
    }

    // =========================================================
    // HELPERS DE ÁREA
    // =========================================================

    /**
     * ¿El equipo pertenece actualmente al área de preparación?
     * Solo preparación puede editar estatus_area cuando esto es true.
     */
    public function esDePreparacion(): bool
    {
        return in_array($this->estatus_ciclo, [
            self::CICLO_CEDIS,
            self::CICLO_PREPARACION,
            self::CICLO_CALIDAD,
        ], true);
    }

    /**
     * ¿El equipo ya salió de preparación y no debe ser tocado por ese área?
     */
    public function salioDePrepacion(): bool
    {
        return in_array($this->estatus_ciclo, [
            self::CICLO_VENTAS,
            self::CICLO_APARTADO,
            self::CICLO_VENDIDO,
            self::CICLO_SCRAP,
        ], true);
    }

    /**
     * ¿El equipo pertenece actualmente al área de Ventas?
     */
    public function esDeVentas(): bool
    {
        return in_array($this->estatus_ciclo, [
            self::CICLO_VENTAS,
            self::CICLO_APARTADO,
        ], true);
    }

    /**
     * Indica si el equipo ya cuenta con un número de serie físico capturado.
     */
    public function tieneNumeroSerie(): bool
    {
        return ! empty(trim((string) $this->numero_serie));
    }

    /**
     * ¿El equipo está disponible para ser despachado a Ventas?
     * Debe tener número de serie, estar FINALIZADO y en ciclo CALIDAD.
     */
    public function puedeDespacharseAVentas(): bool
    {
        return $this->tieneNumeroSerie()
            && $this->estatus_area === self::AREA_FINALIZADO
            && $this->estatus_ciclo === self::CICLO_CALIDAD;
    }

    /**
     * Valida si el equipo es apto para incluirse en una Transferencia entre almacenes.
     * Retorna false y llena $motivo si el equipo no tiene serie, está ocupado, en proceso, vendido o bloqueado.
     */
    public function puedeTransferirse(?string &$motivo = null, ?int $excluirTransferenciaId = null): bool
    {
        // 0. Equipos de lote ciego sin número de serie capturado no pueden moverse de almacén
        if (! $this->tieneNumeroSerie()) {
            $motivo = 'El equipo aún no tiene número de serie capturado (lote ciego).';

            return false;
        }

        // 1. Estados finales
        if ($this->estatus_ciclo === self::CICLO_VENDIDO) {
            $motivo = "El equipo ya fue VENDIDO.";
            return false;
        }

        // 2. Equipos en proceso activo o en prueba de calidad
        if (in_array($this->estatus_area, [
            self::AREA_ASIGNADO,
            self::AREA_EN_PROCESO,
            self::AREA_EN_CALIDAD,
            self::AREA_PENDIENTE_PIEZA,
            self::AREA_PENDIENTE_GARANTIA,
            self::AREA_PENDIENTE_DESARME,
        ], true)) {
            $motivo = "El equipo está en proceso operativo o bloqueado ({$this->estatus_area}).";
            return false;
        }

        // 3. Verificar si está en una asignación técnica activa
        $tieneAsignacionActiva = \App\Models\AsignacionEquipo::where('equipo_id', $this->id)
            ->whereIn('camino', [
                \App\Models\AsignacionEquipo::PENDIENTE,
                \App\Models\AsignacionEquipo::PRE_ASIGNADO,
                \App\Models\AsignacionEquipo::EN_PROCESO,
                \App\Models\AsignacionEquipo::EN_CALIDAD,
            ])
            ->whereNull('fin_en')
            ->exists();

        if ($tieneAsignacionActiva) {
            $motivo = "El equipo tiene una asignación técnica en curso.";
            return false;
        }

        // 4. Verificar si ya está en otra transferencia en curso (excluyendo la actual si se indica)
        $enTransferencia = \App\Models\TransferenciaDetalle::where('movible_type', self::class)
            ->where('movible_id', $this->id)
            ->when($excluirTransferenciaId, fn ($q) => $q->where('transferencia_id', '!=', $excluirTransferenciaId))
            ->whereHas('transferencia', fn ($q) => $q->whereIn('estatus', ['BORRADOR', 'ENVIADA']))
            ->exists();

        if ($enTransferencia) {
            $motivo = "El equipo ya está incluido en otra transferencia activa.";
            return false;
        }

        // 5. Verificar si está en un despacho activo
        $enDespacho = \App\Models\DespachoVentasEquipo::where('equipo_id', $this->id)
            ->whereHas('despacho', fn ($q) => $q->whereIn('estatus', [
                \App\Models\DespachoVentas::BORRADOR,
                \App\Models\DespachoVentas::ENVIADO,
            ]))
            ->exists();

        if ($enDespacho) {
            $motivo = "El equipo ya está en un despacho a ventas activo.";
            return false;
        }

        return true;
    }

    /**
     * ¿El equipo está en un estado final (no puede avanzar más)?
     */
    public function esEstadoFinal(): bool
    {
        return in_array($this->estatus_ciclo, [
            self::CICLO_VENDIDO,
            self::CICLO_SCRAP,
        ], true);
    }

    /**
     * ¿El equipo está bloqueado esperando algo?
     */
    public function estaBloqueado(): bool
    {
        return in_array($this->estatus_area, [
            self::AREA_PENDIENTE_PIEZA,
            self::AREA_PENDIENTE_GARANTIA,
            self::AREA_PENDIENTE_DESARME,
            self::AREA_GARANTIA_INT,
            self::AREA_GARANTIA_EXT,
            self::AREA_GARANTIA_CAMBIO,
        ], true);
    }

    // =========================================================
    // LABELS para UI (blade/livewire)
    // =========================================================

    public static function labelsCiclo(): array
    {
        return [
            self::CICLO_CEDIS => 'CEDIS',
            self::CICLO_PREPARACION => 'En Preparación',
            self::CICLO_CALIDAD => 'En Calidad',
            self::CICLO_VENTAS => 'En Ventas',
            self::CICLO_APARTADO => 'Apartado',
            self::CICLO_VENDIDO => 'Vendido',
            self::CICLO_SCRAP => 'Scrap / Baja',
        ];
    }

    public static function labelsArea(): array
    {
        return [
            self::AREA_EN_ESPERA             => 'En espera',
            self::AREA_SIN_ASIGNAR           => 'Sin asignar',
            self::AREA_ASIGNADO              => 'Asignado',
            self::AREA_EN_PROCESO            => 'En proceso',
            self::AREA_EN_CALIDAD            => 'En calidad',
            self::AREA_FINALIZADO            => 'Finalizado',
            self::AREA_TRANSFERIDO           => 'Transferido',
            self::AREA_PENDIENTE_PIEZA       => 'Pendiente pieza',
            self::AREA_PENDIENTE_GARANTIA    => 'Pendiente garantía',
            self::AREA_PENDIENTE_DESARME     => 'Pendiente desarme',
            self::AREA_GARANTIA_INT          => 'Garantía interna',
            self::AREA_GARANTIA_EXT          => 'Garantía externa',
            // Ventas
            self::AREA_DISPONIBLE_VENTA      => 'Disponible en Ventas',
            self::AREA_EN_PISO_VENTA         => 'En piso de venta',
            self::AREA_APARTADO_CLIENTE      => 'Apartado por cliente',
            self::AREA_EN_GARANTIA_CLIENTE   => 'Garantía de cliente',
            self::AREA_GARANTIA_CAMBIO       => 'Garantía — equipo cambiado',
        ];
    }

    // =========================================================
    // RELACIONES
    // =========================================================

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacen::class, 'almacen_id');
    }

    public function despachosVentas()
    {
        return $this->hasMany(DespachoVentasEquipo::class, 'equipo_id');
    }

    /**
     * Despacho activo (BORRADOR o ENVIADO) en el que está incluido este equipo.
     * Un equipo no debe estar en más de un despacho activo simultáneamente.
     */
    public function despachoVentasActivo()
    {
        return $this->hasOne(DespachoVentasEquipo::class, 'equipo_id')
            ->whereHas('despacho', fn ($q) => $q->whereIn('estatus', [
                DespachoVentas::BORRADOR,
                DespachoVentas::ENVIADO,
                DespachoVentas::APROBADO,
            ]));
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por_user_id')->withoutGlobalScopes();
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function loteModelo()
    {
        return $this->belongsTo(LoteModeloRecibido::class, 'lote_modelo_id');
    }

    public function lote()
    {
        return $this->hasOneThrough(
            Lote::class,
            LoteModeloRecibido::class,
            'id',
            'id',
            'lote_modelo_id',
            'lote_id'
        );
    }

    public function catalogoEquipo()
    {
        return $this->belongsTo(CatalogoEquipo::class, 'catalogo_equipo_id');
    }

    /**
     * Tipo A-F para el sistema de puntos de preparación.
     * Diferente a tipo_equipo (que es texto libre "Laptop", "Desktop", etc.)
     */
    public function tipoEquipoPuntos()
    {
        return $this->belongsTo(\App\Models\TipoEquipo::class, 'tipo_equipo_id');
    }

    public function baterias()
    {
        return $this->hasMany(\App\Models\EquipoBateria::class, 'equipo_id');
    }

    public function monitor()
    {
        return $this->hasOne(\App\Models\EquipoMonitor::class);
    }

    public function movimientos()
    {
        return $this->hasMany(\App\Models\EquipoMovimiento::class)
            ->orderByDesc('created_at');
    }

    public function estancias()
    {
        return $this->hasMany(\App\Models\EquipoEstancia::class)
            ->orderByDesc('inicio_at');
    }

    public function estanciaActual()
    {
        return $this->hasOne(\App\Models\EquipoEstancia::class)
            ->whereNull('fin_at');
    }

    public function gpus()
    {
        return $this->hasMany(\App\Models\EquipoGpu::class, 'equipo_id');
    }

    public function gpuIntegrada()
    {
        return $this->hasOne(\App\Models\EquipoGpu::class, 'equipo_id')
            ->where('tipo', 'integrada')
            ->where('activo', true);
    }

    public function gpuDedicada()
    {
        return $this->hasOne(\App\Models\EquipoGpu::class, 'equipo_id')
            ->where('tipo', 'dedicada')
            ->where('activo', true);
    }

    public function clasificacionPuntos()
    {
        return $this->belongsTo(\App\Models\ClasificacionPuntos::class, 'clasificacion_puntos_id');
    }

    // =========================================================
    // CASTS
    // =========================================================

    protected $casts = [
        'puertos_usb' => 'array',
        'puertos_video' => 'array',
        'lectores' => 'array',
        'ram_es_soldada' => 'boolean',
        'ram_sin_slots' => 'boolean',
    ];

    public function cargador()
    {
        return $this->hasOne(\App\Models\Cargador::class, 'equipo_id');
    }

    public function solicitudesPiezas(): HasMany
    {
        return $this->hasMany(\App\Models\SolicitudPieza::class, 'equipo_id');
    }
}
