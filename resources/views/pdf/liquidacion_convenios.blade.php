@extends('pdf.layout')
@section('titulo', 'Liquidación de Convenio - ' . $expediente->folio)
@section('tipo_documento', 'LIQUIDACIÓN DE CONVENIO')
@section('folio', 'Expediente ' . $expediente->folio)

@section('contenido')
    <div class="section-title">Detalle del expediente y cobertura previsional</div>
    <table class="data-grid">
        <tr><th width="35%">Fallecido(a)</th><td>{{ $expediente->fallecido?->nombre_completo ?? '-' }} (RUT: {{ $expediente->fallecido?->rut ?? 'S/I' }})</td></tr>
        <tr><th>Contratante / Solicitante</th><td>{{ $expediente->cliente?->nombre_completo ?? '-' }} (RUT: {{ $expediente->cliente?->rut ?? '-' }})</td></tr>
        <tr><th>Institución / Convenio</th><td>{{ $expediente->convenio?->nombre ?? 'Servicio Particular' }}</td></tr>
        <tr><th>Urna Seleccionada</th><td>{{ $expediente->urna?->modelo ?? '-' }} ({{ $expediente->urna?->codigo_sku ?? '-' }})</td></tr>
        <tr><th>Valor Total Servicio</th><td>${{ number_format($expediente->valor_total_servicio ?? 0, 0, ',', '.') }} CLP</td></tr>
        <tr><th>Monto Cubierto por Convenio</th><td><strong>${{ number_format($expediente->monto_cobertura_convenio ?? 0, 0, ',', '.') }} CLP</strong></td></tr>
        <tr><th>Saldo Diferencia Familia</th><td>${{ number_format($expediente->saldo_pendiente ?? 0, 0, ',', '.') }} CLP</td></tr>
    </table>

    <p style="margin-top: 40px; font-size: 11px;">
        Certificado emitido para tramitación previsional ante IPS / AFP / Caja de Previsión correspondiente.<br>
        <strong>Funeraria Cristo Rey — Calle Blanco #412, Temuco.</strong>
    </p>
@endsection