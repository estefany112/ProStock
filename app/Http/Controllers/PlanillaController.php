<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Planilla;
use App\Models\Employee;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\HoraExtra;
use App\Models\Anticipo;
use App\Models\EmpresaConfig;

class PlanillaController extends Controller
{
    public function index()
    {
        abort_unless(
            auth()->user()->hasPermission('planillas.view'),
            403
        );

        $planillas = Planilla::orderBy('fecha_inicio', 'desc')->get();
        return view('planillas.index', compact('planillas'));
    }

   
    public function reportes(Request $request)
    {
        abort_unless(
            auth()->user()->hasPermission('planillas.view'),
            403
        );
        $filtros = $request->validate([
            'anio' => 'nullable|integer|min:2000|max:2100',
            'mes' => 'nullable|integer|min:1|max:12',
            'periodo' => 'nullable|in:mensual,primera_quincena,segunda_quincena',
        ]);

        $anio = $filtros['anio'] ?? now()->year;
        $mes = $filtros['mes'] ?? now()->month;
        $periodo = $filtros['periodo'] ?? 'mensual';

        $primeraInicio = Carbon::create($anio, $mes, 1)->startOfDay();
        $primeraFin = $primeraInicio->copy()->day(15)->endOfDay();

        $segundaInicio = $primeraInicio->copy()->day(16)->startOfDay();
        $segundaFin = $primeraInicio->copy()->endOfMonth()->endOfDay();

        $primeraPlanilla = Planilla::whereDate('fecha_inicio', $primeraInicio)
            ->first();

        $segundaPlanilla = Planilla::whereDate('fecha_inicio', $segundaInicio)
            ->first();

        $planillas = collect();

        if ($periodo === 'primera_quincena') {
            if ($primeraPlanilla) {
                $planillas->push($primeraPlanilla);
            }
        } elseif ($periodo === 'segunda_quincena') {
            if ($segundaPlanilla) {
                $planillas->push($segundaPlanilla);
            }
        } else {
            if ($primeraPlanilla) {
                $planillas->push($primeraPlanilla);
            }

            if ($segundaPlanilla) {
                $planillas->push($segundaPlanilla);
            }
        }

        $periodoCompleto = $primeraPlanilla
            && $segundaPlanilla
            && $primeraPlanilla->estado === 'cerrada'
            && $segundaPlanilla->estado === 'cerrada';

        $reporteDisponible = false;

        if ($periodo === 'mensual') {
            $reporteDisponible = $periodoCompleto;
        } elseif ($periodo === 'primera_quincena') {
            $reporteDisponible = $primeraPlanilla
                && $primeraPlanilla->estado === 'cerrada';
        } else {
            $reporteDisponible = $segundaPlanilla
                && $segundaPlanilla->estado === 'cerrada';
        }

        return view('planillas.reportes', compact(
            'anio',
            'mes',
            'periodo',
            'primeraPlanilla',
            'segundaPlanilla',
            'planillas',
            'periodoCompleto',
            'reporteDisponible'
        ));
    }

