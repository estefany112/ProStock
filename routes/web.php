<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\EntradaController;
use App\Http\Controllers\SalidaController;
use App\Http\Controllers\FilaController;
use App\Http\Controllers\ColumnaController;
use App\Http\Controllers\NivelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PettyCashController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PlanillaController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\HoraExtraController;
use App\Http\Controllers\AnticipoController;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Entrada;
use App\Models\Salida;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\EmpresaConfigController;
use App\Http\Controllers\EmployeeMovementController;
use App\Http\Controllers\ReporteProductoController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\VehicleTripController;
use App\Http\Controllers\EmployeeLicenseController;

// PÁGINA PRINCIPAL
Route::get('/', function () { return view('welcome'); });

// DASHBOARD - SOLO PARA PERSONA AUTENTICADAS
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified', 'system.access'])->name('dashboard');

// RUTA PUBLICA - CREAR SOLICITUD
Route::get('/solicitudes/create', [SolicitudController::class, 'create'])->name('solicitudes.create');

Route::post('/solicitudes', [SolicitudController::class, 'store'])->name('solicitudes.store');

// RUTA PUBLICA - VER VIAJES DE VEHÍCULOS OPERATIVOS
Route::get('/operativo/vehiculos/viajes', [VehicleTripController::class, 'operationalIndex'])
    ->name('vehicle-trips.operational.index');

// RUTA PUBLICA - CREAR SALIDA DE VEHÍCULO OPERATIVO
Route::get('/operativo/vehiculos/salidas/create', [VehicleTripController::class, 'createOperationalDeparture'])
    ->name('vehicle-trips.operational.departure.create');

// RUTA PUBLICA - REGISTRAR SALIDA DE VEHÍCULO OPERATIVO
Route::post('/operativo/vehiculos/salidas', [VehicleTripController::class, 'storeDeparture'])
    ->name('vehicle-trips.operational.departure.store');

// RUTA PUBLICA - CREAR RETORNO DE VEHÍCULO OPERATIVO
Route::get('/operativo/vehiculos/viajes/{trip}/retorno',
[VehicleTripController::class, 'createOperationalReturn']
    )->name('vehicle-trips.operational.return.create');

// RUTA PUBLICA - REGISTRAR RETORNO DE VEHÍCULO OPERATIVO
Route::put('/operativo/vehiculos/viajes/{trip}/retorno',
[VehicleTripController::class, 'storeOperationalReturn']
    )->name('vehicle-trips.operational.return.store');

