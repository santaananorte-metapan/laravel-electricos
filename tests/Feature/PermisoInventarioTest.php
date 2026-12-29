<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermisoInventarioTest extends TestCase
{
    use RefreshDatabase;

    protected bool $conInventario = false;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    private function entrarCon(array $permisos): void
    {
        $rol = Role::create(['name' => 'prueba', 'guard_name' => 'admin']);
        foreach ($permisos as $permiso) {
            $rol->givePermissionTo(Permission::create(['name' => $permiso, 'guard_name' => 'admin']));
        }

        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u->assignRole($rol), 'admin');
    }

    public function test_reportes_no_entra_a_inventario(): void
    {
        $this->entrarCon(['sidebar.reportes']);

        foreach (['/admin/inventario/index', '/admin/registro/salida', '/admin/historial/entradas', '/admin/reingreso', '/admin/rubro/index', '/admin/inventario/herramientas/index'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/admin/entradas/guardar', '/admin/salida/guardar', '/admin/historial/salidas/eliminar', '/admin/reingreso/nuevo'] as $url) {
            $this->postJson($url)->assertForbidden();
        }

        $this->get('/admin/reporte/inventario/quehaentrado/proyecto')->assertOk();
        $this->get('/admin/editar-perfil/index')->assertOk();
    }

    public function test_inventario_si_entra(): void
    {
        $this->entrarCon(['sidebar.inventario', 'sidebar.reportes']);

        $this->get('/admin/inventario/index')->assertOk();
        $this->get('/admin/registro/salida')->assertOk();
    }

    /** Una ruta nueva sin permiso debe agregarse aquí a propósito. */
    public function test_solo_perfil_y_reportes_quedan_sin_permiso(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (!str_starts_with($uri, 'admin/') || str_starts_with($uri, 'admin/editar-perfil/') || str_starts_with($uri, 'admin/reporte/')) {
                continue;
            }
            $this->assertStringContainsString('can:sidebar.', implode(',', $ruta->gatherMiddleware()), $uri);
        }
    }
}