    public function generarReportePdf(Request $request)
    {
        abort_unless(
            auth()->user()->hasPermission('planillas.view'),
            403
        );

        // 1. Validar filtros
        $filtros = $request->validate([
            'anio' => 'required|integer|min:2000|max:2100',
            'mes' => 'required|integer|min:1|max:12',
            'periodo' => 'required|in:mensual,primera_quincena,segunda_quincena',
        ]);

        $anio = $filtros['anio'];
        $mes = $filtros['mes'];
        $periodo = $filtros['periodo'];

        // 2. Identificar las dos quincenas
        $fechaBase = Carbon::create($anio, $mes, 1)->startOfDay();

        $primeraInicio = $fechaBase->copy();
        $segundaInicio = $fechaBase->copy()->day(16);

        $primeraPlanilla = Planilla::whereDate(
            'fecha_inicio',
            $primeraInicio->toDateString()
        )->first();

        $segundaPlanilla = Planilla::whereDate(
            'fecha_inicio',
            $segundaInicio->toDateString()
        )->first();

        // 3. Validar disponibilidad de las planillas
        if ($periodo === 'mensual') {

            if (
                !$primeraPlanilla ||
                !$segundaPlanilla ||
                $primeraPlanilla->estado !== 'cerrada' ||
                $segundaPlanilla->estado !== 'cerrada'
            ) {
                return back()->with(
                    'error',
                    'No se puede generar el reporte mensual. Ambas quincenas deben estar cerradas.'
                );
            }

            $planillas = collect([
                $primeraPlanilla,
                $segundaPlanilla
            ]);

        } elseif ($periodo === 'primera_quincena') {

            if (!$primeraPlanilla || $primeraPlanilla->estado !== 'cerrada') {
                return back()->with(
                    'error',
                    'La primera quincena no existe o todavía está abierta.'
                );
            }

            $planillas = collect([$primeraPlanilla]);

        } else {

            if (!$segundaPlanilla || $segundaPlanilla->estado !== 'cerrada') {
                return back()->with(
                    'error',
                    'La segunda quincena no existe o todavía está abierta.'
                );
            }

            $planillas = collect([$segundaPlanilla]);
        }

        // 4. Obtener configuración de empresa
        $empresa = EmpresaConfig::find(1);

        if (!$empresa) {
            return back()->with(
                'error',
                'No se encontró la configuración de la empresa.'
            );
        }

        // 5. Obtener empleados de las planillas seleccionadas
        $empleadosReporte = collect();

        foreach ($planillas as $planilla) {

            $planilla->load('employees');

            if ($planilla->employees->isEmpty()) {
                return back()->with(
                    'error',
                    'Una de las planillas seleccionadas no tiene empleados registrados.'
                );
            }

            foreach ($planilla->employees as $empleado) {

                // Excluir empleado 13
                if ($empleado->id == 13) {
                    continue;
                }

                $idEmpleado = $empleado->id;

                // Crear registro si todavía no existe
                if (!$empleadosReporte->has($idEmpleado)) {

                    $empleadosReporte->put($idEmpleado, [
                        'employee_id' => $idEmpleado,
                        'dpi' => $empleado->dpi ?? '',
                        'nombre' => $empleado->name,
                        'salario' => 0,
                        'horas_extras' => 0,
                        'bonificacion' => 0,
                        'igss' => 0,
                        'isr' => 0,
                        'otros' => 0,
                        'total' => 0,
                    ]);
                }

                // 6. Sumar valores históricos de cada quincena
                $registro = $empleadosReporte->get($idEmpleado);

                $registro['salario'] += (float) ($empleado->pivot->salary_base_quincenal ?? 0);

                $registro['horas_extras'] += (float) ($empleado->pivot->horas_extras ?? 0);

                $registro['bonificacion'] += (float) ($empleado->pivot->bonificacion ?? 0);

                $registro['igss'] += (float) ($empleado->pivot->igss ?? 0);

                $registro['isr'] += (float) ($empleado->pivot->isr ?? 0);

                $registro['otros'] += (float) ($empleado->pivot->otros_descuentos ?? 0);

                // 7. Calcular total sin anticipos
                $registro['total'] =
                    $registro['salario']
                    + $registro['horas_extras']
                    + $registro['bonificacion']
                    - $registro['igss']
                    - $registro['isr']
                    - $registro['otros'];

                $empleadosReporte->put($idEmpleado, $registro);
            }
        }

        // 8. Ordenar empleados por nombre
        $empleadosReporte = $empleadosReporte
            ->sortBy('nombre')
            ->values();

        // 9. Calcular días del período
        $diasMes = $fechaBase->daysInMonth;

        if ($periodo === 'mensual') {

            $diasLaborados = $diasMes;
            $fechaDesde = $fechaBase->copy();
            $fechaHasta = $fechaBase->copy()->endOfMonth();

            $nombrePeriodo = 'Mensual';

        } elseif ($periodo === 'primera_quincena') {

            $diasLaborados = 15;
            $fechaDesde = Carbon::parse($primeraPlanilla->fecha_inicio);
            $fechaHasta = Carbon::parse($primeraPlanilla->fecha_fin);

            $nombrePeriodo = 'Primera quincena';

        } else {

            $diasLaborados = $diasMes - 15;
            $fechaDesde = Carbon::parse($segundaPlanilla->fecha_inicio);
            $fechaHasta = Carbon::parse($segundaPlanilla->fecha_fin);

            $nombrePeriodo = 'Segunda quincena';
        }

        // 10. Agregar días laborados a cada empleado
        $empleadosReporte = $empleadosReporte->map(function ($empleado) use ($diasLaborados) {
            $empleado['dias_laborados'] = $diasLaborados;

            return $empleado;
        });

        // 11. Calcular totales generales
        $totales = [
            'salario' => $empleadosReporte->sum('salario'),
            'horas_extras' => $empleadosReporte->sum('horas_extras'),
            'bonificacion' => $empleadosReporte->sum('bonificacion'),
            'igss' => $empleadosReporte->sum('igss'),
            'isr' => $empleadosReporte->sum('isr'),
            'otros' => $empleadosReporte->sum('otros'),
            'total' => $empleadosReporte->sum('total'),
        ];

        // 12. Preparar encabezado
        $periodoDesde = $fechaDesde->format('d/m/Y');
        $periodoHasta = $fechaHasta->format('d/m/Y');

        $mesNombre = $fechaBase->locale('es')->translatedFormat('F');

        // 13. Generar PDF
        $pdf = Pdf::loadView('planillas.reporte_pdf', compact(
            'empresa',
            'empleadosReporte',
            'totales',
            'anio',
            'mes',
            'mesNombre',
            'periodo',
            'nombrePeriodo',
            'diasLaborados',
            'periodoDesde',
            'periodoHasta'
        ))->setPaper('letter', 'landscape');

        // 14. Descargar documento
        $nombreArchivo = "Reporte_Planilla_{$mesNombre}_{$anio}.pdf";

        return $pdf->download($nombreArchivo);
    }

