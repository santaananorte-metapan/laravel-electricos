<?php

namespace Tests\Feature;

use App\Models\Herramientas;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HerramientasDecimalesTest extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase borra tablas: nunca debe correr sobre la base real. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Los tests solo pueden usar sqlite en memoria.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $u = new Usuario();
        $u->forceFill(['nombre' => 'Ana', 'usuario' => 'ana', 'password' => 'x'])->save();
        $this->actingAs($u, 'admin');

        DB::table('herramientas')->insert(['id' => 1, 'nombre' => 'CABLE', 'cantidad' => 0]);
        DB::table('quienrecibe')->insert(['id' => 1, 'nombre' => 'R']);
        DB::table('quienentrega')->insert(['id' => 1, 'nombre' => 'E']);
    }

    private function entrada($cantidad)
    {
        return $this->postJson('/admin/entrada/herramienta/guardar', ['fecha' => '2026-12-29', 'cantidad' => [$cantidad], 'datainfo' => [1]]);
    }

    private function salida($cantidad)
    {
        return $this->postJson('/admin/salida/herramienta/a/usuario', [
            'fecha' => '2026-12-29', 'quienrecibe' => 1, 'quienentrega' => 1, 'salida' => [$cantidad], 'identrada' => [1],
        ]);
    }

    public function test_ciclo_completo_con_decimales(): void
    {
        $this->entrada('10.75')->assertJson(['success' => 1]);
        $this->entrada('0.1')->assertJson(['success' => 1]);
        $this->assertSame(10.85, Herramientas::find(1)->cantidad);

        $this->salida('2.35')->assertJson(['success' => 2]);
        $this->assertSame(8.5, Herramientas::find(1)->cantidad);
        $this->get('/admin/salidas/herramientas/index')->assertOk()->assertViewHas('herramientas', fn ($lista) => $lista->first()['cantidad'] === 8.5);

        $pendiente = DB::table('herramienta_pendiente')->value('id');
        $this->get('/admin/historial/salida/herramienta/tabla')->assertOk()
            ->assertSee(['CABLE', '2.35'])->assertSee('data-herramientas="{&quot;1&quot;:&quot;CABLE&quot;}"', false);
        $this->get('/admin/inventario/reingreso/herramientas/tabla')->assertOk()
            ->assertSee(['CABLE', '2.35'])->assertSee('data-recibe-nombre="R"', false)->assertSee('data-entrega-nombre="E"', false);
        $this->postJson('/admin/reingreso/cantidad', ['id' => $pendiente, 'cantidad' => '1.1'])->assertJson(['success' => 2]);
        $this->postJson('/admin/descartar/cantidad', ['id' => $pendiente, 'cantidad' => '1.25', 'descripcion' => 'rota'])->assertJson(['success' => 2]);
        $this->assertDatabaseCount('herramienta_pendiente', 0);

        $this->postJson('/admin/descartar/herramienta/inventario', ['id' => 1, 'cantidad' => '0.6', 'descripcion' => 'rota'])->assertJson(['success' => 2]);
        $this->assertSame(9.0, Herramientas::find(1)->cantidad);
    }

    public function test_no_sale_mas_de_lo_disponible(): void
    {
        $this->entrada('1.5');
        $this->salida('1.51')->assertJson(['success' => 1, 'cantidad' => 1.5]);

        $this->assertDatabaseCount('histo_herramienta_salida', 0);
        $this->assertSame(1.5, Herramientas::find(1)->cantidad);
    }

    public function test_rechaza_cantidades_invalidas(): void
    {
        foreach (['1.234', '-1', '0', 'abc', ''] as $cantidad) {
            $this->entrada($cantidad)->assertJson(['success' => 0]);
            $this->salida($cantidad)->assertJson(['success' => 0]);
        }

        $this->assertSame(0.0, Herramientas::find(1)->cantidad);
    }

    public function test_editar_y_borrar_entrada_ajusta_existencias(): void
    {
        DB::table('herramientas')->insert(['id' => 2, 'nombre' => 'PALA', 'cantidad' => 0]);
        $this->postJson('/admin/entrada/herramienta/guardar', ['fecha' => '2026-12-29', 'cantidad' => ['10.5', '4'], 'datainfo' => [1, 2]]);
        $id = DB::table('histo_herramienta_registro')->value('id');
        [$cable, $pala] = DB::table('histo_herramienta_reg_deta')->orderBy('id')->pluck('id')->all();
        $editar = fn ($filas) => $this->postJson('/admin/historial/entrada/herramienta/actualizar', [
            'id' => $id, 'fecha' => '2026-12-01', 'descripcion' => 'x', 'iddetalle' => array_keys($filas), 'cantidad' => array_values($filas),
        ]);

        $this->get('/admin/historial/entrada/herramienta/index')->assertOk();
        $this->get('/admin/historial/entrada/herramienta/tabla')->assertOk()->assertSee(['CABLE', 'PALA', '10.5']);
        $this->postJson('/admin/historial/entrada/herramienta/informacion', ['id' => $id])->assertJson(['success' => 1, 'detalle' => [['cantidad' => 10.5], ['cantidad' => 4]]]);

        $editar([$cable => '12.25', $pala => '4'])->assertJson(['success' => 1]);
        $this->assertSame(12.25, Herramientas::find(1)->cantidad);
        $this->assertDatabaseHas('histo_herramienta_registro', ['id' => $id, 'fecha' => '2026-12-01', 'descripcion' => 'x']);

        // Ya salieron 10: no se puede bajar a menos de 10 ni borrar, y no queda nada a medias
        $this->salida('10');
        $editar([$pala => '1', $cable => '9.99'])->assertJson(['success' => 3, 'nombre' => 'CABLE', 'cantidad' => 2.25]);
        $this->postJson('/admin/historial/entrada/herramienta/borrar', ['id' => $id])->assertJson(['success' => 3]);
        $this->assertSame([2.25, 4.0], [Herramientas::find(1)->cantidad, Herramientas::find(2)->cantidad]);
        $editar([$cable => '0'])->assertJson(['success' => 0]);
        $editar([999 => '1'])->assertJson(['success' => 0]);

        // Quitar una fila la resta de la bodega
        $editar([$cable => '10'])->assertJson(['success' => 1]);
        $this->assertSame([0.0, 0.0], [Herramientas::find(1)->cantidad, Herramientas::find(2)->cantidad]);
        $this->assertDatabaseCount('histo_herramienta_reg_deta', 1);

        $this->postJson('/admin/historial/salida/herramienta/borrar', ['id' => DB::table('histo_herramienta_salida')->value('id')])->assertJson(['success' => 1]);
        $this->postJson('/admin/historial/entrada/herramienta/borrar', ['id' => $id])->assertJson(['success' => 1]);
        $this->assertSame(0.0, Herramientas::find(1)->cantidad);
        $this->assertDatabaseCount('histo_herramienta_registro', 0);
        $this->assertDatabaseCount('histo_herramienta_reg_deta', 0);
    }

    public function test_borrar_salida_devuelve_existencias(): void
    {
        $this->entrada('10');
        $this->salida('2.35');
        $this->salida('1');
        [$primera, $segunda] = DB::table('histo_herramienta_salida')->orderBy('id')->pluck('id')->all();
        $borrar = fn ($id) => $this->postJson('/admin/historial/salida/herramienta/borrar', ['id' => $id]);

        $borrar($primera)->assertJson(['success' => 1]);
        $this->assertSame(9.0, Herramientas::find(1)->cantidad);
        $this->assertDatabaseCount('herramienta_pendiente', 1);
        $borrar($primera)->assertJson(['success' => 0]);

        // Con un reingreso ya no se puede
        $this->postJson('/admin/reingreso/cantidad', ['id' => DB::table('herramienta_pendiente')->value('id'), 'cantidad' => '0.5']);
        $borrar($segunda)->assertJson(['success' => 3]);
        $this->assertSame(9.5, Herramientas::find(1)->cantidad);
        $this->assertDatabaseCount('histo_herramienta_salida', 1);
    }
}