// RUTAS PROTEGIDAS
Route::middleware(['auth', 'system.access'])->group(function () {

    // PERFIL DE USUARIO
    Route::get('/profile',  [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // BUSCADOR EN ENTRADAS Y SALIDAS
    Route::get('/productos/buscar', [ProductoController::class, 'buscar'])->name('productos.buscar');

    // MÓDULOS DE SISTEMA
    Route::resource('productos', ProductoController::class);
    Route::resource('entradas', EntradaController::class);
    Route::resource('salidas', SalidaController::class);
    Route::resource('categorias', CategoriaController::class);
    Route::resource('filas', FilaController::class);
    Route::resource('columnas', ColumnaController::class);
    Route::resource('niveles', NivelController::class);
    
    // MÓDULO DE CLIENTES
    Route::get('/clientes', [ClienteController::class, 'index'])
        ->name('clientes.index')
        ->middleware('permission:clientes.view');

    Route::get('/clientes/create', [ClienteController::class, 'create'])
        ->name('clientes.create')
        ->middleware('permission:clientes.create');

    Route::post('/clientes', [ClienteController::class, 'store'])
        ->name('clientes.store')
        ->middleware('permission:clientes.create');

    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])
        ->name('clientes.show')
        ->middleware('permission:clientes.view');

    Route::get('/clientes/{cliente}/edit', [ClienteController::class, 'edit'])
        ->name('clientes.edit')
        ->middleware('permission:clientes.edit');

    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])
        ->name('clientes.update')
        ->middleware('permission:clientes.edit');

    Route::patch('/clientes/{cliente}', [ClienteController::class, 'update'])
        ->middleware('permission:clientes.edit');

    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])
        ->name('clientes.destroy')
        ->middleware('permission:clientes.delete');

    // MÓDULO DE ADMIN
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users');
    Route::post('/admin/users/{user}/roles', [UserController::class, 'updateRole'])->name('admin.users.roles')->middleware('permission:assign_roles');

    // MÓDULO DE PRODUCTOS
    Route::resource('productos', ProductoController::class)->middleware('permission:view_products');
    Route::get('/reportes/productos', [ReporteProductoController::class, 'index'])->name('reportes.productos');

    // MÓDULO DE ENTRADAS
    Route::resource('entradas', EntradaController::class)->middleware('permission:view_entries');

    // MÓDULO DE SALIDAS
    Route::resource('salidas', SalidaController::class)->middleware('permission:view_exits');

    // MÓDULO DE REPORTES DE PRODUCTOS EXCELL
    Route::get('/reportes/productos/excel', [ReporteProductoController::class,'excel'])->name('reportes.productos.excel');

    // MÓDULO DE CAJA CHICA
    Route::get('/caja', [PettyCashController::class, 'index'])->name('caja.index')->middleware('permission:caja.view');
    Route::post('/caja/open', [PettyCashController::class, 'open'])->middleware('permission:caja.open');
    Route::post('/caja/close', [PettyCashController::class, 'close'])->name('caja.close')->middleware('permission:caja.close');
    Route::post('/caja/movement', [PettyCashController::class, 'storeMovement'])->middleware('permission:caja.move');
    Route::get('/caja/history', [PettyCashController::class, 'history'])->name('caja.history')->middleware('permission:caja.report');
    Route::get('/petty-cash/report', [PettyCashController::class,'generateReport'])->name('caja.report.pdf');
    Route::post('/caja/report/send', [PettyCashController::class, 'sendReport'])->name('caja.report.send');

    // MÓDULO DE EMPLEADOS
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/status', [EmployeeController::class, 'status'])
    ->name('employees.status');
    Route::prefix('employees/{employee}')->name('employee.')->group(function () {
    Route::get('movements',[EmployeeMovementController::class, 'index'])->name('movements.index');
    Route::get('movements/create',[EmployeeMovementController::class, 'create'])->name('movements.create');
    Route::post('movements',[EmployeeMovementController::class, 'store'])->name('movements.store');
    });
    Route::get('/employees/inactive', [EmployeeController::class, 'inactive'])
    ->name('employees.inactive');
    // MÓDULO DE LICENCIAS DE EMPLEADOS
    Route::prefix('employees/{employee}/license')
    ->name('employees.license.')
    ->group(function () {

        // Formulario para registrar o administrar la licencia
        Route::get('/', [EmployeeLicenseController::class, 'edit'])
            ->name('edit');

        // Guardar una nueva licencia
        Route::post('/', [EmployeeLicenseController::class, 'store'])
            ->name('store');

        // Actualizar una licencia existente
        Route::put('/{license}', [EmployeeLicenseController::class, 'update'])
            ->name('update');
    });
    
    // MÓDULO PLANILLAS
    Route::get('/planillas', [PlanillaController::class, 'index'])->name('planillas.index');
    Route::post('/planillas', [PlanillaController::class, 'store'])->name('planillas.store');
    Route::get('/planillas/reportes', [PlanillaController::class, 'reportes'])->name('planillas.reportes');
    Route::get('/planillas/reportes/pdf', [PlanillaController::class, 'generarReportePdf'])->name('planillas.reportes.pdf');
    Route::get('/planillas/{id}', [PlanillaController::class, 'show'])->name('planillas.show');
    Route::post('/planillas/{id}/cerrar', [PlanillaController::class, 'cerrar'])->name('planillas.cerrar');
    Route::get('/planillas/{planilla}/boleta/{empleado}',[PlanillaController::class, 'boleta'])->name('planillas.boleta');
    Route::get('/planillas/{planilla}/isr', [PlanillaController::class, 'editarIsr'])->name('planillas.editarIsr');
    Route::post('/planillas/{planilla}/isr/guardar', [PlanillaController::class, 'guardarIsr'])->name('planillas.guardarIsr');
    Route::post('/planillas/copiar-anterior/{id}', [PlanillaController::class,'copiarDatosAnterior'])->name('planillas.copiarAnterior');
    Route::get('/planillas/{planilla}/boleta/{empleado}/preview', [PlanillaController::class, 'previewBoleta'])->name('planillas.boleta.preview');
    Route::post('/planillas/{id}/recalcular', [PlanillaController::class, 'recalcular'])->name('planillas.recalcular');
    Route::post('/planillas/{id}/agregar-faltantes', [PlanillaController::class, 'agregarFaltantes'])->name('planillas.agregarFaltantes');
    Route::post('/planillas/{planilla}/empleado/{empleado}/pagar',[PlanillaController::class, 'marcarPagado'])->name('planillas.marcarPagado');

    // MÓDULO DE HORAS EXTRAS
    Route::get('/horas-extras/quincena', [HoraExtraController::class, 'formQuincena'])->name('horas-extras.quincena');
    Route::post('/horas-extras/guardar', [HoraExtraController::class, 'storeQuincena'])->name('horas-extras.guardar');
    Route::get('/horas-extras/historial', [HoraExtraController::class, 'historial'])->name('horas-extras.historial');
    Route::get('/horas-extras/detalle/{empleado}/{inicio}/{fin}', [HoraExtraController::class, 'detalle'])->name('horas-extras.detalle');
    Route::get('/horas-extras/{id}/edit', [HoraExtraController::class, 'edit'])->name('horas-extras.edit');
    Route::put('/horas-extras/{id}', [HoraExtraController::class, 'update'])->name('horas-extras.update');

    // ANTICIPOS EN PLANILLAS
    Route::get('/anticipos/quincena', [AnticipoController::class, 'formQuincena'])->name('anticipos.quincena');
    Route::post('/anticipos/guardar', [AnticipoController::class, 'storeQuincena'])->name('anticipos.guardar');
    Route::get('/anticipos/historial', [AnticipoController::class, 'historial'])->name('anticipos.historial');
    Route::get('/anticipos/detalle/{empleado}/{inicio}/{fin}', [AnticipoController::class, 'detalle'])->name('anticipos.detalle');

    // MÓDULO DE COTIZACIONES

    // CONSULTAR
    Route::get('/cotizaciones', [CotizacionController::class, 'index'])
        ->name('cotizaciones.index')
        ->middleware('permission:cotizaciones.view');

    // CREAR
    Route::get('/cotizaciones/create', [CotizacionController::class, 'create'])
        ->name('cotizaciones.create')
        ->middleware('permission:cotizaciones.create');

    // VER DETALLE
    Route::get('/cotizaciones/{cotizacion}', [CotizacionController::class, 'show'])
        ->name('cotizaciones.show')
        ->middleware('permission:cotizaciones.view');

    // GUARDAR
    Route::post('/cotizaciones', [CotizacionController::class, 'store'])
        ->name('cotizaciones.store')
        ->middleware('permission:cotizaciones.create');

    // EDITAR
    Route::get('/cotizaciones/{cotizacion}/edit', [CotizacionController::class, 'edit'])
        ->name('cotizaciones.edit')
        ->middleware('permission:cotizaciones.edit');

    // ACTUALIZAR
    Route::put('/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])
        ->name('cotizaciones.update')
        ->middleware('permission:cotizaciones.edit');

    // ELIMINAR
    Route::delete('/cotizaciones/{cotizacion}', [CotizacionController::class, 'destroy'])
        ->name('cotizaciones.destroy')
        ->middleware('permission:cotizaciones.delete');

    // CONGELAR
    Route::post('/cotizaciones/{cotizacion}/congelar', [CotizacionController::class, 'congelar'])
        ->name('cotizaciones.congelar')
        ->middleware('permission:cotizaciones.freeze');

    // GENERAR PDF
    Route::get('/cotizaciones/{cotizacion}/pdf', [CotizacionController::class, 'pdf'])
        ->name('cotizaciones.pdf')
        ->middleware('permission:cotizaciones.pdf');


   // MÓDULO DE VEHÍCULOS
    Route::get('/vehiculos', [VehiculoController::class, 'index'])
    ->middleware('permission:view_vehicles')
    ->name('vehiculos.index');
    Route::get('/vehiculos/create', [VehiculoController::class, 'create'])
    ->middleware('permission:create_vehicles')
    ->name('vehiculos.create');
    Route::post('/vehiculos', [VehiculoController::class, 'store'])
        ->middleware('permission:create_vehicles')
        ->name('vehiculos.store');
    Route::get('/vehiculos/{vehiculo}/edit', [VehiculoController::class, 'edit'])
        ->middleware('permission:edit_vehicles')
        ->name('vehiculos.edit');
    Route::put('/vehiculos/{vehiculo}', [VehiculoController::class, 'update'])
        ->middleware('permission:edit_vehicles')
        ->name('vehiculos.update');
    Route::delete('/vehiculos/{vehiculo}', [VehiculoController::class, 'destroy'])
        ->middleware('permission:delete_vehicles')
        ->name('vehiculos.destroy');
    // CONTROL GENERAL DE VIAJES
    Route::get('/vehiculos/viajes', [VehicleTripController::class, 'index'])
        ->middleware('permission:view_vehicles')
        ->name('vehicle-trips.index');
    // FORMULARIO DE SALIDA DE VEHÍCULO
    Route::get('/vehiculos/salidas/create', [VehicleTripController::class, 'createDeparture'])
        ->middleware('permission:create_vehicles')
        ->name('vehicle-trips.departure.create');

    // REGISTRAR SALIDA DE VEHÍCULO
    Route::post('/vehiculos/salidas', [VehicleTripController::class, 'storeDeparture'])
        ->middleware('permission:create_vehicles')
        ->name('vehicle-trips.departure.store');
    // FORMULARIO DE RETORNO DE VEHÍCULO
    Route::get('/vehiculos/viajes/{trip}/retorno', [VehicleTripController::class, 'createReturn'])
        ->middleware('permission:create_vehicles')
        ->name('vehicle-trips.return.create');

    // REGISTRAR RETORNO DE VEHÍCULO
    Route::put('/vehiculos/viajes/{trip}/retorno', [VehicleTripController::class, 'storeReturn'])
        ->middleware('permission:create_vehicles')
        ->name('vehicle-trips.return.store');
    Route::get('/vehiculos/viajes/{trip}',  [VehicleTripController::class, 'show'])
        ->name('vehicle-trips.show');

        // MÓDULO DE CONFIGURACIÓN DE EMPRESA
        Route::get('/configuracion-empresa', [EmpresaConfigController::class, 'edit'])->name('empresa.edit');
        Route::put('/configuracion-empresa', [EmpresaConfigController::class, 'update'])->name('empresa.update');

        // MENÚ DE PROSTOCK
        Route::get('/prostock', function () {
            // Consultas reales a la base de datos
            $totalProductos = Producto::count();
            $totalCategorias = Categoria::count();
            $entradasHoy = Entrada::whereDate('created_at', today())->count();
            $salidasHoy = Salida::whereDate('created_at', today())->count();
            
            return view('prostock.index', compact(
                'totalProductos', 
                'totalCategorias', 
                'entradasHoy', 
                'salidasHoy'
            ));
        })->name('prostock.index');

        // CONTADORES DEL DASHBOARD
        Route::get('/test', function () { return view('dashboard.index', [ 'totalCategorias' => 0, 'totalProductos' => 0, 'stockTotal' => 0, 'stockBajo' => 0, ]);

    });

    // MÓDULO DE SOLICITUDES
    Route::get('/solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index')->middleware('permission:solicitudes.view');
    Route::get('/solicitudes/{id}', [SolicitudController::class, 'show'])->name('solicitudes.show')->middleware('permission:solicitudes.view');
    Route::post('/solicitudes/{id}/aprobar', [SolicitudController::class, 'aprobar'])->name('solicitudes.aprobar')->middleware('permission:solicitudes.approve');
    Route::post('/solicitudes/{id}/rechazar', [SolicitudController::class, 'rechazar'])->name('solicitudes.rechazar')->middleware('permission:solicitudes.approve');
    Route::post('/solicitudes/{id}/entregar', [SolicitudController::class, 'entregar'])->name('solicitudes.entregar')->middleware('permission:solicitudes.deliver');
    Route::post('/solicitudes/{id}/devolver', [SolicitudController::class, 'devolver'])->name('solicitudes.devolver')->middleware('permission:solicitudes.deliver');

    // HORA
    Route::get('/hora', function () { return now()->format('d/m/Y H:i:s'); });

    // RUTA LOGOUT 
    Route::get('/logout-loading', function () {
        return view('auth.logout');
    })->name('logout.loading');

    Route::get('/logout-perform', function () {

        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/login');

    })->name('logout.perform');

});

// VALIDACIÓN DE SESIÓN PARA FRONTEND 
Route::get('/check-session', function () {
    if (!Auth::check()) {
        return response()->json(['message' => 'No autenticado'], 401);
    }
    return response()->json(['message' => 'OK']);
});

require __DIR__.'/auth.php';