   public function store(Request $request)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.create'),
        403
    );

    $request->validate([
        'fecha_inicio' => 'required|date',
        'fecha_fin' => 'required|date|after:fecha_inicio',
    ]);

    // Verificar si existe planilla abierta
    $planillaAbierta = Planilla::where('estado', 'abierta')->exists();

    if ($planillaAbierta) {
        return back()->with('error', 'Debe cerrar la planilla abierta antes de crear una nueva.');
    }

    // Verificar que no exista solapamiento de fechas
    $existe = Planilla::where(function ($query) use ($request) {
        $query->where('fecha_inicio', '<=', $request->fecha_fin)
              ->where('fecha_fin', '>=', $request->fecha_inicio);
    })->exists();

    if ($existe) {
        return back()->with('error', 'Ya existe una planilla en ese rango de fechas.');
    }

    // Crear planilla
    $planilla = Planilla::create([
        'fecha_inicio' => $request->fecha_inicio,
        'fecha_fin' => $request->fecha_fin,
        'estado' => 'abierta'
    ]);

    $this->generarPlanilla($planilla);

    return redirect()->route('planillas.index')
                    ->with('success', 'Planilla generada correctamente');
}


private function generarPlanilla($planilla)
{
    if ($planilla->employees()->count() > 0) {
        return;
    }

    $inicio = Carbon::parse($planilla->fecha_inicio);
    $fin = Carbon::parse($planilla->fecha_fin);

    $empleados = Employee::activosEnRango($inicio, $fin)
    ->where('id', '!=', 13)
    ->get();
    $ultimoCorrelativo = DB::table('planilla_detalles')->lockForUpdate()->max('correlativo') ?? 0;
    $correlativo = $ultimoCorrelativo+1;

    foreach($empleados as $empleado){

        $salario = $empleado->salaryHistories()
            ->where(function($q) use ($fin){
                $q->whereNull('fecha_fin')
                ->orWhere('fecha_fin', '>=', $fin);
            })
            ->latest('id') 
            ->first();

        $salarioQuincenal = $salario
            ? $salario->salary / 2
            : $empleado->salary / 2;
        $bonificacion = 125;
        $igss = $salarioQuincenal * 0.0483;

        $horasExtras = HoraExtra::where('empleado_id', $empleado->id)
            ->whereBetween('fecha', [$inicio, $fin])
            ->sum('total');

        $liquido = ($salarioQuincenal + $bonificacion + $horasExtras) - $igss;

        $planilla->employees()->attach($empleado->id,[
            'correlativo' => $correlativo,
            'salary_base_quincenal'=>$salarioQuincenal,
            'bonificacion'=>$bonificacion,
            'horas_extras'=>$horasExtras,
            'igss'=>$igss,
            'isr'=>0,
            'otros_descuentos'=>0,
            'liquido_recibir'=>$liquido
        ]);

        $correlativo++;
    }

    // Copiar datos de la anterior planilla
    $this->copiarDatosAnterior($planilla->id);
}

