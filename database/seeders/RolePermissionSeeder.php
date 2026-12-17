
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Obtener roles
        $admin = Role::where('name', 'admin')->firstOrFail();
        $asistente = Role::firstOrCreate(['name' => 'asistente']);

        $almacen = Role::where('name', 'almacen')->firstOrFail();
        $operativo = Role::where('name', 'operativo')->firstOrFail();
        $supervisor = Role::where('name', 'supervisor')->firstOrFail();
        $compras = Role::where('name', 'compras')->firstOrFail();
        $auditor = Role::where('name', 'auditor')->firstOrFail();

        // Permisos administrativos permitidos
        $permisosAdministrativos = [
            'view_products',
            'create_products',
            'edit_products',
            'delete_products',

            'view_entries',
            'create_entries',
            'approve_entries',

            'view_exits',
            'create_exits',
            'approve_exits',

            'view_users',
            'assign_roles',

            'view_reports',
            'export_reports',

            'caja.view',
            'caja.open',
            'caja.move',
            'caja.close',
            'caja.report',
            'caja.history',

            'employee.view',
            'employee.create',
            'employee.edit',
            'employee.disable',

            'solicitudes.view',
            'solicitudes.create',
            'solicitudes.approve',
            'solicitudes.deliver',

            'view_product_price',
            'edit_product_price',

            'view_vehicles',
            'create_vehicles',
            'edit_vehicles',
            'delete_vehicles',
        ];

        // ADMIN: todos los permisos administrativos conocidos
        $admin->permissions()->sync(
            Permission::whereIn('name', $permisosAdministrativos)
                ->pluck('id')
        );

        // ASISTENTE: mismos permisos, excepto asignación de roles
        $permisosAsistente = array_diff(
            $permisosAdministrativos,
            ['assign_roles']
        );

        $asistente->permissions()->sync(
            Permission::whereIn('name', $permisosAsistente)
                ->pluck('id')
        );

        // ALMACÉN
        $almacen->permissions()->sync(
            Permission::whereIn('name', [
                'view_products',
                'create_products',
                'edit_products',
                'view_entries',
                'create_entries',
                'view_exits',
                'create_exits',
                'solicitudes.view',
                'solicitudes.deliver',
            ])->pluck('id')
        );

        // OPERATIVO
        $operativo->permissions()->sync(
            Permission::whereIn('name', [
                'view_products',
                'create_exits',
                'view_vehicles',
                'solicitudes.create',
                'solicitudes.view',
            ])->pluck('id')
        );

        // SUPERVISOR
        $supervisor->permissions()->sync(
            Permission::whereIn('name', [
                'view_products',
                'view_entries',
                'approve_entries',
                'view_exits',
                'approve_exits',
                'view_reports',
                'solicitudes.view',
                'solicitudes.approve',
            ])->pluck('id')
        );

        // COMPRAS
        $compras->permissions()->sync(
            Permission::whereIn('name', [
                'view_products',
                'view_reports',
                'solicitudes.view',
            ])->pluck('id')
        );

        // AUDITOR
        $auditor->permissions()->sync(
            Permission::whereIn('name', [
                'view_products',
                'view_entries',
                'view_exits',
                'view_reports',
                'export_reports',
                'solicitudes.view',
            ])->pluck('id')
        );
    }
}
