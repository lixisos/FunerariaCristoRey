<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\Expediente;
use App\Support\Etiquetas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $fechaDesde = isset($validated['desde'])
            ? Carbon::createFromFormat('Y-m-d', $validated['desde'])->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $fechaHasta = isset($validated['hasta'])
            ? Carbon::createFromFormat('Y-m-d', $validated['hasta'])->endOfDay()
            : now()->endOfDay();

        if ($fechaHasta->lt($fechaDesde)) {
            throw ValidationException::withMessages([
                'hasta' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            ]);
        }

        $expedientes = Expediente::with([
            'cliente',
            'fallecido',
            'convenio',
            'urna',
            'abonos' => fn ($query) => $query->where('estado_pago', 'VALIDO'),
        ])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->whereBetween('created_at', [$fechaDesde, $fechaHasta])
            ->latest('created_at')
            ->get();

        $abonos = AbonoPago::where('estado_pago', 'VALIDO')
            ->whereHas('expediente')
            ->whereBetween('fecha_pago', [$fechaDesde, $fechaHasta])
            ->get();

        $serviciosPorMes = $expedientes->groupBy(
            fn (Expediente $expediente): string => $expediente->created_at->format('Y-m')
        );
        $abonosPorMes = $abonos->groupBy(
            fn (AbonoPago $abono): string => $abono->fecha_pago->format('Y-m')
        );

        $ventasMensuales = collect();
        $chartMeses = [];
        $chartServicios = [];
        $chartVentas = [];
        for ($fechaMes = $fechaDesde->copy()->startOfMonth(); $fechaMes->lte($fechaHasta); $fechaMes->addMonth()) {
            $mes = $fechaMes->format('Y-m');
            $serviciosDelMes = $serviciosPorMes->get($mes, collect());
            $totalContratadoMes = (int) $serviciosDelMes->sum('valor_total_servicio');
            $coberturaMes = (int) $serviciosDelMes->sum('monto_cobertura_convenio');
            $totalRecaudadoMes = (int) $abonosPorMes->get($mes, collect())->sum('monto_abonado');
            $copagoMes = max(0, $totalContratadoMes - $coberturaMes);
            $saldoMes = (int) $serviciosDelMes->sum('saldo_pendiente');

            $ventasMensuales->push([
                'mes' => ucfirst($fechaMes->copy()->locale('es')->translatedFormat('F Y')),
                'cantidad' => $serviciosDelMes->count(),
                'total_contratado' => $totalContratadoMes,
                'cobertura_ips_afp' => (int) $serviciosDelMes
                    ->filter(fn (Expediente $expediente): bool => $this->tieneCoberturaIpsAfp($expediente))
                    ->sum('monto_cobertura_convenio'),
                'copago_familiar' => $copagoMes,
                'recaudado' => $totalRecaudadoMes,
                'saldo_pendiente' => $saldoMes,
                'recuperacion' => $copagoMes > 0
                    ? round((max(0, $copagoMes - $saldoMes) / $copagoMes) * 100, 1)
                    : 0,
            ]);

            $chartMeses[] = ucfirst($fechaMes->copy()->locale('es')->translatedFormat('M Y'));
            $chartServicios[] = $serviciosDelMes->count();
            $chartVentas[] = $totalContratadoMes;
        }

        $totalServicios = $expedientes->count();
        $totalContratado = (int) $expedientes->sum('valor_total_servicio');
        $totalCobertura = (int) $expedientes->sum('monto_cobertura_convenio');
        $totalRecaudado = (int) $abonos->sum('monto_abonado');
        $saldoPendiente = (int) $expedientes->sum('saldo_pendiente');
        $copagoFamiliar = max(0, $totalContratado - $totalCobertura);

        $conveniosResumen = $expedientes
            ->groupBy(fn (Expediente $expediente): string => $expediente->convenio?->tipo ?? 'PARTICULAR')
            ->map(fn ($grupo, string $tipo): array => [
                'tipo' => $tipo,
                'etiqueta' => Etiquetas::texto($tipo),
                'cantidad' => $grupo->count(),
                'cobertura' => (int) $grupo->sum('monto_cobertura_convenio'),
            ])
            ->sortByDesc('cantidad')
            ->values();

        $urnaResumen = $expedientes
            ->groupBy('urna_id')
            ->map(function ($grupo): array {
                $urna = $grupo->first()->urna;
                $unidades = $grupo->count();
                $precioVenta = (int) ($urna?->precio_venta ?? 0);
                $costoUnitario = (int) ($urna?->precio_compra ?? 0);
                $ingresoTotal = $precioVenta * $unidades;
                $margenBruto = ($precioVenta - $costoUnitario) * $unidades;

                return [
                    'sku' => $urna?->codigo_sku ?? 'N/D',
                    'modelo' => $urna?->modelo ?? 'Urna no disponible',
                    'proveedor_categoria' => $urna
                        ? Etiquetas::texto($urna->proveedor_origen).' / '.Etiquetas::texto($urna->categoria_tamano)
                        : '-',
                    'unidades' => $unidades,
                    'precio_promedio' => $precioVenta,
                    'costo_unitario' => $costoUnitario,
                    'ingreso_total' => $ingresoTotal,
                    'margen_bruto' => $margenBruto,
                    'margen_porcentaje' => $ingresoTotal > 0 ? round(($margenBruto / $ingresoTotal) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('unidades')
            ->values();

        $estadosResumen = $expedientes
            ->groupBy('estado_expediente')
            ->map(fn ($grupo, string $estado): array => [
                'estado' => Etiquetas::texto($estado),
                'cantidad' => $grupo->count(),
            ]);

        $detalleExpedientes = $expedientes->map(function (Expediente $expediente): array {
            $fechaCompromiso = $expediente->fecha_vencimiento_pago
                ? Carbon::parse($expediente->fecha_vencimiento_pago)
                : $expediente->created_at;
            $diasDiferencia = (int) $fechaCompromiso->diffInDays(now(), false);
            $mora = $expediente->saldo_pendiente <= 0
                ? 'Saldado'
                : ($diasDiferencia < 0
                    ? 'Vence en '.abs($diasDiferencia).' días'
                    : ($diasDiferencia === 0 ? 'Vence hoy' : $diasDiferencia.' días en mora'));

            return [
                'expediente' => $expediente,
                'total_abonado' => (int) $expediente->abonos->sum('monto_abonado'),
                'mora' => $mora,
            ];
        });

        return view('reportes.index', [
            'desde' => $fechaDesde->toDateString(),
            'hasta' => $fechaHasta->toDateString(),
            'expedientes' => $expedientes,
            'ventasMensuales' => $ventasMensuales,
            'conveniosResumen' => $conveniosResumen,
            'urnaResumen' => $urnaResumen,
            'estadosResumen' => $estadosResumen,
            'detalleExpedientes' => $detalleExpedientes,
            'chartMeses' => $chartMeses,
            'chartServicios' => $chartServicios,
            'chartVentas' => $chartVentas,
            'totalServicios' => $totalServicios,
            'totalContratado' => $totalContratado,
            'totalCobertura' => $totalCobertura,
            'copagoFamiliar' => $copagoFamiliar,
            'totalRecaudado' => $totalRecaudado,
            'saldoPendiente' => $saldoPendiente,
            'ticketPromedio' => $totalServicios > 0 ? (int) round($totalContratado / $totalServicios) : 0,
            'tasaRecuperacion' => $copagoFamiliar > 0
                ? round((max(0, $copagoFamiliar - $saldoPendiente) / $copagoFamiliar) * 100, 1)
                : 0,
        ]);
    }

    private function tieneCoberturaIpsAfp(Expediente $expediente): bool
    {
        return in_array(strtoupper($expediente->convenio?->tipo ?? ''), ['IPS', 'AFP'], true);
    }
}