public function cerrar($id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planilla = Planilla::findOrFail($id);

    if ($planilla->estado == 'cerrada') {
        return back()->with('error', 'La planilla ya está cerrada');
    }

    $planilla->estado = 'cerrada';
    $planilla->save();

    return back()->with('success', 'Planilla cerrada correctamente');
}

public function show($id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.view'),
        403
    );

    $planilla = Planilla::with('employees')->findOrFail($id);

    $inicio = \Carbon\Carbon::parse($planilla->fecha_inicio);
    $fin    = \Carbon\Carbon::parse($planilla->fecha_fin);

    // Empleados activos
    $empleados = $planilla->employees->where('id', '!=', 13);

    foreach ($empleados as $empleado) {

        // Buscar si ya existe en la planilla (sin query extra)
        $detalle = $planilla->employees()
            ->where('employee_id', $empleado->id)
            ->first();

        if (!$detalle) {
            continue; // evita errores si no existe
        }

        // desde la BD (pivot)
        $salario      = $detalle->pivot->salary_base_quincenal ?? 0;
        $bonificacion = $detalle->pivot->bonificacion ?? 0;
        $horasExtras  = $detalle->pivot->horas_extras ?? 0;
        $igss         = $detalle->pivot->igss ?? 0;
        $isr          = $detalle->pivot->isr ?? 0;
        $otros        = $detalle->pivot->otros_descuentos ?? 0;

        $anticipos = \App\Models\Anticipo::where('employee_id', $empleado->id)
                    ->whereBetween('fecha', [$inicio, $fin])
                    ->where('estado', 'pendiente')
                    ->sum('monto');
        $liquido = ($salario + $bonificacion + $horasExtras)
                    - ($igss + $isr + $otros + $anticipos);

        $usuarioPago = $detalle->pivot->usuario_pago_id
        ? \App\Models\User::find($detalle->pivot->usuario_pago_id)
        : null;

        // SOLO PARA VISTA
        $empleado->calc = (object)[
            'salario' => $salario,
            'bonificacion' => $bonificacion,
            'horas_extras' => $horasExtras,
            'igss' => $igss,
            'isr' => $isr, 
            'anticipos' => $anticipos,
            'liquido' => $liquido,
            'usuario_pago' => $usuarioPago,
        ];
    }

    $siguiente = Planilla::where('fecha_inicio', '>', $planilla->fecha_inicio)
    ->orderBy('fecha_inicio', 'asc')
    ->first();

    return view('planillas.show', compact('planilla','empleados','siguiente'));
}

public function boleta($planillaId, $empleadoId)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.view'),
        403
    );

    $planilla = Planilla::with('employees')->findOrFail($planillaId);

    $empleado = $planilla->employees()
        ->where('employee_id', $empleadoId)
        ->firstOrFail();

    $inicio = Carbon::parse($planilla->fecha_inicio);
    $fin    = Carbon::parse($planilla->fecha_fin);
    $horasExtrasTotal = HoraExtra::where('empleado_id', $empleadoId)
    ->whereBetween('fecha', [$inicio, $fin])
    ->sum('total');
    $horasCantidad = HoraExtra::where('empleado_id', $empleadoId)
    ->whereBetween('fecha', [$inicio, $fin])
    ->sum('horas');

    $pdf = Pdf::loadView(
        'planillas.boleta',
        compact(
            'planilla',
            'empleado',
            'horasCantidad',
            'horasExtrasTotal', 
        )
    )->setPaper('letter', 'portrait');


    // Detectar tipo de período
    if ($inicio->day == 1 && $fin->day == 15) {
        $tipoPeriodo = 'Quincena';
    } elseif ($inicio->day == 16) {
        $tipoPeriodo = 'FinDeMes';
    } else {
        $tipoPeriodo = 'Periodo';
    }

    // Formato MesAño
    $mesAnio = $inicio->translatedFormat('M Y'); 
    // Ej: Feb 2026

    $nombreEmpleado = str_replace(' ', '', $empleado->name);

    return $pdf->download(
        "Boleta_{$nombreEmpleado}_{$tipoPeriodo}_{$mesAnio}.pdf"
    );
}

