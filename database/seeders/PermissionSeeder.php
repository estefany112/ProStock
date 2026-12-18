<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $permissions = [
        // Productos
        ['name'=>'view_products','label'=>'Ver productos'],
        ['name'=>'create_products','label'=>'Crear productos'],
        ['name'=>'edit_products','label'=>'Editar productos'],
        ['name'=>'delete_products','label'=>'Eliminar productos'],
       
        // Precios de productos
        ['name'=>'view_product_price','label'=>'Ver precio del producto'],
        ['name'=>'edit_product_price','label'=>'Editar precio del producto'],

        // Entradas
        ['name'=>'view_entries','label'=>'Ver entradas'],
        ['name'=>'create_entries','label'=>'Crear entradas'],
        ['name'=>'approve_entries','label'=>'Aprobar entradas'],

        // Salidas
        ['name'=>'view_exits','label'=>'Ver salidas'],
        ['name'=>'create_exits','label'=>'Crear salidas'],
        ['name'=>'approve_exits','label'=>'Aprobar salidas'],

        // Usuarios
        ['name'=>'view_users','label'=>'Ver usuarios'],
        ['name'=>'assign_roles','label'=>'Asignar roles'],

        // Reportes
        ['name'=>'view_reports','label'=>'Ver reportes'],
        ['name'=>'export_reports','label'=>'Exportar reportes'],

        // CAJA CHICA
        ['name'=>'caja.view','label'=>'Ver caja chica'],
        ['name'=>'caja.open','label'=>'Abrir caja chica'],
        ['name'=>'caja.move','label'=>'Registrar movimientos'],
        ['name'=>'caja.close','label'=>'Cerrar caja chica'],
        ['name'=>'caja.history','label'=>'Ver histórico de caja chica'],

        // SOLICITUDES
        ['name'=>'solicitudes.view','label'=>'Ver solicitudes'],
        ['name'=>'solicitudes.create','label'=>'Crear solicitudes'],
        ['name'=>'solicitudes.approve','label'=>'Aprobar solicitudes'],
        ['name'=>'solicitudes.deliver','label'=>'Entregar solicitudes'],

        // GESTIÓN COMERCIAL - CLIENTES
        ['name'=>'clientes.view','label'=>'Ver clientes'],
        ['name'=>'clientes.create','label'=>'Crear clientes'],
        ['name'=>'clientes.edit','label'=>'Editar clientes'],

        // GESTIÓN COMERCIAL - COTIZACIONES
        ['name'=>'cotizaciones.view','label'=>'Ver cotizaciones'],
        ['name'=>'cotizaciones.create','label'=>'Crear cotizaciones'],
        ['name'=>'cotizaciones.edit','label'=>'Editar cotizaciones'],
        ['name'=>'cotizaciones.pdf','label'=>'Generar PDF de cotizaciones'],

        // EMPLEADOS
        ['name'=>'employee.view','label'=>'Ver empleados'],
        ['name'=>'employee.create','label'=>'Crear empleados'],
        ['name'=>'employee.edit','label'=>'Editar empleados'],
        ['name'=>'employee.disable','label'=>'Desactivar empleados'],

        // PLANILLAS
        ['name' => 'planillas.view', 'label' => 'Ver planillas',],
        ['name' => 'planillas.create', 'label' => 'Crear planillas',],
        ['name' => 'planillas.edit', 'label' => 'Editar planillas',],
        ['name' => 'planillas.delete', 'label' => 'Eliminar planillas',],

        // CAJA CHICA - REPORTES
        ['name'=>'caja.report','label'=>'Ver reportes de caja chica'],

        // VIAJES DE VEHÍCULOS
        ['name'=>'view_vehicle_trips','label'=>'Ver viajes de vehículos'],
        ['name'=>'create_vehicle_trips','label'=>'Registrar salidas y retornos'],

        // VEHÍCULOS
        ['name'=>'view_vehicles','label'=>'Ver vehículos'],
        ['name'=>'create_vehicles','label'=>'Crear vehículos'],
        ['name'=>'edit_vehicles','label'=>'Editar vehículos'],
        ['name'=>'delete_vehicles','label'=>'Eliminar vehículos'],

    ];

    foreach ($permissions as $permission) {
        Permission::updateOrCreate(
            ['name' => $permission['name']],
            ['label' => $permission['label']]
        );
    }
    
    }
}
