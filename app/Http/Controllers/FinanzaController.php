<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\BitacoraAuditoria;
use App\Models\ConvenioPrevisional;
use App\Models\Expediente;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanzaController extends Controller
{
    public function index(Request $request): View
    {
        $fechas = $request->validate([
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_desde',
        ]);
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $totales = DB::table('expedientes')
            ->whereNull('deleted_at')
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->selectRaw(
                'COALESCE(SUM(valor_total_servicio), 0) AS total_facturado,
                 COALESCE(SUM(monto_cobertura_convenio), 0) AS total_convenios,
                 COALESCE(SUM(saldo_pendiente), 0) AS total_por_cobrar'
            )
            ->first();

        $totalFacturado = (int) ($totales->total_facturado ?? 0);
        $totalConvenios = (int) ($totales->total_convenios ?? 0);
        $totalPorCobrar = (int) ($totales->total_por_cobrar ?? 0);

        // 1. Consulta filtrada y paginada de Cuentas por Expediente
        $expQuery = Expediente::with(['cliente', 'fallecido', 'convenio'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO');

        if ($request->filled('buscar_cuenta')) {
            $term = '%'.trim((string) $request->buscar_cuenta).'%';
            $expQuery->where(function ($q) use ($term, $like): void {
                $q->where('folio', $like, $term)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre_completo', $like, $term)->orWhere('rut', $like, $term))
                    ->orWhereHas('fallecido', fn ($f) => $f->where('nombre_completo', $like, $term));
            });
        }

        if ($request->estado_cuenta === 'pendiente') {
            $expQuery->where('saldo_pendiente', '>', 0);
        } elseif ($request->estado_cuenta === 'pagado') {
            $expQuery->where('saldo_pendiente', '<=', 0);
        }

        $expedientes = $expQuery
            ->latest()
            ->paginate(10, ['*'], 'page_cuentas')
            ->withQueryString();

        // 2. Consulta filtrada y paginada de Comprobantes Emitidos
        $abonoQuery = AbonoPago::with(['expediente.cliente'])
            ->where('estado_pago', 'VALIDO')
            ->whereHas('expediente');

        if ($request->filled('buscar_comprobante')) {
            $termComp = '%'.trim((string) $request->buscar_comprobante).'%';
            $abonoQuery->where(function ($q) use ($termComp, $like): void {
                $q->where('folio_comprobante', $like, $termComp)
                    ->orWhereHas('expediente', function ($e) use ($termComp, $like): void {
                        $e->where('folio', $like, $termComp)
                            ->orWhereHas('cliente', fn ($c) => $c->where('nombre_completo', $like, $termComp)->orWhere('rut', $like, $termComp));
                    });
            });
        }

        if ($request->filled('metodo_pago')) {
            $abonoQuery->where('metodo_pago', $request->metodo_pago);
        }

        if (! empty($fechas['fecha_desde'])) {
            $abonoQuery->whereDate('fecha_pago', '>=', $fechas['fecha_desde']);
        }

        if (! empty($fechas['fecha_hasta'])) {
            $abonoQuery->whereDate('fecha_pago', '<=', $fechas['fecha_hasta']);
        }

        $abonos = $abonoQuery
            ->latest('fecha_pago')
            ->paginate(10, ['*'], 'page_comprobantes')
            ->withQueryString();

        return view('finanzas.index', compact(
            'expedientes',
            'abonos',
            'totalFacturado',
            'totalConvenios',
            'totalPorCobrar'
        ));
    }

    public function registrarAbono(Request $request, Expediente $expediente): RedirectResponse
    {
        $data = $request->validate([
            'monto_abonado' => 'required|integer|min:1000',
            'metodo_pago' => 'required|in:EFECTIVO,TRANSFERENCIA,TARJETA_DEBITO,TARJETA_CREDITO,WEBPAY,CONVENIO_DIRECTO',
            'observacion' => 'nullable|string|max:255',
        ]);

        if ($data['metodo_pago'] === 'WEBPAY') {
            return back()->with('error', 'Los pagos Webpay deben completarse desde la pasarela segura.');
        }

        if ($data['monto_abonado'] > $expediente->saldo_pendiente) {
            return back()->with('error', 'El monto ingresado supera el saldo pendiente ($'.number_format($expediente->saldo_pendiente, 0, ',', '.').').');
        }

        $abono = DB::transaction(function () use ($data, $expediente): AbonoPago {
            $folioComp = 'COMP-'.date('Y').'-'.str_pad((string) (AbonoPago::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);

            $nuevoAbono = AbonoPago::create([
                'folio_comprobante' => $folioComp,
                'expediente_id' => $expediente->id,
                'monto_abonado' => $data['monto_abonado'],
                'metodo_pago' => $data['metodo_pago'],
                'fecha_pago' => now(),
                'observacion' => $data['observacion'] ?? 'Abono registrado en caja',
                'registrado_por_id' => Auth::id(),
            ]);

            $expediente->decrement('saldo_pendiente', (int) $data['monto_abonado']);

            return $nuevoAbono;
        });

        return back()->with('success', "Abono registrado con folio {$abono->folio_comprobante}. Saldo actualizado.");
    }

    public function anularAbono(AbonoPago $abono): RedirectResponse
    {
        if ($abono->estado_pago !== 'VALIDO') {
            return back()->with('error', 'Este comprobante ya se encuentra anulado.');
        }

        DB::transaction(function () use ($abono): void {
            $abono->update(['estado_pago' => 'ANULADO_INACTIVO']);
            if ($abono->expediente) {
                $abono->expediente->increment('saldo_pendiente', (int) $abono->monto_abonado);
            }

            BitacoraAuditoria::create([
                'modulo' => 'Finanzas / Caja',
                'tabla_afectada' => 'abonos_pagos',
                'registro_id' => $abono->id,
                'accion' => 'ANULACION_COMPROBANTE',
                'valores_anteriores_json' => [
                    'folio' => $abono->folio_comprobante,
                    'monto' => $abono->monto_abonado,
                ],
                'valores_nuevos_json' => ['estado_pago' => 'ANULADO_INACTIVO'],
                'ip_origen' => request()->ip(),
                'usuario_id' => Auth::id(),
            ]);
        });

        return back()->with('success', "Comprobante {$abono->folio_comprobante} anulado y saldo reintegrado al expediente.");
    }

    public function comprobantePdf(Request $request, AbonoPago $abono): Response
    {
        abort_unless($request->hasValidSignature(), 403, 'Firma de enlace inválida o alterada.');

        $abono->load([
            'registradoPor',
            'expediente.cliente',
            'expediente.fallecido',
            'expediente.urna',
            'expediente.vehiculo',
            'expediente.chofer',
            'expediente.convenio',
            'expediente.abonos' => fn ($query) => $query->where('estado_pago', 'VALIDO'),
        ]);

        BitacoraAuditoria::create([
            'modulo' => 'Finanzas / PDF',
            'tabla_afectada' => 'abonos_pagos',
            'registro_id' => $abono->id,
            'accion' => 'EMISION_PDF',
            'valores_nuevos_json' => ['documento' => 'Comprobante Foliado', 'folio' => $abono->folio_comprobante],
            'ip_origen' => request()->ip(),
            'usuario_id' => Auth::id(),
        ]);

        $pdf = Pdf::loadView('pdf.comprobante_pago', compact('abono'));

        return $pdf->stream("{$abono->folio_comprobante}.pdf");
    }

    public function cobranzas(Request $request): View
    {
        $fechas = $request->validate([
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_desde',
        ]);
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $baseQuery = Expediente::where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where('saldo_pendiente', '>', 0);

        $deudoresQuery = clone $baseQuery;

        if ($request->filled('buscar')) {
            $term = '%'.trim((string) $request->buscar).'%';
            $deudoresQuery->where(function ($q) use ($term, $like): void {
                $q->where('folio', $like, $term)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre_completo', $like, $term)->orWhere('rut', $like, $term))
                    ->orWhereHas('fallecido', fn ($f) => $f->where('nombre_completo', $like, $term));
            });
        }

        if (! empty($fechas['fecha_desde']) || ! empty($fechas['fecha_hasta'])) {
            $deudoresQuery->where(function ($query) use ($fechas): void {
                foreach (['fecha_contratacion', 'fecha_vencimiento_pago'] as $columna) {
                    $query->orWhere(function ($fechaQuery) use ($fechas, $columna): void {
                        if (! empty($fechas['fecha_desde'])) {
                            $fechaQuery->whereDate($columna, '>=', $fechas['fecha_desde']);
                        }

                        if (! empty($fechas['fecha_hasta'])) {
                            $fechaQuery->whereDate($columna, '<=', $fechas['fecha_hasta']);
                        }
                    });
                }
            });
        }

        $ahora = now();
        $corte10 = $ahora->copy()->subDays(10);
        $corte20 = $ahora->copy()->subDays(20);
        $corte30 = $ahora->copy()->subDays(30);
        $resumenTramos = (clone $deudoresQuery)
            ->selectRaw(
                'SUM(CASE WHEN created_at <= ? AND created_at > ? THEN 1 ELSE 0 END) AS preventiva_cantidad,
                 SUM(CASE WHEN created_at <= ? AND created_at > ? THEN 1 ELSE 0 END) AS gestion_cantidad,
                 SUM(CASE WHEN created_at <= ? THEN 1 ELSE 0 END) AS critica_cantidad,
                 COALESCE(SUM(CASE WHEN created_at <= ? AND created_at > ? THEN saldo_pendiente ELSE 0 END), 0) AS preventiva_saldo,
                 COALESCE(SUM(CASE WHEN created_at <= ? AND created_at > ? THEN saldo_pendiente ELSE 0 END), 0) AS gestion_saldo,
                 COALESCE(SUM(CASE WHEN created_at <= ? THEN saldo_pendiente ELSE 0 END), 0) AS critica_saldo',
                [
                    $corte10, $corte20,
                    $corte20, $corte30,
                    $corte30,
                    $corte10, $corte20,
                    $corte20, $corte30,
                    $corte30,
                ]
            )
            ->first();

        $tramos = [
            'preventiva' => [
                'cantidad' => (int) ($resumenTramos->preventiva_cantidad ?? 0),
                'saldo' => (int) ($resumenTramos->preventiva_saldo ?? 0),
            ],
            'gestion' => [
                'cantidad' => (int) ($resumenTramos->gestion_cantidad ?? 0),
                'saldo' => (int) ($resumenTramos->gestion_saldo ?? 0),
            ],
            'critica' => [
                'cantidad' => (int) ($resumenTramos->critica_cantidad ?? 0),
                'saldo' => (int) ($resumenTramos->critica_saldo ?? 0),
            ],
        ];

        if ($request->filled('tramo')) {
            if ($request->tramo === 'AL_DIA') {
                $deudoresQuery->where('created_at', '>', $corte10);
            } elseif ($request->tramo === 'PREVENTIVA_10') {
                $deudoresQuery->where('created_at', '<=', $corte10)->where('created_at', '>', $corte20);
            } elseif ($request->tramo === 'GESTION_20') {
                $deudoresQuery->where('created_at', '<=', $corte20)->where('created_at', '>', $corte30);
            } elseif ($request->tramo === 'CRITICA_30') {
                $deudoresQuery->where('created_at', '<=', $corte30);
            }
        }

        $deudores = $deudoresQuery
            ->with(['cliente', 'fallecido', 'convenio'])
            ->orderBy('created_at', 'asc')
            ->paginate(10)
            ->withQueryString();

        $deudores->getCollection()->transform(function (Expediente $exp): Expediente {
            $dias = (int) Carbon::parse($exp->created_at)->diffInDays(now());
            $exp->dias_mora = $dias;
            $exp->tramo_mora = $dias >= 30 ? 'CRITICA_30' : ($dias >= 20 ? 'GESTION_20' : ($dias >= 10 ? 'PREVENTIVA_10' : 'AL_DIA'));

            return $exp;
        });

        return view('finanzas.cobranzas', compact('deudores', 'tramos'));
    }

    public function convenios(Request $request): View
    {
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $convenios = ConvenioPrevisional::withCount('expedientes')
            ->orderBy('nombre')
            ->paginate(10, ['*'], 'page_convenios')
            ->withQueryString();
        $conveniosFiltro = ConvenioPrevisional::orderBy('nombre')->limit(100)->get();

        $expConvQuery = Expediente::with(['cliente', 'fallecido', 'convenio'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->whereNotNull('convenio_id');

        if ($request->filled('buscar')) {
            $term = '%'.trim((string) $request->buscar).'%';
            $expConvQuery->where(function ($q) use ($term, $like): void {
                $q->where('folio', $like, $term)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre_completo', $like, $term)->orWhere('rut', $like, $term))
                    ->orWhereHas('fallecido', fn ($f) => $f->where('nombre_completo', $like, $term)->orWhere('rut', $like, $term));
            });
        }

        if ($request->filled('convenio_id')) {
            $convenioToken = $request->query('convenio_id');
            abort_unless(is_string($convenioToken), 404);

            $convenio = ConvenioPrevisional::resolveOpaqueKey($convenioToken);
            abort_unless($convenio !== null, 404);

            $expConvQuery->where('convenio_id', $convenio->getKey());
        }

        $expedientesConvenio = $expConvQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('finanzas.convenios', compact('convenios', 'conveniosFiltro', 'expedientesConvenio'));
    }

    public function storeConvenio(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100',
            'tipo' => 'required|in:IPS,AFP,FFAA_ORDEN,SINDICATO,PARTICULAR',
            'monto_tope_clp' => 'required|integer|min:0',
            'monto_tope_uf' => 'nullable|numeric|min:0|max:50',
            'requiere_resolucion' => 'nullable|boolean',
        ]);

        ConvenioPrevisional::create([
            'nombre' => $data['nombre'],
            'tipo' => $data['tipo'],
            'monto_tope_clp' => $data['monto_tope_clp'],
            'monto_tope_uf' => $data['monto_tope_uf'] ?? 0,
            'requiere_resolucion' => $request->boolean('requiere_resolucion'),
            'estado_convenio' => 'HABILITADO',
            'creado_por_id' => Auth::id(),
        ]);

        return back()->with('success', 'Convenio previsional registrado correctamente.');
    }

    public function updateConvenio(Request $request, ConvenioPrevisional $convenio): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:100',
            'tipo' => 'required|in:IPS,AFP,FFAA_ORDEN,SINDICATO,PARTICULAR',
            'monto_tope_clp' => 'required|integer|min:0',
            'monto_tope_uf' => 'nullable|numeric|min:0|max:50',
        ]);

        $convenio->update([
            'nombre' => $data['nombre'],
            'tipo' => $data['tipo'],
            'monto_tope_clp' => $data['monto_tope_clp'],
            'monto_tope_uf' => $data['monto_tope_uf'] ?? 0,
        ]);

        return back()->with('success', "Convenio \"{$convenio->nombre}\" actualizado correctamente.");
    }

    public function destroyConvenio(ConvenioPrevisional $convenio): RedirectResponse
    {
        $enUsoActivo = $convenio->expedientes()
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->exists();

        if ($enUsoActivo) {
            return back()->with('error', "No se puede eliminar el convenio \"{$convenio->nombre}\" porque tiene expedientes activos asociados.");
        }

        $nombre = $convenio->nombre;
        $convenio->delete();

        return back()->with('success', "Convenio \"{$nombre}\" eliminado correctamente.");
    }

    public function convenioPdf(Request $request, Expediente $expediente): Response
    {
        abort_unless($request->hasValidSignature(), 403, 'Firma de enlace inválida o alterada.');

        $expediente->load(['cliente', 'fallecido', 'convenio', 'urna']);

        BitacoraAuditoria::create([
            'modulo' => 'Finanzas / Convenios',
            'tabla_afectada' => 'expedientes',
            'registro_id' => $expediente->id,
            'accion' => 'EMISION_PDF',
            'valores_nuevos_json' => ['documento' => 'Liquidación Convenio Previsional', 'folio' => $expediente->folio],
            'ip_origen' => request()->ip(),
            'usuario_id' => Auth::id(),
        ]);

        $pdf = Pdf::loadView('pdf.liquidacion_convenios', compact('expediente'));

        return $pdf->stream("Liquidacion_Convenio_{$expediente->folio}.pdf");
    }
}