public function editarIsr($id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planilla = Planilla::with('employees')->findOrFail($id);

    if ($planilla->estado === 'cerrada') {
        return back()->with('error', 'La planilla está cerrada.');
    }

    return view('planillas.editar_isr', compact('planilla'));
}

public function guardarIsr(Request $request, $id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planilla = Planilla::with('employees')->findOrFail($id);

    foreach ($request->isr as $empleadoId => $isr) {

        $detalle = $planilla->employees()
            ->where('employee_id', $empleadoId)
            ->first();

        $salario = $detalle->pivot->salary_base_quincenal;
        $bonificacion = $detalle->pivot->bonificacion;
        $igss = $detalle->pivot->igss;
        $otros = $detalle->pivot->otros_descuentos;
        $horasExtras = $detalle->pivot->horas_extras;

        $liquido = ($salario + $bonificacion + $horasExtras)
                    - ($igss + $otros + $isr);

        $planilla->employees()->updateExistingPivot($empleadoId, [
            'isr' => $isr,
            'liquido_recibir' => $liquido
        ]);
    }

    return redirect()->route('planillas.show', $planilla->id)
            ->with('success', 'ISR actualizado correctamente.');
}

public function copiarDatosAnterior($id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planillaActual = Planilla::with('employees')->findOrFail($id);

    if ($planillaActual->estado === 'cerrada') {
        return back()->with('error','La planilla está cerrada');
    }

    $planillaAnterior = Planilla::where('estado', 'cerrada')
    ->where('id','<',$planillaActual->id)
    ->orderBy('id','desc')
    ->first();

    if(!$planillaAnterior){
        return back()->with('error','No existe planilla anterior');
    }

    $planillaAnterior->load('employees');

    foreach($planillaAnterior->employees as $empleadoAnterior){

        $detalleActual = $planillaActual->employees()
            ->where('employee_id',$empleadoAnterior->id)
            ->first();

        if($detalleActual){

            $planillaActual->employees()->updateExistingPivot(
                $empleadoAnterior->id,
                [
                    'isr' => $empleadoAnterior->pivot->isr,
                    'otros_descuentos' => $empleadoAnterior->pivot->otros_descuentos
                ]
            );
        }
    }

    return back()->with('success','Datos copiados de la planilla anterior');
}

