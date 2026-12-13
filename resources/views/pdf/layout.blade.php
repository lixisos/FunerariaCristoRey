<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>@yield('titulo', 'Documento Oficial - Funeraria Cristo Rey')</title>
    <style>
        @page { margin: 28px 34px 48px 34px; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px solid #1e1b4b;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand-title {
            font-size: 17px;
            font-weight: bold;
            color: #1e1b4b;
            margin: 0;
        }
        .brand-sub {
            font-size: 9px;
            color: #64748b;
            margin: 2px 0 0 0;
        }
        .doc-badge {
            background-color: #1e1b4b;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-align: right;
            display: inline-block;
        }
        .folio-text {
            font-size: 11px;
            font-weight: bold;
            color: #b91c1c;
            margin-top: 4px;
        }
        .section-title {
            background-color: #f1f5f9;
            border-left: 4px solid #312e81;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: bold;
            color: #1e1b4b;
            text-transform: uppercase;
            margin: 14px 0 8px 0;
        }
        table.data-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-grid th, table.data-grid td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        table.data-grid th {
            background-color: #1e1b4b;
            color: #ffffff;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        table.data-grid tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .label-cell {
            width: 22%;
            font-weight: bold;
            background-color: #f8fafc !important;
            color: #334155;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .total-box {
            width: 45%;
            margin-left: auto;
            border: 1.5px solid #1e1b4b;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .total-box td {
            padding: 6px 10px;
            border-bottom: 1px solid #cbd5e1;
        }
        .total-final {
            background-color: #1e1b4b;
            color: #ffffff;
            font-weight: bold;
            font-size: 11.5px;
        }
        .signatures {
            width: 100%;
            margin-top: 42px;
            border-collapse: collapse;
        }
        .signatures td {
            width: 45%;
            text-align: center;
            vertical-align: bottom;
            padding-top: 35px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            width: 80%;
            margin: 0 auto 4px auto;
        }
        .footer {
            position: fixed;
            bottom: -30px;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 8.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
    @stack('styles')
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 62%; vertical-align: middle;">
                <p class="brand-title">FUNERARIA CRISTO REY</p>
                <p class="brand-sub">Servicios Exequiales Integrales • Calle Blanco (Sector Hospital), Temuco, Región de La Araucanía</p>
                <p class="brand-sub">Atención 24/7 • Convenios IPS, AFP, DIPRECA, CAPREDENA y Sindicatos</p>
            </td>
            <td style="width: 38%; text-align: right; vertical-align: middle;">
                <span class="doc-badge">@yield('tipo_documento')</span>
                <div class="folio-text">@yield('folio')</div>
                <div style="font-size: 9px; color: #475569;">Emisión: {{ now()->format('d/m/Y H:i') }} hrs</div>
            </td>
        </tr>
    </table>

    @yield('contenido')

    <div class="footer">
        Funeraria Cristo Rey — Documento oficial generado electrónicamente • Código de verificación: {{ strtoupper(substr(md5(url()->current() . date('Ymd')), 0, 12)) }}
    </div>
</body>
</html>