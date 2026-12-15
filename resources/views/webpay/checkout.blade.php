<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Funeraria Cristo Rey — Gestión Integral</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-950 via-purple-900 to-rose-700 p-5 text-white flex items-center justify-between">
            <div>
                <p class="text-xs uppercase tracking-wider opacity-80">Pasarela de Pago Segura</p>
                <h1 class="text-xl font-bold">Webpay Plus</h1>
            </div>
            <span class="bg-white/20 px-3 py-1 rounded-full text-xs font-semibold">Transbank Sandbox</span>
        </div>

        <div class="p-6 space-y-4">
            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
                Simulación de sandbox: no se procesa ningún pago real ni se envían datos de tarjeta.
            </p>

            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-1 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Comercio:</span>
                    <span class="font-semibold text-slate-800">Funeraria Cristo Rey</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Orden de Compra:</span>
                    <span class="font-mono font-semibold text-indigo-900">{{ $tx['orden_compra'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Expediente:</span>
                    <span class="font-semibold">{{ $expediente->folio }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-200 text-base">
                    <span class="font-bold text-slate-700">Total a Pagar:</span>
                    <span class="font-extrabold text-indigo-950">${{ number_format($tx['monto'], 0, ',', '.') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('webpay.confirmar', $token) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Respuesta de prueba</label>
                    <select class="w-full rounded-lg border-slate-300 text-sm" disabled>
                        <option>Transacción de sandbox (sin datos de tarjeta)</option>
                    </select>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" name="accion" value="autorizar"
                            class="flex-1 py-2.5 bg-indigo-900 hover:bg-indigo-800 text-white font-semibold rounded-xl text-sm shadow">
                        Simular autorización
                    </button>
                    <button type="submit" name="accion" value="anular"
                            class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold rounded-xl text-sm">
                        Anular
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