public function previewBoleta($planillaId, $empleadoId)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.view'),
        403
    );

    $planilla = Planilla::findOrFail($planillaId);
    $empleado = $planilla->employees()
        ->where('employee_id', $empleadoId)
        ->firstOrFail();
    $inicio = Carbon::parse($planilla->fecha_inicio);
    $fin    = Carbon::parse($planilla->fecha_fin);
    $horasExtrasTotal = HoraExtra::where('empleado_id', $empleadoId)
    ->whereBetween('fecha', [$inicio, $fin])
    ->sum('total');
    $horasCantidad = HoraExtra::where('empleado_id', $empleadoId)
        ->whereBetween('fecha', [$inicio, $fin])
        ->sum('horas');

    return view('planillas.boleta_preview', compact('planilla', 'empleado', 'horasCantidad', 'horasExtrasTotal'));
}

    public function recalcular($id)
    {
        abort_unless(
            auth()->user()->hasPermission('planillas.edit'),
            403
        );

        $planilla = Planilla::with('employees')->findOrFail($id);

        if ($planilla->estado === 'cerrada') {
            return back()->with('error', 'No se puede recalcular una planilla cerrada');
        }

        $inicio = Carbon::parse($planilla->fecha_inicio);
        $fin = Carbon::parse($planilla->fecha_fin);

        foreach ($planilla->employees as $empleado) {

            $salario = $empleado->salaryHistories()
                ->where(function($q) use ($fin){
                    $q->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', $fin);
                })
                ->latest('id')
                ->first();

            $salarioQuincenal = $salario
                ? $salario->salary / 2
                : $empleado->salary / 2;

            $bonificacion = 125;
            $igss = $salarioQuincenal * 0.0483;
            $horasExtras = HoraExtra::where('empleado_id', $empleado->id)
                ->whereBetween('fecha', [$inicio, $fin])
                ->sum('total');

            $anticipos = Anticipo::where('employee_id', $empleado->id)
            ->whereBetween('fecha', [$inicio, $fin])
            ->where('estado', 'pendiente')
            ->sum('monto');

            // ACTUALIZA SIN BORRAR correlativo
            $liquido = ($salarioQuincenal + $bonificacion + $horasExtras)
            - ($igss + $empleado->pivot->isr + $empleado->pivot->otros_descuentos + $anticipos);

            $planilla->employees()->updateExistingPivot($empleado->id, [
                'salary_base_quincenal' => $salarioQuincenal,
                'bonificacion' => $bonificacion,
                'horas_extras' => $horasExtras,
                'igss' => $igss,
                'anticipos' => $anticipos,
                'liquido_recibir' => $liquido
            ]);
        }

        return back()->with('success', 'Planilla recalculada sin perder correlativos');
    }

    public function agregarfaltantes($id)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planilla = Planilla::with('employees')->findOrFail($id);

    if ($planilla->estado === 'cerrada') {
        return back()->with('error', 'La planilla está cerrada.');
    }

    $inicio = Carbon::parse($planilla->fecha_inicio);
    $fin = Carbon::parse($planilla->fecha_fin);

    // Último correlativo de esta planilla
    $correlativo = ($planilla->employees()->max('correlativo') ?? 0) + 1;

    // Empleados que deberían estar en la planilla
    $empleados = Employee::activosEnRango($inicio, $fin)
        ->where('id', '!=', 13)
        ->get();

    foreach ($empleados as $empleado) {

        // Si ya existe, continuar
        if ($planilla->employees()->where('employee_id', $empleado->id)->exists()) {
            continue;
        }

        $salario = $empleado->salaryHistories()
            ->where(function ($q) use ($fin) {
                $q->whereNull('fecha_fin')
                  ->orWhere('fecha_fin', '>=', $fin);
            })
            ->latest('id')
            ->first();

        $salarioQuincenal = $salario
            ? $salario->salary / 2
            : $empleado->salary / 2;

        $bonificacion = 125;
        $igss = $salarioQuincenal * 0.0483;

        $horasExtras = HoraExtra::where('empleado_id', $empleado->id)
            ->whereBetween('fecha', [$inicio, $fin])
            ->sum('total');

        $liquido = ($salarioQuincenal + $bonificacion + $horasExtras) - $igss;

        $planilla->employees()->attach($empleado->id, [
            'correlativo' => $correlativo,
            'salary_base_quincenal' => $salarioQuincenal,
            'bonificacion' => $bonificacion,
            'horas_extras' => $horasExtras,
            'igss' => $igss,
            'isr' => 0,
            'otros_descuentos' => 0,
            'liquido_recibir' => $liquido,
        ]);

        $correlativo++;
    }

    return back()->with('success', 'Nuevos empleados agregados correctamente.');
}

public function marcarPagado($planillaId, $empleadoId)
{
    abort_unless(
        auth()->user()->hasPermission('planillas.edit'),
        403
    );

    $planilla = Planilla::findOrFail($planillaId);

    // Buscar el detalle del empleado dentro de esta planilla
    $detalle = $planilla->employees()
        ->where('employee_id', $empleadoId)
        ->firstOrFail();
    

    // Evitar marcarlo nuevamente como pagado
    if ($detalle->pivot->estado_pago === 'pagado') {
        return back()->with('error', 'Este empleado ya aparece como pagado.');
    }

    // Registrar el pago
    $planilla->employees()->updateExistingPivot($empleadoId, [
        'estado_pago' => 'pagado',
        'fecha_pago' => now(),
        'usuario_pago_id' => \Illuminate\Support\Facades\Auth::id(),
    ]);

    return back()->with('success', 'Pago registrado correctamente.');
}

}