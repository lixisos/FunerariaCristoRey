@extends('pdf.layout')
@section('titulo', 'Hoja de Medidas - ' . $urna->codigo_sku)
@section('tipo_documento', 'HOJA TÉCNICA DE URNA')
@section('folio', 'SKU ' . $urna->codigo_sku)

@push('styles')
    <style>
        .measurement-box { border: 1px solid #cbd5e1; padding: 16px; margin-top: 20px; }
        .measurement-grid { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .measurement-grid th, .measurement-grid td { border: 1px solid #cbd5e1; padding: 10px; text-align: left; }
        .measurement-grid th { background: #f1f5f9; font-weight: bold; }
        .medida-destacada { font-size: 16px; font-weight: bold; color: #312e81; }
    </style>
@endpush

@section('contenido')
    <div class="section-title">Dimensiones para administración de cementerio / nichos</div>
    <div class="measurement-box">
        <p><strong>Código SKU Urna:</strong> {{ $urna->codigo_sku }}</p>
        <p><strong>Modelo:</strong> {{ $urna->modelo ?? '-' }}</p>
        <p><strong>Categoría Sanitaria (Seremi):</strong> {{ \App\Support\Etiquetas::texto($urna->categoria_tamano ?? null, '-') }}</p>
        <p><strong>Acabado y Color:</strong> {{ \App\Support\Etiquetas::texto($urna->acabado_tallado ?? null, '-') }} — {{ $urna->color ?? '-' }}</p>

        <table class="measurement-grid">
            <thead>
                <tr>
                    <th>Largo Exterior (cm)</th>
                    <th>Ancho Exterior (cm)</th>
                    <th>Alto Exterior (cm)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="medida-destacada">{{ $urna->largo_cm ?? '-' }} cm</td>
                    <td class="medida-destacada">{{ $urna->ancho_cm ?? '-' }} cm</td>
                    <td class="medida-destacada">{{ $urna->alto_cm ?? '-' }} cm</td>
                </tr>
            </tbody>
        </table>

        <p style="margin-top: 20px; font-size: 11px; color: #475569;">
            Documento emitido automáticamente por el Sistema Integral de Funeraria Cristo Rey el {{ now()->format('d/m/Y H:i') }} hrs para verificación de dimensiones en fosa, bóveda o nicho de cementerio.
        </p>
    </div>
@endsection