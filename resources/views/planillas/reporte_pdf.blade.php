@php
    $totalEmpleados = count($empleadosReporte);

    // Alto útil ajustado para compensar el membrete más grande y mantener todo en 1 hoja
    $alturaFila = $totalEmpleados > 0
        ? max(10, min(27, 352 / $totalEmpleados))
        : 22;

    if ($totalEmpleados <= 12) {
        $densidad = 'd-lg';
    } elseif ($totalEmpleados <= 18) {
        $densidad = 'd-md';
    } elseif ($totalEmpleados <= 24) {
        $densidad = 'd-sm';
    } elseif ($totalEmpleados <= 30) {
        $densidad = 'd-xs';
    } else {
        $densidad = 'd-xxs';
    }

    $totalIngresos = (float) ($totales['salario'] ?? 0)
        + (float) ($totales['horas_extras'] ?? 0)
        + (float) ($totales['bonificacion'] ?? 0);

    $totalDescuentos = (float) ($totales['igss'] ?? 0)
        + (float) ($totales['isr'] ?? 0)
        + (float) ($totales['otros'] ?? 0);
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Planilla</title>

    <style>
        @page {
            size: letter landscape;
            margin: 10px 16px 22px 16px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.5px;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }

        table {
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        tr {
            page-break-inside: avoid;
        }

        /* Pie fijo */
        .footer-fijo {
            position: fixed;
            bottom: -15px;
            left: 0;
            right: 0;
            height: 12px;
            border-top: 0.5px solid #000000;
            padding-top: 2px;
            font-size: 6px;
            color: #444444;
        }

        .footer-fijo table {
            width: 100%;
            margin: 0;
        }

        .footer-fijo td {
            border: none;
            padding: 0;
        }

        /* Membrete / Encabezado ampliado */
        table.membrete {
            width: 100%;
            margin: 0;
        }

        table.membrete td {
            border: none;
            padding: 5px 6px 5px 0;
            vertical-align: middle;
            text-align: center;
        }

        table.membrete .descripcion {
            font-size: 9px;
            font-weight: bold;
            line-height: 1.4;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        table.membrete .contacto {
            font-size: 9px;
            line-height: 1.4;
            text-align: right;
            padding-right: 5;
        }

        /* Línea divisoria con aire antes y después */
        .linea-doble {
            border-top: 2px solid hsl(0, 13%, 95%);
            border-bottom: 0.8px hsl(0, 13%, 95%);
            height: 5px;
            margin-top: 5px;
            margin-bottom: 50px;
        }

        /* Cabecera del reporte (Título + Ficha) */
        table.cabecera-reporte {
            width: 100%;
            margin-bottom: 20px;
        }

        table.cabecera-reporte > tbody > tr > td {
            border: none;
            padding: 15;
            vertical-align: middle;
        }

        .titulo-bloque .empresa {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 2px;
        }

        .titulo-bloque .reporte {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.8px;
            margin: 0;
        }

        table.ficha {
            width: 100%;
            border: 0.5px solid #000000;
        }

        table.ficha td {
            border: 0.5px solid #999999;
            padding: 2.5px 6px;
            text-align: left;
            vertical-align: top;
        }

        table.ficha .etiqueta {
            display: block;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.25px;
            color: #444444;
        }

        table.ficha .valor {
            font-size: 11px;
            font-weight: bold;
        }

        /* Tabla principal */
        table.planilla {
            width: 100%;
            border: 1px solid #000000;
            table-layout: fixed;
            margin: 0;
        }

        table.planilla thead {
            display: table-header-group;
        }

        table.planilla th {
            background-color: #e5e5e5;
            color: #000000;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 2.5px 2px;
            border: 0.5px solid #000000;
            text-align: center;
            vertical-align: middle;
        }

        table.planilla th.grupo {
            background-color: #cfcfcf;
            font-size: 10px;
            letter-spacing: 0.8px;
            padding: 2px;
        }

        table.planilla tbody td {
            border: 0.5px solid #888888;
            text-align: center;
            vertical-align: middle;
        }

        table.planilla td.nombre {
            text-align: left;
            padding-left: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        table.planilla td.numero {
            text-align: right;
            padding-right: 3px;
            white-space: nowrap;
        }

        table.planilla td.total-col {
            font-weight: bold;
            background-color: #f2f2f2;
        }

        table.planilla .borde-izq {
            border-left: 1px solid #000000;
        }

        /* Densidades */
        .d-lg table.planilla tbody td {
            padding: 3.5px 2px;
            font-size: 9px;
        }

        .d-md table.planilla tbody td {
            padding: 2.5px 2px;
            font-size: 9px;
        }

        .d-sm table.planilla tbody td {
            padding: 1.5px 2px;
            font-size: 9px;
        }

        .d-xs table.planilla tbody td {
            padding: 1px 1.5px;
            font-size: 9px;
        }

        .d-xxs table.planilla tbody td {
            padding: 0.5px 1.5px;
            font-size: 9px;
        }

        /* Totales */
        table.planilla tfoot {
            display: table-row-group;
        }

        table.planilla tfoot td {
            background-color: #e5e5e5;
            font-weight: bold;
            border: 0.5px solid #000000;
            border-top: 1.5px solid #000000;
            border-bottom: 1.5px solid #000000;
            padding: 3px 2px;
            font-size: 9px;
        }

        table.planilla tfoot td.etiqueta-total {
            text-align: right;
            padding-right: 6px;
            letter-spacing: 0.8px;
        }

        table.planilla tfoot td.total-col {
            background-color: #cfcfcf;
        }

        /* Pie de reporte: firmas + resumen */
        table.pie-reporte {
            width: 100%;
            margin-top: 40px;
        }

        table.pie-reporte > tbody > tr > td {
            border: none;
            vertical-align: bottom;
            padding: 0;
        }

        .firma {
            border-top: 0.8px solid #000000;
            padding-top: 10px;
            text-align: center;
        }

        .nombre-firma {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .cargo {
            font-size: 10px;
            color: #444444;
        }

        table.resumen {
            width: 100%;
            border: 0.8px solid #000000;
        }

        table.resumen th {
            background-color: #e5e5e5;
            font-size: 10px;
            text-transform: uppercase;
            padding: 2.5px 6px;
            text-align: left;
            border: 0.5px solid #000000;
        }

        table.resumen td {
            font-size: 10px;
            padding: 2.5px 6px;
            border: 0.5px solid #999999;
        }

        table.resumen td.monto {
            text-align: right;
            font-weight: bold;
            white-space: nowrap;
        }

        table.resumen tr.final td {
            background-color: #cfcfcf;
            font-weight: bold;
            font-size: 10px;
            border-top: 1px solid #000000;
        }
    </style>
</head>

<body class="{{ $densidad }}">

    <div class="footer-fijo">
        <table>
            <tr>
                <td style="text-align: left;">
                    Documento generado por el sistema de planillas
                </td>
                <td style="text-align: right;">
                    Fecha de emisión: {{ now()->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("Helvetica", "normal");
            $pdf->page_text(
                $pdf->get_width() / 2 - 25,
                $pdf->get_height() - 18,
                "Página {PAGE_NUM} de {PAGE_COUNT}",
                $font,
                6,
                array(0.27, 0.27, 0.27)
            );
        }
    </script>

    <table class="membrete">
        <tr>
            <td style="width: 20%;">
                @if(file_exists(public_path('images/logo.jpg')))
                    <img src="{{ public_path('images/logo.jpg') }}" style="width: 98px;">
                @endif
            </td>

            <td style="width: 45%;" class="descripcion">
                Mantenimiento eléctrico
                <br>
                Refrigeración y A/C comercial e industrial
                <br>
                Proyectos de electrificación
                <br>
                Estructuras metálicas y remodelaciones
            </td>

            <td style="width: 35%;" class="contacto">
                {{ $empresa->direccion }}
                <br>
                <strong>Teléfonos:</strong> {{ $empresa->telefono }}
                <br>
                <strong>Correo:</strong> {{ $empresa->correo }}
            </td>
        </tr>
    </table>

    <div class="linea-doble"></div>

    <table class="cabecera-reporte">
        <tr>
            <td style="width: 34%;" class="titulo-bloque">
                <p class="empresa">{{ $empresa->nombre }}</p>
                <p class="reporte">REPORTE DE PLANILLA</p>
            </td>

            <td style="width: 66%;">
                <table class="ficha">
                    <tr>
                        <td style="width: 34%;">
                            <span class="etiqueta">Período</span>
                            <span class="valor">{{ $nombrePeriodo }}</span>
                        </td>
                        <td style="width: 22%;">
                            <span class="etiqueta">Fecha inicial</span>
                            <span class="valor">{{ $periodoDesde }}</span>
                        </td>
                        <td style="width: 22%;">
                            <span class="etiqueta">Fecha final</span>
                            <span class="valor">{{ $periodoHasta }}</span>
                        </td>
                        <td style="width: 22%;">
                            <span class="etiqueta">No. de empleados</span>
                            <span class="valor">{{ $totalEmpleados }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="planilla">
        <thead>
            <tr>
                <th rowspan="2" style="width: 4%;">No.</th>
                <th rowspan="2" style="width: 11%;">DPI</th>
                <th rowspan="2" style="width: 21%;">Nombres y apellidos</th>
                <th rowspan="2" style="width: 6%;">Días lab.</th>
                <th colspan="3" class="grupo borde-izq">Ingresos</th>
                <th colspan="3" class="grupo borde-izq">Descuentos</th>
                <th rowspan="2" class="borde-izq">Total</th>
            </tr>
            <tr>
                <th class="borde-izq">Sueldo</th>
                <th>Bonificación por producción</th>
                <th>Bonificación</th>
                <th class="borde-izq">IGSS</th>
                <th>ISR</th>
                <th>Otros</th>
            </tr>
        </thead>

        <tbody>
            @foreach($empleadosReporte as $index => $empleado)
                <tr style="height: {{ $alturaFila }}px;">
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $empleado['dpi'] }}</td>
                    <td class="nombre">{{ $empleado['nombre'] }}</td>
                    <td>{{ $empleado['dias_laborados'] }}</td>
                    <td class="numero borde-izq">Q {{ number_format((float) $empleado['salario'], 2, '.', ',') }}</td>
                    <td class="numero">Q {{ number_format((float) $empleado['horas_extras'], 2, '.', ',') }}</td>
                    <td class="numero">Q {{ number_format((float) $empleado['bonificacion'], 2, '.', ',') }}</td>
                    <td class="numero borde-izq">Q {{ number_format((float) $empleado['igss'], 2, '.', ',') }}</td>
                    <td class="numero">Q {{ number_format((float) $empleado['isr'], 2, '.', ',') }}</td>
                    <td class="numero">Q {{ number_format((float) $empleado['otros'], 2, '.', ',') }}</td>
                    <td class="numero total-col borde-izq">Q {{ number_format((float) $empleado['total'], 2, '.', ',') }}</td>
                </tr>
            @endforeach
        </tbody>

        <tfoot>
            <tr>
                <td colspan="4" class="etiqueta-total">TOTALES</td>
                <td class="numero borde-izq">Q {{ number_format((float) $totales['salario'], 2, '.', ',') }}</td>
                <td class="numero">Q {{ number_format((float) $totales['horas_extras'], 2, '.', ',') }}</td>
                <td class="numero">Q {{ number_format((float) $totales['bonificacion'], 2, '.', ',') }}</td>
                <td class="numero borde-izq">Q {{ number_format((float) $totales['igss'], 2, '.', ',') }}</td>
                <td class="numero">Q {{ number_format((float) $totales['isr'], 2, '.', ',') }}</td>
                <td class="numero">Q {{ number_format((float) $totales['otros'], 2, '.', ',') }}</td>
                <td class="numero total-col borde-izq">Q {{ number_format((float) $totales['total'], 2, '.', ',') }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="pie-reporte">
        <tr>
            <td style="width: 24%; padding-right: 25px;">
                <div class="firma">
                    <div class="nombre-firma">{{ $empresa->propietario }}</div>
                    <div class="cargo">Propietario</div>
                </div>
            </td>

            <td style="width: 24%; padding-right: 25px;">
                <div class="firma">
                    <div class="nombre-firma">{{ $empresa->contador }}</div>
                    <div class="cargo">Contador</div>
                </div>
            </td>

            <td style="width: 12%;"></td>

            <td style="width: 40%;">
                <table class="resumen">
                    <tr>
                        <th colspan="2">Resumen de la planilla</th>
                    </tr>
                    <tr>
                        <td>Total ingresos</td>
                        <td class="monto">Q {{ number_format($totalIngresos, 2, '.', ',') }}</td>
                    </tr>
                    <tr>
                        <td>Total descuentos</td>
                        <td class="monto">Q {{ number_format($totalDescuentos, 2, '.', ',') }}</td>
                    </tr>
                    <tr class="final">
                        <td>Total a pagar</td>
                        <td class="monto">Q {{ number_format((float) $totales['total'], 2, '.', ',') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</body>
</html>