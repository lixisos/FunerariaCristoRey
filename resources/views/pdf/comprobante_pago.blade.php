@extends('pdf.layout')
@section('titulo', 'Comprobante de Pago - ' . $abono->folio_comprobante)
@section('tipo_documento', 'COMPROBANTE DE PAGO FOLIADO')
@section('folio', 'Folio N.º ' . $abono->folio_comprobante)

@section('contenido')
    <div class="section-title">1. Antecedentes del Contratante y Expediente</div>
    <table class="data-grid">
        <tr>
            <td class="label-cell">Expediente:</td>
            <td><strong>{{ $abono->expediente?->folio ?? '-' }}</strong></td>
            <td class="label-cell">Fecha de Pago:</td>
            <td>{{ $abono->fecha_pago?->format('d/m/Y H:i') ?? '-' }} hrs</td>
        </tr>
        <tr>
            <td class="label-cell">Contratante:</td>
            <td>{{ $abono->expediente?->cliente?->nombre_completo ?? 'No registrado' }}</td>
            <td class="label-cell">RUT Contratante:</td>
            <td>{{ $abono->expediente?->cliente?->rut ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Fallecido(a):</td>
            <td>{{ $abono->expediente?->fallecido?->nombre_completo ?? '-' }}</td>
            <td class="label-cell">Medio de Pago:</td>
            <td><strong>{{ str_replace('_', ' ', $abono->metodo_pago) }}</strong></td>
        </tr>
    </table>

    <div class="section-title">2. Detalle de la Operación Financiera</div>
    <table class="data-grid">
        <thead>
            <tr>
                <th>Descripción del Concepto</th>
                <th>Observación / Referencia</th>
                <th class="text-right">Monto Abonado</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Abono a Servicio Funerario Integral ({{ $abono->expediente?->folio ?? '-' }})</td>
                <td>{{ $abono->observacion ?? 'Pago registrado en sistema' }}</td>
                <td class="text-right"><strong>${{ number_format($abono->monto_abonado, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <table class="total-box">
        <tr>
            <td><strong>Valor Total Servicio:</strong></td>
            <td class="text-right">${{ number_format($abono->expediente?->valor_total_servicio ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><strong>Cobertura Convenio:</strong></td>
            <td class="text-right">- ${{ number_format($abono->expediente?->monto_cobertura_convenio ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><strong>Monto Este Abono:</strong></td>
            <td class="text-right"><strong>${{ number_format($abono->monto_abonado, 0, ',', '.') }}</strong></td>
        </tr>
        <tr class="total-final">
            <td>SALDO PENDIENTE:</td>
            <td class="text-right">${{ number_format($abono->expediente?->saldo_pendiente ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <strong>{{ $abono->expediente?->cliente?->nombre_completo ?? 'Contratante' }}</strong><br>
                <span style="font-size: 9px; color: #64748b;">Firma Cliente / Familiar</span>
            </td>
            <td style="width: 10%;"></td>
            <td>
                <div class="sig-line"></div>
                <strong>Funeraria Cristo Rey</strong><br>
                <span style="font-size: 9px; color: #64748b;">Timbre y Firma Caja Autorizada</span>
            </td>
        </tr>
    </table>
@endsection