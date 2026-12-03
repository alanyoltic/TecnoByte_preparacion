<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PuntoTecnico extends Model
{
    protected $table = 'puntos_tecnicos';

    protected $fillable = [
        'tecnico_id', 'asignacion_equipo_id', 'clasificacion_puntos_id',
        'puntos_base', 'porcentaje_aplicado', 'puntos_final',
        'ajuste_manual', 'ajustado_por_id', 'motivo_ajuste',
        'rol_en_equipo', 'periodo', 'estatus', 'aprobado_en',
    ];

    protected $casts = [
        'puntos_base' => 'decimal:2',
        'porcentaje_aplicado' => 'decimal:2',
        'puntos_final' => 'decimal:2',
        'ajuste_manual' => 'decimal:2',
        'aprobado_en' => 'datetime',
    ];

    // ── Estatus de Puntos ─────────────────────────────────────────────────
    const ESTATUS_EN_REVISION = 'EN_REVISION';
    const ESTATUS_APROBADO = 'APROBADO';
    const ESTATUS_RECHAZADO = 'RECHAZADO';

    // ── Roles ─────────────────────────────────────────────────────────────
    const COMPLETO = 'COMPLETO';

    const PIEZA_PENDIENTE = 'PIEZA_PENDIENTE';    // Tech terminó equipo, falta pieza

    const PIEZA_COMPLETADA = 'PIEZA_COMPLETADA';    // Tech terminó pieza

    const PIEZA_INSTALADA = self::PIEZA_COMPLETADA; // Alias legacy

    const GARANTIA = 'GARANTIA';

    const DESPIECE = 'DESPIECE';

    // ── Porcentajes por rol — todos los caminos otorgan el 100% del equipo ──
    const PORCENTAJES = [
        self::COMPLETO => 100.00,
        self::PIEZA_PENDIENTE => 100.00,
        self::PIEZA_INSTALADA => 100.00,
        self::GARANTIA => 100.00,
        self::DESPIECE => 100.00,
    ];

    // ── Relaciones ────────────────────────────────────────────────────────
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id')->withoutGlobalScopes();
    }

    public function asignacionEquipo(): BelongsTo
    {
        return $this->belongsTo(AsignacionEquipo::class, 'asignacion_equipo_id');
    }

    public function clasificacionPuntos(): BelongsTo
    {
        return $this->belongsTo(ClasificacionPuntos::class, 'clasificacion_puntos_id');
    }

    public function ajustadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ajustado_por_id')->withoutGlobalScopes();
    }

    // ── Scopes ────────────────────────────────────────────────────────────
    public function scopeDelPeriodo($query, string $periodo)
    {
        return $query->where('periodo', $periodo);
    }

    public function scopeDelTecnico($query, int $tecnicoId)
    {
        return $query->where('tecnico_id', $tecnicoId);
    }

    public function scopeAprobados($query)
    {
        return $query->where('estatus', self::ESTATUS_APROBADO);
    }

    public function scopeEnRevision($query)
    {
        return $query->where('estatus', self::ESTATUS_EN_REVISION);
    }

    public function scopeRechazados($query)
    {
        return $query->where('estatus', self::ESTATUS_RECHAZADO);
    }

    // ── Helpers estáticos ─────────────────────────────────────────────────

    /**
     * Calcular y registrar puntos cuando un técnico termina un equipo.
     * Si el equipo ya tenía un punto registrado (ej. por rechazo previo),
     * conserva el periodo original para respetar el mes de origen del trabajo.
     */
    public static function registrar(
        int $tecnicoId,
        int $asignacionEquipoId,
        string $rol,
        float $puntosBase,
        ?int $clasificacionId = null,
        ?string $periodoOrigen = null,
        bool $aprobarInmediato = false,
    ): self {
        $porcentaje = 100.00;
        $puntosCalc = round($puntosBase * ($porcentaje / 100), 2);

        // Separar el ciclo de instalación de piezas (PIEZA_COMPLETADA) del trabajo de preparación
        // inicial para que ambos técnicos/trabajos conserven su puntaje independiente en el periodo.
        $previoQuery = static::where('asignacion_equipo_id', $asignacionEquipoId);
        if ($rol === self::PIEZA_COMPLETADA) {
            $previoQuery->where('rol_en_equipo', self::PIEZA_COMPLETADA);
        } else {
            $previoQuery->where(function ($q) {
                $q->whereNull('rol_en_equipo')
                    ->orWhere('rol_en_equipo', '!=', self::PIEZA_COMPLETADA);
            });
        }
        $previo = $previoQuery->first();
        $periodo = $periodoOrigen ?: ($previo?->periodo ?: now()->format('Y-m'));

        $estatus = $aprobarInmediato ? self::ESTATUS_APROBADO : self::ESTATUS_EN_REVISION;
        $aprobadoEn = $aprobarInmediato ? now() : null;

        if ($previo) {
            $previo->update([
                'tecnico_id' => $tecnicoId,
                'clasificacion_puntos_id' => $clasificacionId ?: $previo->clasificacion_puntos_id,
                'puntos_base' => $puntosBase,
                'porcentaje_aplicado' => $porcentaje,
                'puntos_final' => $puntosCalc,
                'rol_en_equipo' => $rol,
                'periodo' => $periodo,
                'estatus' => $estatus,
                'aprobado_en' => $aprobadoEn,
            ]);

            return $previo;
        }

        return static::create([
            'tecnico_id' => $tecnicoId,
            'asignacion_equipo_id' => $asignacionEquipoId,
            'clasificacion_puntos_id' => $clasificacionId,
            'puntos_base' => $puntosBase,
            'porcentaje_aplicado' => $porcentaje,
            'puntos_final' => $puntosCalc,
            'ajuste_manual' => 0,
            'rol_en_equipo' => $rol,
            'periodo' => $periodo,
            'estatus' => $estatus,
            'aprobado_en' => $aprobadoEn,
        ]);
    }

    /**
     * Total de puntos aprobados de un técnico en un período.
     */
    public static function totalDelPeriodo(int $tecnicoId, string $periodo, string $estatus = self::ESTATUS_APROBADO): float
    {
        return (float) static::where('tecnico_id', $tecnicoId)
            ->where('periodo', $periodo)
            ->where('estatus', $estatus)
            ->sum(\DB::raw('puntos_final + ajuste_manual'));
    }

    /**
     * Total de puntos en revisión (pendientes de Calidad) en un período.
     */
    public static function totalEnRevisionDelPeriodo(int $tecnicoId, string $periodo): float
    {
        return (float) static::where('tecnico_id', $tecnicoId)
            ->where('periodo', $periodo)
            ->where('estatus', self::ESTATUS_EN_REVISION)
            ->sum('puntos_final');
    }

    /**
     * Resumen semanal de un técnico (últimas 4 semanas).
     */
    public static function resumenSemanal(int $tecnicoId): array
    {
        return static::where('tecnico_id', $tecnicoId)
            ->where('created_at', '>=', now()->subWeeks(4))
            ->selectRaw('YEARWEEK(created_at, 1) as semana, SUM(puntos_final + ajuste_manual) as total, COUNT(*) as equipos')
            ->groupBy('semana')
            ->orderBy('semana')
            ->get()
            ->toArray();
    }

    public static function labelsRol(): array
    {
        return [
            self::COMPLETO => 'Equipo completado (100%)',
            self::PIEZA_PENDIENTE => 'Pieza pendiente (100%)',
            self::PIEZA_INSTALADA => 'Pieza instalada (100%)',
            self::GARANTIA => 'Canalizado a garantía (100%)',
            self::DESPIECE => 'Enviado a despiece (100%)',
        ];
    }
}
