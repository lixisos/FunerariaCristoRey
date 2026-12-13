@extends('pdf.layout')
@section('titulo', 'Reporte Integral de Gestión')
@section('tipo_documento', 'REPORTE GERENCIAL')
@section('folio', 'Período ' . $fechaInicio . ' a ' . $fechaFin)

@push('styles')
    <style>
        h1 { margin: 0 0 5px; font-size: 17px; }
        h2 { margin: 14px 0 5px; color: #312e81; font-size: 12px; }
        p { margin: 3px 0; }
        .header { padding: 12px; margin-bottom: 10px; background: #231b56; color: #fff; }
        .summary { width: 100%; margin: 8px 0; }
        .summary td { width: 25%; padding: 7px; border: 1px solid #cbd5e1; }
        table.data { width: 100%; border-collapse: collapse; margin: 5px 0 10px; }
        table.data th, table.data td { padding: 4px; border: 1px solid #cbd5e1; text-align: left; }
        table.data th { background: #eef2ff; color: #1e1b4b; }
        .muted { color: #64748b; }
        .page-break { page-break-before: always; }
    </style>
@endpush

@section('contenido')
    <div class="header">
        <h1>Funeraria Cristo Rey — Reporte integral de gestión</h1>
        <p>Período: {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}</p>
    </div>

    <table class="summary">
        <tr>
            <td><strong>Servicios</strong><br>{{ $totalServicios }}</td>
            <td><strong>Total facturado</strong><br>${{ number_format($totalFacturado, 0, ',', '.') }}</td>
            <td><strong>Total recaudado</strong><br>${{ number_format($totalRecaudado, 0, ',', '.') }}</td>
            <td><strong>Saldo pendiente</strong><br>${{ number_format($saldoPendiente, 0, ',', '.') }}</td>
        </tr>
    </table>

    <h2>Ventas mensuales</h2>
    <table class="data">
        <thead>
            <tr><th>Mes</th><th>Servicios</th><th>Total facturado</th><th>Cobertura convenios</th></tr>
        </thead>
        <tbody>
            @forelse($ventasMensuales as $mes)
                <tr>
                    <td>{{ $mes['mes'] }}</td>
                    <td>{{ $mes['cantidad'] }}</td>
                    <td>${{ number_format($mes['total_facturado'], 0, ',', '.') }}</td>
                    <td>${{ number_format($mes['total_convenios'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Sin ventas para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Clientes con más compras de urnas/servicios</h2>
    <table class="data">
        <thead>
            <tr><th>RUT</th><th>Nombre</th><th>Teléfono</th><th>Compras</th><th>Monto acumulado</th></tr>
        </thead>
        <tbody>
            @forelse($topClientes as $cliente)
                <tr>
                    <td>{{ $cliente['rut'] }}</td>
                    <td>{{ $cliente['nombre'] }}</td>
                    <td>{{ $cliente['telefono'] }}</td>
                    <td>{{ $cliente['compras'] }}</td>
                    <td>${{ number_format($cliente['monto_total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Sin clientes para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Ranking de modelos de urnas</h2>
    <table class="data">
        <thead>
            <tr><th>SKU</th><th>Modelo</th><th>Categoría</th><th>Unidades</th><th>Ingresos asociados</th></tr>
        </thead>
        <tbody>
            @forelse($topUrnas as $urna)
                <tr>
                    <td>{{ $urna['sku'] }}</td>
                    <td>{{ $urna['modelo'] }}</td>
                    <td>{{ $urna['categoria'] }}</td>
                    <td>{{ $urna['unidades_vendidas'] }}</td>
                    <td>${{ number_format($urna['ingresos'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Sin urnas vendidas para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Convenios del período</h2>
    <table class="data">
        <thead>
            <tr><th>Convenio</th><th>Servicios</th><th>Monto cubierto</th></tr>
        </thead>
        <tbody>
            @forelse($topConvenios as $convenio)
                <tr>
                    <td>{{ $convenio['nombre'] }}</td>
                    <td>{{ $convenio['cantidad'] }}</td>
                    <td>${{ number_format($convenio['monto_total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Sin convenios para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="page-break">Detalle completo de expedientes y servicios</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Folio / Fecha</th><th>Contratante / RUT</th><th>Fallecido</th><th>Urna</th>
                <th>Convenio</th><th>Vehículo</th><th>Total</th><th>Cobertura</th><th>Saldo</th><th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expedientes as $expediente)
                <tr>
                    <td>{{ $expediente->folio }}<br>{{ $expediente->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $expediente->cliente?->nombre_completo ?? '-' }}<br>{{ $expediente->cliente?->rut ?? '-' }}</td>
                    <td>{{ $expediente->fallecido?->nombre_completo ?? '-' }}</td>
                    <td>{{ $expediente->urna?->modelo ?? '-' }}</td>
                    <td>{{ $expediente->convenio?->nombre ?? 'Particular' }}</td>
                    <td>{{ $expediente->vehiculo?->patente ?? '-' }}</td>
                    <td>${{ number_format($expediente->valor_total_servicio, 0, ',', '.') }}</td>
                    <td>${{ number_format($expediente->monto_cobertura_convenio, 0, ',', '.') }}</td>
                    <td>${{ number_format($expediente->saldo_pendiente, 0, ',', '.') }}</td>
                    <td>{{ $expediente->estado_expediente }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted">Sin expedientes para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Detalle de abonos válidos del período</h2>
    <table class="data">
        <thead>
            <tr><th>Fecha</th><th>Comprobante</th><th>Expediente</th><th>Cliente</th><th>Método</th><th>Monto</th></tr>
        </thead>
        <tbody>
            @forelse($abonos as $abono)
                <tr>
                    <td>{{ $abono->fecha_pago?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $abono->folio_comprobante }}</td>
                    <td>{{ $abono->expediente?->folio ?? '-' }}</td>
                    <td>{{ $abono->expediente?->cliente?->nombre_completo ?? '-' }}</td>
                    <td>{{ $abono->metodo_pago }}</td>
                    <td>${{ number_format($abono->monto_abonado, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Sin abonos para el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted">Flota registrada: {{ $vehiculos->count() }} vehículos. Stock de urnas habilitadas: {{ $urnasStock->count() }} modelos.</p>
@endsection
