<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Reportes y Ventas</h2>
            <p class="text-xs text-slate-500">Análisis gerencial de ventas, convenios, cartera y margen por urna.</p>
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
            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('reportes.exportar.csv', ['desde' => $desde, 'hasta' => $hasta]) }}"
               class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
                Exportar CSV para Excel
            </a>
            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('reportes.exportar.pdf', ['desde' => $desde, 'hasta' => $hasta]) }}"
               class="px-4 py-2 rounded-lg bg-indigo-700 text-white text-xs font-bold hover:bg-indigo-800 transition">
                Exportar PDF Gerencial
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Venta bruta · período</p>
            <p class="mt-1 text-2xl font-extrabold text-indigo-900">${{ number_format($totalContratado, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $totalServicios }} servicios contratados</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Cobertura previsional</p>
            <p class="mt-1 text-2xl font-extrabold text-blue-800">${{ number_format($totalCobertura, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Cobertura de los servicios del período</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Recaudado en caja · período</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-700">${{ number_format($totalRecaudado, 0, ',', '.') }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Saldo por cobrar · servicios del período</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-700">${{ number_format($saldoPendiente, 0, ',', '.') }}</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Ticket promedio</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">${{ number_format($ticketPromedio, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Venta bruta dividida por servicios</p>
        </article>
        <article class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            <p class="text-xs font-semibold text-slate-500">Tasa de recuperación</p>
            <p class="mt-1 text-2xl font-extrabold text-violet-800">{{ number_format($tasaRecuperacion, 1, ',', '.') }}%</p>
            <p class="mt-1 text-[11px] text-slate-500">Recuperación acumulada de los servicios del período</p>
        </article>
    </section>

    <section class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <article class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <h3 class="font-bold text-base text-slate-800">Servicios y Facturación por mes</h3>
            <p class="text-xs text-slate-500 mt-1">Servicios y venta bruta según fecha de contratación.</p>
            <div class="mt-4 h-72"><canvas id="chartVentasMes"></canvas></div>
        </article>

        <article class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
            <h3 class="font-bold text-base text-slate-800">Distribución por Convenio Previsional</h3>
            <p class="text-xs text-slate-500 mt-1">Cantidad de servicios; los montos de cobertura se detallan bajo el gráfico.</p>
            <div class="mt-4 h-56"><canvas id="chartConvenios"></canvas></div>
            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                @forelse($conveniosResumen as $convenio)
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-600">{{ $convenio['etiqueta'] }} · {{ $convenio['cantidad'] }} servicios</span>
                        <strong class="text-slate-800">${{ number_format($convenio['cobertura'], 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <p class="text-center text-slate-500">No hay servicios en el período.</p>
                @endforelse
            </div>
        </article>

        <article class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80 xl:col-span-2">
            <h3 class="font-bold text-base text-slate-800">Estado de Expedientes y Cartera</h3>
            <p class="text-xs text-slate-500 mt-1">Estado operativo de los servicios y distribución financiera del período.</p>
            <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="h-64"><canvas id="chartEstados"></canvas></div>
                <div class="h-64"><canvas id="chartCartera"></canvas></div>
            </div>
        </article>
    </section>

    <section class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <h3 class="font-bold text-base text-slate-800">Consolidado Mensual de Ventas y Cartera</h3>
        <p class="text-xs text-slate-500 mt-1">Servicios por fecha de contratación; recaudación de caja por fecha de pago y recuperación acumulada por cohorte.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[1250px] text-xs text-left">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Mes</th>
                        <th class="py-2 px-3 text-right">N.º servicios</th>
                        <th class="py-2 px-3 text-right">Venta bruta total</th>
                        <th class="py-2 px-3 text-right">Cobertura IPS / AFP</th>
                        <th class="py-2 px-3 text-right">Copago familiar</th>
                        <th class="py-2 px-3 text-right">Recaudado caja</th>
                        <th class="py-2 px-3 text-right">Saldo pendiente</th>
                        <th class="py-2 pl-3 text-right">% recuperación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ventasMensuales as $mes)
                        <tr>
                            <td class="py-3 pr-3 font-semibold text-slate-800">{{ $mes['mes'] }}</td>
                            <td class="py-3 px-3 text-right">{{ $mes['cantidad'] }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['total_contratado'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['cobertura_ips_afp'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['copago_familiar'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['recaudado'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($mes['saldo_pendiente'], 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">{{ number_format($mes['recuperacion'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-slate-500">No hay meses que mostrar en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <h3 class="font-bold text-base text-slate-800">Análisis de Ventas y Margen por Modelo de Urna</h3>
        <p class="text-xs text-slate-500 mt-1">El margen se estima con los precios de venta y compra actualmente registrados en el catálogo.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[1250px] text-xs text-left">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">SKU</th>
                        <th class="py-2 px-3">Modelo</th>
                        <th class="py-2 px-3">Proveedor / Categoría</th>
                        <th class="py-2 px-3 text-right">Unidades vendidas</th>
                        <th class="py-2 px-3 text-right">Precio venta promedio</th>
                        <th class="py-2 px-3 text-right">Costo compra unitario</th>
                        <th class="py-2 px-3 text-right">Ingreso total</th>
                        <th class="py-2 px-3 text-right">Margen bruto</th>
                        <th class="py-2 pl-3 text-right">Margen %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($urnaResumen as $urna)
                        <tr>
                            <td class="py-3 pr-3 font-mono font-semibold text-indigo-900">{{ $urna['sku'] }}</td>
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $urna['modelo'] }}</td>
                            <td class="py-3 px-3">{{ $urna['proveedor_categoria'] }}</td>
                            <td class="py-3 px-3 text-right">{{ $urna['unidades'] }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($urna['precio_promedio'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($urna['costo_unitario'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($urna['ingreso_total'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($urna['margen_bruto'], 0, ',', '.') }}</td>
                            <td class="py-3 pl-3 text-right">{{ number_format($urna['margen_porcentaje'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-6 text-center text-slate-500">No hay urnas vendidas en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/80">
        <h3 class="font-bold text-base text-slate-800">Registro Detallado de Expedientes y Estado Financiero</h3>
        <p class="text-xs text-slate-500 mt-1">Expedientes contratados durante el período seleccionado.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[1600px] text-xs text-left">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Folio</th>
                        <th class="py-2 px-3">Fecha contratación</th>
                        <th class="py-2 px-3">Contratante (Nombre / RUT)</th>
                        <th class="py-2 px-3">Fallecido</th>
                        <th class="py-2 px-3">Urna asignada</th>
                        <th class="py-2 px-3">Convenio</th>
                        <th class="py-2 px-3 text-right">Total servicio</th>
                        <th class="py-2 px-3 text-right">Cobertura previsión</th>
                        <th class="py-2 px-3 text-right">Total abonado</th>
                        <th class="py-2 px-3 text-right">Saldo pendiente</th>
                        <th class="py-2 px-3">Antigüedad / Mora</th>
                        <th class="py-2 pl-3">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($detalleExpedientes as $detalle)
                        @php($expediente = $detalle['expediente'])
                        <tr>
                            <td class="py-3 pr-3 font-bold text-indigo-900">{{ $expediente->folio }}</td>
                            <td class="py-3 px-3">{{ $expediente->created_at->format('d/m/Y') }}</td>
                            <td class="py-3 px-3">{{ $expediente->cliente?->nombre_completo ?? '-' }}<span class="block text-slate-500">{{ $expediente->cliente?->rut ?? '-' }}</span></td>
                            <td class="py-3 px-3">{{ $expediente->fallecido?->nombre_completo ?? '-' }}</td>
                            <td class="py-3 px-3">{{ $expediente->urna?->modelo ?? 'No asignada' }}<span class="block text-slate-500">{{ $expediente->urna?->codigo_sku ?? '-' }}</span></td>
                            <td class="py-3 px-3">{{ $expediente->convenio?->nombre ?? 'Particular' }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($expediente->valor_total_servicio, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($expediente->monto_cobertura_convenio, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($detalle['total_abonado'], 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right">${{ number_format($expediente->saldo_pendiente, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">{{ $detalle['mora'] }}</td>
                            <td class="py-3 pl-3">{{ \App\Support\Etiquetas::texto($expediente->estado_expediente) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="py-6 text-center text-slate-500">No hay servicios registrados en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new Chart(document.getElementById('chartVentasMes'), {
                type: 'bar',
                data: {
                    labels: @json($chartMeses),
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Servicios',
                            data: @json($chartServicios),
                            backgroundColor: '#7566c7',
                            borderRadius: 5,
                            yAxisID: 'y',
                        },
                        {
                            type: 'line',
                            label: 'Venta bruta (CLP)',
                            data: @json($chartVentas),
                            borderColor: '#059669',
                            backgroundColor: '#059669',
                            tension: 0.25,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Servicios' }, ticks: { precision: 0 } },
                        y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'CLP' }, grid: { drawOnChartArea: false } },
                    },
                },
            });

            new Chart(document.getElementById('chartConvenios'), {
                type: 'doughnut',
                data: {
                    labels: @json($conveniosResumen->pluck('etiqueta')->values()),
                    datasets: [{
                        data: @json($conveniosResumen->pluck('cantidad')->values()),
                        backgroundColor: ['#4f46e5', '#8b5cf6', '#f59e0b', '#ec4899', '#94a3b8'],
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right' } },
                },
            });

            new Chart(document.getElementById('chartEstados'), {
                type: 'doughnut',
                data: {
                    labels: @json($estadosResumen->pluck('estado')->values()),
                    datasets: [{
                        label: 'Expedientes',
                        data: @json($estadosResumen->pluck('cantidad')->values()),
                        backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#e11d48'],
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right' }, title: { display: true, text: 'Estado operativo' } },
                },
            });

            new Chart(document.getElementById('chartCartera'), {
                type: 'bar',
                data: {
                    labels: ['Cobertura previsional', 'Recaudado en caja', 'Saldo pendiente'],
                    datasets: [{
                        label: 'CLP',
                        data: [{{ $totalCobertura }}, {{ $totalRecaudado }}, {{ $saldoPendiente }}],
                        backgroundColor: ['#4f46e5', '#059669', '#d97706'],
                        borderRadius: 5,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, title: { display: true, text: 'Cartera financiera (CLP)' } },
                    scales: { x: { beginAtZero: true } },
                },
            });
        });
    </script>
</x-app-layout>
