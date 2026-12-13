@extends('pdf.layout')
@section('titulo', 'Libro de Condolencias - ' . $expediente->folio)
@section('tipo_documento', 'LIBRO DE CONDOLENCIAS')
@section('folio', 'Expediente ' . $expediente->folio)

@push('styles')
    <style>
        .portada { border: 2px solid #312e81; padding: 18px; text-align: center; background: #f8fafc; margin-bottom: 18px; }
        .dedicatoria { border-left: 3px solid #4f46e5; padding: 8px 12px; margin-bottom: 12px; background: #ffffff; }
    </style>
@endpush

@section('contenido')
    <div class="portada">
        <p style="font-size: 11px; color: #4338ca; text-transform: uppercase;">Funeraria Cristo Rey — Libro Conmemorativo</p>
        <h2 style="margin: 6px 0; color: #1e1b4b;">En Memoria de {{ $expediente->fallecido?->nombre_completo ?? 'Persona fallecida' }}</h2>
        <p style="font-size: 11px; color: #475569;">Expediente {{ $expediente->folio }} • Cementerio {{ $expediente->cementerio_destino ?? '-' }}</p>
    </div>

    @forelse($expediente->condolencias as $cond)
        <div class="dedicatoria">
            <p style="margin: 0 0 4px 0;">"{{ $cond->mensaje }}"</p>
            <strong style="font-size: 11px; color: #312e81;">— {{ $cond->nombre_remitente }} ({{ $cond->relacion }})</strong>
        </div>
    @empty
        <p style="text-align: center; color: #64748b;">Aún no se registran mensajes de condolencias aprobados.</p>
    @endforelse
@endsection