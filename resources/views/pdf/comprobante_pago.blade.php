@php
    $expediente = $abono->expediente;
    $cliente = $expediente?->cliente;
    $urna = $expediente?->urna;
    $vehiculo = $expediente?->vehiculo;
    $chofer = $expediente?->chofer;
    $totalServicio = (int) ($expediente?->valor_total_servicio ?? 0);
    $precioUrna = (int) ($urna?->precio_venta ?? 0);
    $montoServicioBase = max(0, $totalServicio - $precioUrna);
    $ajustePrecioUrna = max(0, $precioUrna - $totalServicio);
    $cobertura = (int) ($expediente?->monto_cobertura_convenio ?? 0);
    $copago = max(0, $totalServicio - $cobertura);
    $metadatosRuta = is_array($expediente?->metadatos_ruta_json) ? $expediente->metadatos_ruta_json : [];
    $condicionesRuta = [];
    foreach ([
        'sector_rural' => 'Sector rural',
        'requiere_escolta' => 'Requiere escolta',
        'incluye_cruz' => 'Incluye cruz',
        'incluye_polietileno_rural' => 'Incluye polietileno rural',
    ] as $campo => $etiqueta) {
        if (array_key_exists($campo, $metadatosRuta) && $metadatosRuta[$campo] !== null) {
            $valor = $metadatosRuta[$campo];
            $condicionesRuta[] = $etiqueta.': '.(is_bool($valor) ? ($valor ? 'Sí' : 'No') : (string) $valor);
        }
    }
    if (isset($metadatosRuta['observaciones_chofer']) && trim((string) $metadatosRuta['observaciones_chofer']) !== '') {
        $condicionesRuta[] = 'Observaciones del chofer: '.trim((string) $metadatosRuta['observaciones_chofer']);
    }
    $abonosAnteriores = $expediente
        ? (int) $expediente->abonos
            ->filter(fn ($pago) => $pago->id !== $abono->id && $pago->fecha_pago?->lte($abono->fecha_pago))
            ->sum('monto_abonado')
        : 0;
    $saldoActual = (int) ($expediente?->saldo_pendiente ?? 0);
    $montoAbonado = (int) $abono->monto_abonado;
    $observacion = $abono->observacion ?? 'Pago registrado en sistema';
    $esWebpay = strtoupper((string) $abono->metodo_pago) === 'WEBPAY'
        || str_contains(strtoupper($observacion), 'TBK-');

    $menosDeMil = static function (int $numero): string {
        $unidades = [
            'cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
            'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete',
            'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés',
            'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
        ];
        $decenas = [30 => 'treinta', 40 => 'cuarenta', 50 => 'cincuenta', 60 => 'sesenta', 70 => 'setenta', 80 => 'ochenta', 90 => 'noventa'];
        $centenas = [2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos', 5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos', 9 => 'novecientos'];

        if ($numero < 30) {
            return $unidades[$numero];
        }

        if ($numero < 100) {
            $decena = intdiv($numero, 10) * 10;

            return $decena === $numero ? $decenas[$decena] : $decenas[$decena].' y '.$unidades[$numero % 10];
        }

        if ($numero === 100) {
            return 'cien';
        }

        $centena = intdiv($numero, 100);
        $resto = $numero % 100;
        $textoCentena = $centena === 1 ? 'ciento' : $centenas[$centena];

        if ($resto === 0) {
            return $textoCentena;
        }

        $textoResto = $resto < 30
            ? $unidades[$resto]
            : ($resto % 10 === 0
                ? $decenas[$resto]
                : $decenas[intdiv($resto, 10) * 10].' y '.$unidades[$resto % 10]);

        return $textoCentena.' '.$textoResto;
    };

    $numeroEnLetras = null;
    $numeroEnLetras = static function (int $numero) use (&$numeroEnLetras, $menosDeMil): string {
        if ($numero < 1000) {
            return $menosDeMil($numero);
        }

        $partes = [];
        $millones = intdiv($numero, 1000000);
        $restoMillones = $numero % 1000000;

        if ($millones > 0) {
            $textoMillones = $numeroEnLetras($millones);
            $textoMillones = preg_replace('/uno$/u', 'un', $textoMillones) ?? $textoMillones;
            $partes[] = $millones === 1 ? 'un millón' : $textoMillones.' millones';
        }

        $miles = intdiv($restoMillones, 1000);
        $resto = $restoMillones % 1000;

        if ($miles > 0) {
            $textoMiles = $numeroEnLetras($miles);
            $textoMiles = preg_replace('/uno$/u', 'un', $textoMiles) ?? $textoMiles;
            $partes[] = $miles === 1 ? 'mil' : $textoMiles.' mil';
        }

        if ($resto > 0) {
            $partes[] = $menosDeMil($resto);
        }

        $texto = implode(' ', $partes);

        return preg_replace('/uno$/u', 'un', $texto) ?? $texto;
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Ingreso - {{ $abono->folio_comprobante }}</title>
    <style>
        @page { margin: 24px 30px 48px; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #1e293b; font-size: 9px; line-height: 1.4; }
        table { border-collapse: collapse; width: 100%; }
        .header { background: #231b59; color: #fff; }
        .header td { padding: 14px 15px; vertical-align: middle; }
        .header-brand { width: 58%; }
        .header-meta { width: 42%; text-align: right; background: #34287d; }
        .brand-name { font-size: 16px; font-weight: bold; letter-spacing: .5px; }
        .brand-address { color: #e0e7ff; font-size: 8px; margin-top: 3px; }
        .doc-title { font-size: 10px; font-weight: bold; letter-spacing: .4px; }
        .folio { color: #fff; font-size: 13px; font-weight: bold; margin-top: 4px; }
        .meta-small { color: #e0e7ff; font-size: 8px; margin-top: 3px; }
        .verification { color: #fff; font-size: 8px; margin-top: 5px; }
        .verification strong { font-family: monospace; letter-spacing: .5px; }
        .status-wrap { padding: 12px 0 2px; }
        .status { display: inline-block; padding: 5px 9px; color: #065f46; background: #d1fae5; border: 1px solid #6ee7b7; font-weight: bold; font-size: 8px; letter-spacing: .4px; }
        .status-paid { color: #fff; background: #047857; border-color: #047857; }
        .section-title { margin: 13px 0 6px; padding: 6px 8px; background: #f1f5f9; border-left: 3px solid #34287d; color: #231b59; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .two-col { table-layout: fixed; }
        .two-col > tbody > tr > td { width: 50%; padding: 0 5px; vertical-align: top; }
        .two-col > tbody > tr > td:first-child { padding-left: 0; }
        .two-col > tbody > tr > td:last-child { padding-right: 0; }
        .info { border: 1px solid #cbd5e1; }
        .info th { padding: 6px 7px; color: #fff; background: #34287d; text-align: left; font-size: 8px; text-transform: uppercase; }
        .info td { padding: 5px 7px; border-top: 1px solid #e2e8f0; vertical-align: top; }
        .label { width: 34%; color: #475569; font-weight: bold; }
        .detail th { padding: 7px; color: #fff; background: #231b59; text-align: left; font-size: 8px; text-transform: uppercase; }
        .detail td { padding: 8px 7px; border: 1px solid #cbd5e1; vertical-align: top; }
        .detail .amount { width: 17%; text-align: right; white-space: nowrap; font-weight: bold; }
        .amount-words { padding: 7px 8px; background: #f8fafc; border: 1px solid #cbd5e1; border-top: 0; color: #334155; font-style: italic; }
        .webpay { margin-top: 10px; padding: 9px 10px; border: 1px solid #60a5fa; background: #eff6ff; color: #1e3a8a; }
        .webpay strong { font-size: 8px; text-transform: uppercase; }
        .summary-wrap { margin-top: 12px; }
        .summary-spacer { width: 45%; }
        .summary { width: 55%; margin-left: auto; border: 1px solid #a5b4fc; }
        .summary td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
        .summary td:last-child { text-align: right; white-space: nowrap; }
        .summary .current-payment { background: #eef2ff; color: #231b59; font-weight: bold; }
        .summary .balance { color: #fff; background: #231b59; font-size: 10px; font-weight: bold; }
        .signatures { margin-top: 32px; table-layout: fixed; }
        .signatures td { width: 44%; padding: 27px 9px 0; text-align: center; vertical-align: bottom; }
        .signatures .spacer { width: 12%; padding: 0; }
        .signature-line { border-top: 1px solid #334155; margin-bottom: 5px; }
        .signature-caption { color: #64748b; font-size: 8px; }
        .footer { position: fixed; bottom: -31px; left: 0; right: 0; padding-top: 5px; border-top: 1px solid #cbd5e1; color: #64748b; text-align: center; font-size: 7px; }
        .muted { color: #64748b; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td class="header-brand">
                <table>
                    <tr>
                        <td style="width: 42px; padding: 0 10px 0 0;">
                            <svg width="36" height="42" viewBox="0 0 36 42" xmlns="http://www.w3.org/2000/svg" aria-label="Cruz">
                                <path fill="#ffffff" d="M13 1h10v13h12v10H23v17H13V24H1V14h12z"/>
                            </svg>
                        </td>
                        <td style="padding: 0;">
                            <div class="brand-name">FUNERARIA CRISTO REY</div>
                            <div class="brand-address">Casa Matriz Calle Manuel Blanco, Temuco · Región de La Araucanía</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="header-meta">
                <div class="doc-title">COMPROBANTE DE INGRESO FOLIADO</div>
                <div class="folio">{{ $abono->folio_comprobante }}</div>
                <div class="meta-small">Emisión: {{ now()->format('d/m/Y H:i') }} hrs</div>
                <div class="verification">Código de Verificación Digital: <strong>{{ strtoupper($abono->getRouteKey()) }}</strong></div>
            </td>
        </tr>
    </table>

    <div class="status-wrap">
        <span class="status {{ $saldoActual <= 0 ? 'status-paid' : '' }}">
            {{ $saldoActual <= 0 ? 'EXPEDIENTE SALDADO 100%' : 'ABONO REGISTRADO' }}
        </span>
    </div>

    <div class="section-title">1. ANTECEDENTES DEL CONTRATANTE Y DEL SERVICIO</div>
    <table class="two-col">
        <tr>
            <td>
                <table class="info">
                    <thead><tr><th colspan="2">Antecedentes del Contratante</th></tr></thead>
                    <tbody>
                        <tr><td class="label">Nombre</td><td>{{ $cliente?->nombre_completo ?? 'No registrado' }}</td></tr>
                        <tr><td class="label">RUT</td><td>{{ $cliente?->rut ?? '-' }}</td></tr>
                        <tr><td class="label">Teléfono</td><td>{{ $cliente?->telefono ?? '-' }}</td></tr>
                        <tr><td class="label">Dirección / Comuna</td><td>{{ $cliente?->direccion ?? '-' }}{{ $cliente?->comuna ? ', '.$cliente->comuna : '' }}</td></tr>
                    </tbody>
                </table>
            </td>
            <td>
                <table class="info">
                    <thead><tr><th colspan="2">Antecedentes del Servicio</th></tr></thead>
                    <tbody>
                        <tr><td class="label">Folio Expediente</td><td>{{ $expediente?->folio ?? '-' }}</td></tr>
                        <tr><td class="label">Fallecido + RUT</td><td>{{ $expediente?->fallecido?->nombre_completo ?? '-' }} · {{ $expediente?->fallecido?->rut ?? '-' }}</td></tr>
                        <tr><td class="label">Modelo / SKU Urna</td><td>{{ $urna?->modelo ?? '-' }} · {{ $urna?->codigo_sku ?? '-' }}</td></tr>
                        <tr><td class="label">Convenio Previsional</td><td>{{ $expediente?->convenio?->nombre ?? 'Particular' }}</td></tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title">2. DESGLOSE DE SERVICIOS Y PRESTACIONES CONTRATADAS</div>
    <table class="detail">
        <thead>
            <tr>
                <th>Servicio / Prestación</th>
                <th>Descripción y condiciones</th>
                <th class="right">Valor (CLP)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Urna / Cofre Funerario</strong></td>
                <td>
                    {{ $urna?->modelo ?? 'Urna no disponible' }}
                    (SKU: {{ $urna?->codigo_sku ?? '-' }}, Color: {{ $urna?->color ?? '-' }},
                    Medidas: {{ $urna?->largo_cm ?? '-' }}×{{ $urna?->ancho_cm ?? '-' }}×{{ $urna?->alto_cm ?? '-' }} cm)
                </td>
                <td class="amount">${{ number_format($precioUrna, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Servicio Ceremonial, Velatorio, Cortejo y Gestión Legal</strong></td>
                <td>
                    Tipo: {{ str_replace('_', ' ', $expediente?->tipo_servicio ?? '-') }}<br>
                    Lugar de velatorio: {{ $expediente?->lugar_velatorio ?? '-' }}<br>
                    Cementerio destino: {{ $expediente?->cementerio_destino ?? '-' }}<br>
                    Cortejo: {{ $expediente?->fecha_cortejo?->format('d/m/Y H:i') ?? '-' }} hrs<br>
                    Carroza: {{ $vehiculo?->marca_modelo ?? 'Sin asignar' }} · Patente {{ $vehiculo?->patente ?? '-' }}<br>
                    Chofer: {{ $chofer?->name ?? 'Sin asignar' }}<br>
                    Tramitación legal: Registro Civil y Seremi incluidos en el servicio.
                    @if($expediente?->fallecido?->intervencion_sml)
                        Gestión SML / Fiscalía registrada
                        {{ $expediente->fallecido->numero_oficio_fiscalia ? '· Oficio '.$expediente->fallecido->numero_oficio_fiscalia : '' }}.
                    @else
                        Sin intervención SML registrada.
                    @endif
                </td>
                <td class="amount">${{ number_format($montoServicioBase, 0, ',', '.') }}</td>
            </tr>
            @if($ajustePrecioUrna > 0)
                <tr>
                    <td><strong>Ajuste al valor total contratado</strong></td>
                    <td>Regularización del valor de catálogo de la urna para respetar el total pactado del expediente.</td>
                    <td class="amount">-${{ number_format($ajustePrecioUrna, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($condicionesRuta !== [])
                <tr>
                    <td><strong>Implementos y Condiciones Especiales de Ruta</strong></td>
                    <td>{{ implode(' · ', $condicionesRuta) }}<br><span class="muted">Incluidos en el servicio contratado.</span></td>
                    <td class="amount">Incluido</td>
                </tr>
            @endif
            <tr class="balance">
                <td colspan="2"><strong>SUBTOTAL VALOR TOTAL DEL SERVICIO CONTRATADO</strong></td>
                <td class="amount">${{ number_format($totalServicio, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">3. DETALLE DE LA OPERACIÓN DE PAGO ACTUAL</div>
    <table class="detail">
        <thead>
            <tr>
                <th>Concepto</th>
                <th>Observación / Referencia</th>
                <th>Método de pago</th>
                <th class="right">Monto (CLP)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Abono a Servicio Funerario Integral · {{ $expediente?->folio ?? '-' }}</td>
                <td>{{ $observacion }}</td>
                <td>{{ \App\Support\Etiquetas::texto($abono->metodo_pago) }}</td>
                <td class="amount">${{ number_format($montoAbonado, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
    <div class="amount-words">Son: {{ ucfirst($numeroEnLetras($montoAbonado)) }} pesos.-</div>

    @if($esWebpay)
        <div class="webpay">
            <strong>Respaldo de Transacción Electrónica Webpay Plus</strong><br>
            Método: {{ \App\Support\Etiquetas::texto($abono->metodo_pago) }} · Fecha: {{ $abono->fecha_pago?->format('d/m/Y H:i') ?? '-' }} hrs<br>
            Referencia de autorización: {{ $observacion }}
        </div>
    @endif

    <div class="section-title">Resumen de Cuenta Corriente del Expediente</div>
    <table class="summary">
        <tbody>
            <tr><td>Valor Total Servicio</td><td>${{ number_format($totalServicio, 0, ',', '.') }}</td></tr>
            <tr><td>(-) Cobertura Previsional</td><td>-${{ number_format($cobertura, 0, ',', '.') }}</td></tr>
            <tr><td>(=) Copago Líquido Familia</td><td>${{ number_format($copago, 0, ',', '.') }}</td></tr>
            <tr><td>(-) Abonos Anteriores</td><td>-${{ number_format($abonosAnteriores, 0, ',', '.') }}</td></tr>
            <tr class="current-payment"><td>(-) Monto Este Abono</td><td>-${{ number_format($montoAbonado, 0, ',', '.') }}</td></tr>
            <tr class="balance"><td>SALDO PENDIENTE ACTUAL</td><td>${{ number_format($saldoActual, 0, ',', '.') }}</td></tr>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line"></div>
                <strong>{{ $cliente?->nombre_completo ?? 'Contratante' }}</strong><br>
                <span class="signature-caption">RUT: {{ $cliente?->rut ?? '-' }} · Contratante</span>
            </td>
            <td class="spacer"></td>
            <td>
                <div class="signature-line"></div>
                <strong>{{ $abono->registradoPor?->name ?? 'Caja Central' }}</strong><br>
                <span class="signature-caption">Timbre Digital · Usuario / Cajero emisor</span>
            </td>
        </tr>
    </table>

    <div class="footer">
        Funeraria Cristo Rey · Documento contable generado electrónicamente · Huella de auditoría: {{ strtoupper($abono->getRouteKey()) }}
    </div>
</body>
</html>
