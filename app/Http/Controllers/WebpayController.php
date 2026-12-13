<?php

namespace App\Http\Controllers;

use App\Models\AbonoPago;
use App\Models\BitacoraAuditoria;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebpayController extends Controller
{
    public function iniciar(Request $request, Expediente $expediente): RedirectResponse
    {
        $this->asegurarModoSandbox();

        $data = $request->validate([
            'monto_abonado' => 'required|integer|min:1000',
        ]);

        if ($data['monto_abonado'] > $expediente->saldo_pendiente) {
            return back()->with('error', 'El monto supera el saldo pendiente del expediente.');
        }

        $token = hash('sha256', Str::uuid().'|'.$expediente->id.'|'.now()->timestamp);
        $ordenCompra = 'OC-'.$expediente->folio.'-'.random_int(100, 999);

        session([
            "webpay_tx_{$token}" => [
                'expediente_id' => $expediente->id,
                'monto' => (int) $data['monto_abonado'],
                'orden_compra' => $ordenCompra,
            ],
        ]);

        return redirect()->route('webpay.checkout', ['token' => $token]);
    }

    public function checkout(string $token): View
    {
        $this->asegurarModoSandbox();

        $tx = session("webpay_tx_{$token}");
        abort_unless($tx, 404, 'Token de transacción Webpay expirado o inválido.');

        $expediente = Expediente::with(['cliente', 'fallecido'])->findOrFail($tx['expediente_id']);

        return view('webpay.checkout', compact('token', 'tx', 'expediente'));
    }

    public function confirmar(Request $request, string $token): RedirectResponse
    {
        $this->asegurarModoSandbox();

        $tx = session("webpay_tx_{$token}");
        abort_unless($tx, 404, 'Transacción Webpay no encontrada.');

        $data = $request->validate([
            'accion' => 'required|in:autorizar,anular',
        ]);

        if ($data['accion'] === 'anular') {
            session()->forget("webpay_tx_{$token}");

            return redirect()->route('finanzas.index')->with('error', 'Transacción Webpay anulada por el usuario.');
        }

        $codigoAutorizacion = 'TBK-'.strtoupper(Str::random(6));

        $abono = DB::transaction(function () use ($tx, $codigoAutorizacion): ?AbonoPago {
            $expediente = Expediente::query()
                ->lockForUpdate()
                ->findOrFail($tx['expediente_id']);

            if ($tx['monto'] > $expediente->saldo_pendiente) {
                return null;
            }

            $folioComp = 'COMP-'.date('Y').'-'.str_pad((string) (AbonoPago::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);

            $nuevoAbono = AbonoPago::create([
                'folio_comprobante' => $folioComp,
                'expediente_id' => $expediente->id,
                'monto_abonado' => $tx['monto'],
                'metodo_pago' => 'WEBPAY',
                'fecha_pago' => now(),
                'observacion' => "Webpay Plus Sandbox · OC: {$tx['orden_compra']} · Cód. Aut: {$codigoAutorizacion}",
                'registrado_por_id' => Auth::id(),
            ]);

            $expediente->decrement('saldo_pendiente', $tx['monto']);

            BitacoraAuditoria::create([
                'modulo' => 'Finanzas / Webpay',
                'tabla_afectada' => 'abonos_pagos',
                'registro_id' => $nuevoAbono->id,
                'accion' => 'PAGO_WEBPAY_AUTORIZADO',
                'valores_nuevos_json' => [
                    'orden_compra' => $tx['orden_compra'],
                    'codigo_autorizacion' => $codigoAutorizacion,
                    'monto' => $tx['monto'],
                ],
                'ip_origen' => request()->ip(),
                'usuario_id' => Auth::id(),
            ]);

            return $nuevoAbono;
        });

        session()->forget("webpay_tx_{$token}");

        if ($abono === null) {
            return redirect()->route('finanzas.index')
                ->with('error', 'El saldo cambió y ya no permite autorizar este monto.');
        }

        return redirect()->route('finanzas.index')
            ->with('success', "Pago Webpay Sandbox autorizado ({$codigoAutorizacion}). Comprobante {$abono->folio_comprobante} emitido.");
    }

    private function asegurarModoSandbox(): void
    {
        abort_unless(
            filter_var(config('services.webpay.sandbox_enabled'), FILTER_VALIDATE_BOOL),
            404,
            'La simulación Webpay no está habilitada en este entorno.'
        );
    }
}
