<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Reportes y Ventas</h2>
            <p class="text-xs text-slate-500">Resumen gerencial de servicios, cobertura previsional y recaudación.</p>
        </div>
    </x-slot>

    <section class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80 space-y-4">
        <form method="GET" action="{{ route('reportes.index') }}" class="flex flex-col lg:flex-row lg:items-end gap-3">
            <label class="text-xs font-semibold text-slate-600">
                Desde
                <input type="date" name="desde" required value="{{ old('desde', $desde) }}"
                       class="mt-1 block rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </label>
            <label class="text-xs font-semibold text-slate-600">
                Hasta
                <input type="date" name="hasta" required value="{{ old('hasta', $hasta) }}"
                       class="mt-1 block rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </label>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-700 text-white text-xs font-bold hover:bg-indigo-800 transition">
                Aplicar período
            </button>
            <div class="flex flex-wrap gap-2 lg:ml-auto">
                <a href="{{ route('reportes.index', ['desde' => now()->startOfMonth()->toDateString(), 'hasta' => now()->toDateString()]) }}"
                   class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">Este mes</a>
                <a href="{{ route('reportes.index', ['desde' => now()->subMonths(2)->startOfMonth()->toDateString(), 'hasta' => now()->toDateString()]) }}"
                   class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">Último trimestre</a>
                <a href="{{ route('reportes.index', ['desde' => '2026-01-01', 'hasta' => '2026-12-31']) }}"
                   class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">Año 2026</a>
            </div>
        </form>

        @error('desde')
            <p class="text-xs text-rose-700">{{ $message }}</p>
        @enderror
        @error('hasta')
            <p class="text-xs text-rose-700">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('reportes.exportar.csv', ['desde' => $desde, 'hasta' => $hasta]) }}"
               class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
                Exportar CSV para Excel
            </a>
            <a href="{{ route('reportes.exportar.pdf', ['desde' => $desde, 'hasta' => $hasta]) }}"
               class="px-4 py-2 rounded-lg bg-indigo-700 text-white text-xs font-bold hover:bg-indigo-800 transition">
                Exportar PDF Gerencial
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Servicios del período</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $totalServicios }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Total contratado</p>
            <p class="mt-1 text-2xl font-extrabold text-indigo-900">${{ number_format($totalContratado, 0, ',', '.') }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Cobertura IPS / AFP</p>
            <p class="mt-1 text-2xl font-extrabold text-blue-800">${{ number_format($totalCoberturaIpsAfp, 0, ',', '.') }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Recaudado en caja</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-700">${{ number_format($totalRecaudado, 0, ',', '.') }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Saldo pendiente</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-700">${{ number_format($saldoPendiente, 0, ',', '.') }}</p>
        </article>
    </section>

    <section class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <h3 class="font-bold text-base text-slate-800">Ventas y Recaudación por Mes</h3>
        <p class="text-xs text-slate-500 mt-1">Los servicios se agrupan por fecha de creación y los abonos válidos por fecha de pago.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[850px] text-xs text-left">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Mes</th>
                        <th class="py-2 px-3 text-right">Servicios</th>
                        <th class="py-2 px-3 text-right">Total contratado</th>
                        <th class="py-2 px-3 text-right">Cobertura IPS / AFP</th>
                        <th class="py-2 px-3 text-right">Recaudado en caja</th>
                        <th class="py-2 pl-3 text-right">Saldo pendiente</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ventasMensuales as $mes)
                        <tr>
                            <td class="py-3 pr-3 font-semibold text-slate-800">{{ $mes['mes'] }}</td>
                            <td class="py-3 px-3 text-right">{{ $mes['cantidad'] }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['total_contratado'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['cobertura_ips_afp'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['recaudado'], 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">${{ number_format($mes['saldo_pendiente'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-500">No hay meses que mostrar en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <h3 class="font-bold text-base text-slate-800">Servicios del período</h3>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[800px] text-xs text-left">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Fecha / Folio</th>
                        <th class="py-2 px-3">Contratante</th>
                        <th class="py-2 px-3">Fallecido</th>
                        <th class="py-2 px-3">Convenio</th>
                        <th class="py-2 px-3 text-right">Contratado</th>
                        <th class="py-2 px-3 text-right">Cobertura</th>
                        <th class="py-2 pl-3 text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expedientes as $expediente)
                        <tr>
                            <td class="py-3 pr-3">
                                <span class="font-bold text-indigo-900">{{ $expediente->folio }}</span>
                                <span class="block text-slate-500">{{ $expediente->created_at->format('d/m/Y') }}</span>
                            </td>
                            <td class="py-3 px-3">{{ $expediente->cliente?->nombre_completo ?? '-' }}</td>
                            <td class="py-3 px-3">{{ $expediente->fallecido?->nombre_completo ?? '-' }}</td>
                            <td class="py-3 px-3">{{ $expediente->convenio?->nombre ?? 'Particular' }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($expediente->valor_total_servicio, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($expediente->monto_cobertura_convenio, 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">${{ number_format($expediente->saldo_pendiente, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-500">No hay servicios registrados en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
