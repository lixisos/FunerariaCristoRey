<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\Expediente;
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

        $expedientes = Expediente::with(['cliente', 'fallecido', 'convenio'])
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
        for ($fechaMes = $fechaDesde->copy()->startOfMonth(); $fechaMes->lte($fechaHasta); $fechaMes->addMonth()) {
            $mes = $fechaMes->format('Y-m');
            $serviciosDelMes = $serviciosPorMes->get($mes, collect());

            $ventasMensuales->push([
                'mes' => ucfirst($fechaMes->copy()->locale('es')->translatedFormat('F Y')),
                'cantidad' => $serviciosDelMes->count(),
                'total_contratado' => $serviciosDelMes->sum('valor_total_servicio'),
                'cobertura_ips_afp' => $serviciosDelMes
                    ->filter(fn (Expediente $expediente): bool => $this->tieneCoberturaIpsAfp($expediente))
                    ->sum('monto_cobertura_convenio'),
                'recaudado' => $abonosPorMes->get($mes, collect())->sum('monto_abonado'),
                'saldo_pendiente' => $serviciosDelMes->sum('saldo_pendiente'),
            ]);
        }

        $totalCoberturaIpsAfp = $expedientes
            ->filter(fn (Expediente $expediente): bool => $this->tieneCoberturaIpsAfp($expediente))
            ->sum('monto_cobertura_convenio');

        return view('reportes.index', [
            'desde' => $fechaDesde->toDateString(),
            'hasta' => $fechaHasta->toDateString(),
            'expedientes' => $expedientes,
            'ventasMensuales' => $ventasMensuales,
            'totalServicios' => $expedientes->count(),
            'totalContratado' => $expedientes->sum('valor_total_servicio'),
            'totalCoberturaIpsAfp' => $totalCoberturaIpsAfp,
            'totalRecaudado' => $abonos->sum('monto_abonado'),
            'saldoPendiente' => $expedientes->sum('saldo_pendiente'),
        ]);
    }

    private function tieneCoberturaIpsAfp(Expediente $expediente): bool
    {
        $tipoConvenio = strtoupper($expediente->convenio?->tipo ?? '');

        return in_array($tipoConvenio, ['IPS', 'AFP'], true);
    }
}
