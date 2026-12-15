@extends('pdf.layout')
@section('titulo', 'Ficha Técnica - ' . $urna->codigo_sku)
@section('tipo_documento', 'FICHA TÉCNICA DE URNA')
@section('folio', 'SKU ' . $urna->codigo_sku)

@push('styles')
    <style>
        .spec-layout { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .spec-layout > tbody > tr > td { width: 50%; padding: 8px; vertical-align: top; }
        .photo-frame { height: 205px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: center; vertical-align: middle; }
        .photo-frame img { max-width: 100%; max-height: 195px; }
        .photo-placeholder { padding-top: 85px; color: #64748b; font-size: 10px; }
        .spec-table, .dimension-table, .verification-table { width: 100%; border-collapse: collapse; }
        .spec-table td, .dimension-table th, .dimension-table td, .verification-table td { border: 1px solid #cbd5e1; padding: 7px; vertical-align: top; }
        .spec-table td:first-child { width: 39%; background: #f1f5f9; color: #334155; font-weight: bold; }
        .dimension-table { margin-top: 10px; }
        .dimension-table th { background: #34287d; color: #fff; font-size: 9px; text-align: center; }
        .dimension-table td { text-align: center; font-size: 14px; font-weight: bold; color: #231b59; }
        .verification-table { margin-top: 18px; }
        .verification-table td { height: 72px; width: 50%; text-align: center; vertical-align: bottom; color: #475569; }
        .verification-line { border-top: 1px solid #64748b; padding-top: 5px; }
        .subheading { font-size: 11px; font-weight: bold; color: #231b59; margin: 0 0 7px; }
        .contact-strip { margin-top: 14px; padding: 9px; background: #f1f5f9; border-top: 2px solid #34287d; text-align: center; font-size: 9px; }
    </style>
@endpush

@section('contenido')
    <div class="section-title">Ficha técnica institucional del producto</div>

    <table class="spec-layout">
        <tbody>
            <tr>
                <td>
                    <p class="subheading">Fotografía del Cofre / Urna</p>
                    <div class="photo-frame">
                        @if($fotoBase64)
                            <img src="{{ $fotoBase64 }}" alt="Fotografía de {{ $urna->modelo }}">
                        @else
                            <p class="photo-placeholder">Fotografía no disponible</p>
                        @endif
                    </div>
                </td>
                <td>
                    <p class="subheading">Ficha Técnica</p>
                    <table class="spec-table">
                        <tbody>
                            <tr><td>Código SKU</td><td>{{ $urna->codigo_sku }}</td></tr>
                            <tr><td>Modelo</td><td>{{ $urna->modelo }}</td></tr>
                            <tr><td>Categoría Sanitaria Seremi</td><td>{{ \App\Support\Etiquetas::texto($urna->categoria_tamano, '-') }}</td></tr>
                            <tr><td>Acabado / Tallado</td><td>{{ \App\Support\Etiquetas::texto($urna->acabado_tallado, '-') }}</td></tr>
                            <tr><td>Color / Tonalidad</td><td>{{ $urna->color ?: '-' }}</td></tr>
                            <tr><td>Origen / Proveedor</td><td>{{ \App\Support\Etiquetas::texto($urna->proveedor_origen, '-') }}</td></tr>
                            <tr><td>Descripción</td><td>{{ $urna->descripcion ?: 'Sin descripción registrada.' }}</td></tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Dimensiones Exteriores</div>
    <table class="dimension-table">
        <thead>
            <tr>
                <th>Largo Exterior</th>
                <th>Ancho Exterior</th>
                <th>Alto Exterior</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $urna->largo_cm }} cm</td>
                <td>{{ $urna->ancho_cm }} cm</td>
                <td>{{ $urna->alto_cm }} cm</td>
            </tr>
        </tbody>
    </table>
    <p style="text-align: center; font-size: 9px; color: #475569;">Medidas exteriores expresadas en centímetros (Largo × Ancho × Alto).</p>

    <table class="verification-table">
        <tbody>
            <tr>
                <td><div class="verification-line">Verificación administración de cementerio / crematorio</div></td>
                <td><div class="verification-line">Timbre y fecha de recepción</div></td>
            </tr>
        </tbody>
    </table>

    <div class="contact-strip">
        <strong>{{ $configuracionSistema['razon_social'] }}</strong> · {{ $configuracionSistema['direccion_salon'] }}<br>
        Atención telefónica 24/7: {{ $telefonoWhatsApp }}{{ $configuracionSistema['correo_contacto'] ? ' · '.$configuracionSistema['correo_contacto'] : '' }}
    </div>
    <p style="font-size: 8px; color: #64748b; text-align: center;">
        Emitido el {{ now()->format('d/m/Y H:i') }} hrs para verificación de dimensiones en fosa, bóveda, nicho o crematorio.
    </p>
@endsection
