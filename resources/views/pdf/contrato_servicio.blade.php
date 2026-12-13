@extends('pdf.layout')
@section('titulo', 'Contrato de Servicio - ' . $expediente->folio)
@section('tipo_documento', 'CONTRATO DE SERVICIO')
@section('folio', 'Expediente ' . $expediente->folio)

@push('styles')
    <style>
        .header { background: #1e1b4b; color: #fff; padding: 14px; margin-bottom: 12px; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        .section { margin-top: 14px; }
        .contract-table { width: 100%; border-collapse: collapse; }
        .contract-table td { padding: 5px 7px; border: 1px solid #cbd5e1; vertical-align: top; }
        .firmas { width: 100%; margin-top: 48px; }
        .firmas td { width: 50%; text-align: center; border-top: 1px solid #334155; padding-top: 8px; }
    </style>
@endpush

@section('contenido')
    <div class="header">
        <h1>CONTRATO DE PRESTACIÓN DE SERVICIOS FUNERARIOS</h1>
        <div>Funeraria Cristo Rey — Folio Oficial: <strong>{{ $expediente->folio }}</strong> | Fecha: {{ now()->format('d/m/Y') }}</div>
    </div>

    <div class="section">
        <div class="section-title">1. IDENTIFICACIÓN DEL CONTRATANTE Y FALLECIDO</div>
        <table class="contract-table">
            <tr><td><strong>Contratante:</strong> {{ $expediente->cliente?->nombre_completo ?? '-' }}</td><td><strong>RUT:</strong> {{ $expediente->cliente?->rut ?? '-' }}</td></tr>
            <tr><td><strong>Domicilio:</strong> {{ $expediente->cliente?->direccion ?? '-' }}, {{ $expediente->cliente?->comuna ?? '-' }}</td><td><strong>Teléfono:</strong> {{ $expediente->cliente?->telefono ?? '-' }}</td></tr>
            <tr><td><strong>Fallecido(a):</strong> {{ $expediente->fallecido?->nombre_completo ?? '-' }}</td><td><strong>RUT:</strong> {{ $expediente->fallecido?->rut ?? 'No registrado' }}</td></tr>
            <tr><td colspan="2"><strong>Lugar y Fecha Defunción:</strong> {{ $expediente->fallecido?->lugar_fallecimiento ?? '-' }} ({{ $expediente->fallecido?->fecha_fallecimiento?->format('d/m/Y H:i') ?? '-' }})</td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">2. DETALLE LOGÍSTICO Y URNA CONTRATADA</div>
        <table class="contract-table">
            <tr><td><strong>Tipo Servicio:</strong> {{ \App\Support\Etiquetas::texto($expediente->tipo_servicio) }}</td><td><strong>Urna:</strong> {{ $expediente->urna?->modelo ?? '-' }} ({{ $expediente->urna?->codigo_sku ?? '-' }})</td></tr>
            <tr><td><strong>Velatorio:</strong> {{ $expediente->lugar_velatorio ?? '-' }}</td><td><strong>Inicio:</strong> {{ $expediente->fecha_inicio_velatorio?->format('d/m/Y H:i') ?? '-' }}</td></tr>
            <tr><td><strong>Cementerio:</strong> {{ $expediente->cementerio_destino ?? '-' }}</td><td><strong>Cortejo:</strong> {{ $expediente->fecha_cortejo?->format('d/m/Y H:i') ?? '-' }}</td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">3. LIQUIDACIÓN FINANCIERA Y CONVENIO PREVISIONAL</div>
        <table>
            <tr><td><strong>Convenio Aplicado:</strong></td><td>{{ $expediente->convenio?->nombre ?? 'Particular' }}</td></tr>
            <tr><td><strong>Valor Total del Servicio:</strong></td><td>${{ number_format($expediente->valor_total_servicio, 0, ',', '.') }} CLP</td></tr>
            <tr><td><strong>Bonificación Previsional (IPS / AFP):</strong></td><td>- ${{ number_format($expediente->monto_cobertura_convenio, 0, ',', '.') }} CLP</td></tr>
            <tr><td><strong>Saldo Diferencia a Pagar:</strong></td><td><strong>${{ number_format($expediente->saldo_pendiente, 0, ',', '.') }} CLP</strong></td></tr>
        </table>
    </div>

    <table class="firmas">
        <tr>
            <td>Firma Contratante<br>{{ $expediente->cliente?->nombre_completo ?? '-' }}<br>RUT: {{ $expediente->cliente?->rut ?? '-' }}</td>
            <td>Timbre y Firma<br>Funeraria Cristo Rey<br>Temuco, Región de La Araucanía</td>
        </tr>
    </table>
@endsection