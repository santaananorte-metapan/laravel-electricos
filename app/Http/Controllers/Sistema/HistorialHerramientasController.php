<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\HerramientaPendiente;
use App\Models\Herramientas;
use App\Models\HistoHerramientaDescartada;
use App\Models\HistoHerramientaRegistro;
use App\Models\HistoHerramientaRegistroDeta;
use App\Models\HistoHerramientaReingreso;
use App\Models\HistoHerramientaSalida;
use App\Models\HistoHerramientaSalidaDetalle;
use App\Models\QuienEntrega;
use App\Models\QuienRecibe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class HistorialHerramientasController extends Controller
{
    public function indexHistorialHerramientaSalida(){

        return view('backend.admin.historial.salidaherramientas.vistasalidaherramientas');
    }

    public function tablaHistorialHerramientaSalida(){

        $lista = HistoHerramientaSalida::from('histo_herramienta_salida as s')
            ->leftJoin('quienrecibe as r', 'r.id', '=', 's.quien_recibe')
            ->leftJoin('quienentrega as e', 'e.id', '=', 's.quien_entrega')
            ->orderByDesc('s.fecha')->orderByDesc('s.id')
            ->get(['s.*', 'r.nombre as nomrecibe', 'e.nombre as nomentrega']);

        // Herramientas de cada salida
        $detalles = HistoHerramientaSalidaDetalle::from('histo_herramienta_salida_deta as d')
            ->join('herramientas as h', 'h.id', '=', 'd.id_herramienta')
            ->orderBy('d.id')
            ->get(['d.id_herra_salida', 'd.id_herramienta', 'd.cantidad', 'h.nombre', 'h.codigo'])
            ->toBase()->groupBy('id_herra_salida');

        foreach ($lista as $dato){
            $dato->fechaFormat = date("d-m-Y", strtotime($dato->fecha));
            $dato->detalle = $detalles->get($dato->id, collect());
        }

        return view('backend.admin.historial.salidaherramientas.tablasalidaherramientas', compact('lista'));
    }

    public function informacionHistorialSalidaHerramienta(Request $request){

        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = HistoHerramientaSalida::where('id', $request->id)->first()){

            $recibe = QuienRecibe::orderBy('nombre')->get();
            $entrega = QuienEntrega::orderBy('nombre')->get();

            return ['success' => 1, 'info' => $lista, 'arrayrecibe' => $recibe, 'arrayentrega' => $entrega];
        }else{
            return ['success' => 2];
        }
    }

    public function actualizarHistorialSalidaHerramienta(Request $request){


        $regla = array(
            'id' => 'required',
            'fecha' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(HistoHerramientaSalida::where('id', $request->id)->first()){

            HistoHerramientaSalida::where('id', $request->id)->update([
                'fecha' => $request->fecha,
                'descripcion' => $request->descripcion,
                'num_salida' => $request->recibo,
                'quien_recibe' => $request->idrecibe,
                'quien_entrega' => $request->identrega
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    public function detalleIndexHistorialSalidasHerramientas($id){

        return view('backend.admin.historial.salidaherramientas.detalle.vistadetalle', compact('id'));
    }

    public function detalleTablaHistorialSalidasHerramientas($id){

        $lista = HistoHerramientaSalidaDetalle::where('id_herra_salida', $id)->get();

        foreach ($lista as $dato){

            $infoMate = Herramientas::where('id', $dato->id_herramienta)->first();

            $dato->nommaterial = $infoMate->nombre;
            $dato->codmaterial = $infoMate->codigo;
        }

        return view('backend.admin.historial.salidaherramientas.detalle.tabladetalle', compact('lista'));
    }

    /** Borra una salida y devuelve sus herramientas a la bodega. */
    public function borrarHistorialSalidaHerramienta(Request $request)
    {
        return $this->enTransaccion(function () use ($request) {

            $salida = HistoHerramientaSalida::lockForUpdate()->find($request->id);
            if (!$salida) return ['success' => 0];

            // Con devoluciones o descartes registrados ya no se puede deshacer sin perder ese historial
            if (HistoHerramientaReingreso::where('id_histo_herra_salida', $salida->id)->exists()
                || HistoHerramientaDescartada::where('id_histo_herra_salida', $salida->id)->exists()) {
                return ['success' => 3];
            }

            $detalle = HistoHerramientaSalidaDetalle::where('id_herra_salida', $salida->id)->get();
            $this->ajustarExistencias($detalle->groupBy('id_herramienta')->map->sum('cantidad'));

            HerramientaPendiente::where('id_histo_herra_salida', $salida->id)->delete();
            HistoHerramientaSalidaDetalle::where('id_herra_salida', $salida->id)->delete();
            $salida->delete();

            return ['success' => 1];
        });
    }


    // ===== HISTORIAL DE ENTRADAS =====

    public function indexHistorialEntradaHerramienta()
    {
        return view('backend.admin.historial.entradaherramientas.vistaentradaherramientas');
    }

    public function tablaHistorialEntradaHerramienta()
    {
        $lista = HistoHerramientaRegistro::orderByDesc('fecha')->orderByDesc('id')->get();
        $detalles = $this->detalleEntradas()->get()->toBase()->groupBy('id_herra_registro');

        foreach ($lista as $dato) {
            $dato->fechaFormat = date("d-m-Y", strtotime($dato->fecha));
            $dato->detalle = $detalles->get($dato->id, collect());
        }

        return view('backend.admin.historial.entradaherramientas.tablaentradaherramientas', compact('lista'));
    }

    public function informacionHistorialEntradaHerramienta(Request $request)
    {
        $info = HistoHerramientaRegistro::find($request->id);
        if (!$info) return ['success' => 0];

        return ['success' => 1, 'info' => $info, 'detalle' => $this->detalleEntradas()->where('d.id_herra_registro', $info->id)->get()];
    }

    /** Las filas que no se envían se quitan de la entrada; la diferencia se ajusta en la bodega. */
    public function actualizarHistorialEntradaHerramienta(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'id' => 'required',
            'fecha' => 'required|date',
            'descripcion' => 'nullable|max:800',
            'iddetalle' => 'required|array',
            'iddetalle.*' => 'required|distinct',
            'cantidad' => 'required|array|size:' . count((array) $request->iddetalle),
            'cantidad.*' => 'required|numeric|decimal:0,2|gt:0|max:9000000',
        ]);

        if ($validar->fails()) return ['success' => 0];

        return $this->enTransaccion(function () use ($request) {

            $entrada = HistoHerramientaRegistro::lockForUpdate()->find($request->id);
            if (!$entrada) return ['success' => 0];

            $detalle = HistoHerramientaRegistroDeta::where('id_herra_registro', $entrada->id)->get();
            $nuevas = array_combine($request->iddetalle, $request->cantidad);
            if (array_diff(array_keys($nuevas), $detalle->pluck('id')->all())) return ['success' => 0];

            $cambios = $detalle->groupBy('id_herramienta')
                ->map(fn ($filas) => $filas->sum(fn ($d) => (float) ($nuevas[$d->id] ?? 0) - $d->cantidad));

            if ($falta = $this->ajustarExistencias($cambios)) return $falta;

            foreach ($detalle as $d) {
                if (isset($nuevas[$d->id])) {
                    HistoHerramientaRegistroDeta::where('id', $d->id)->update(['cantidad' => $nuevas[$d->id]]);
                } else {
                    HistoHerramientaRegistroDeta::where('id', $d->id)->delete();
                }
            }

            HistoHerramientaRegistro::where('id', $entrada->id)->update([
                'fecha' => $request->fecha,
                'descripcion' => $request->descripcion,
            ]);

            return ['success' => 1];
        });
    }

    /** Borra una entrada y resta de la bodega lo que ingresó. */
    public function borrarHistorialEntradaHerramienta(Request $request)
    {
        return $this->enTransaccion(function () use ($request) {

            $entrada = HistoHerramientaRegistro::lockForUpdate()->find($request->id);
            if (!$entrada) return ['success' => 0];

            $detalle = HistoHerramientaRegistroDeta::where('id_herra_registro', $entrada->id)->get();

            if ($falta = $this->ajustarExistencias($detalle->groupBy('id_herramienta')->map(fn ($filas) => -$filas->sum('cantidad')))) {
                return $falta;
            }

            HistoHerramientaRegistroDeta::where('id_herra_registro', $entrada->id)->delete();
            $entrada->delete();

            return ['success' => 1];
        });
    }

    private function detalleEntradas()
    {
        return HistoHerramientaRegistroDeta::from('histo_herramienta_reg_deta as d')
            ->join('herramientas as h', 'h.id', '=', 'd.id_herramienta')
            ->orderBy('d.id')
            ->select(['d.id', 'd.id_herra_registro', 'd.id_herramienta', 'd.cantidad', 'h.nombre', 'h.codigo']);
    }

    /**
     * Suma (o resta, si es negativo) cada cambio [id_herramienta => cantidad] a la bodega.
     * Devuelve la respuesta de error si alguna quedaría en negativo.
     */
    private function ajustarExistencias($cambios)
    {
        foreach ($cambios as $id => $cambio) {
            $cambio = round($cambio, 2);
            if ($cambio == 0) continue;

            $herramienta = Herramientas::lockForUpdate()->find($id);
            $nueva = round($herramienta->cantidad + $cambio, 2);

            if ($nueva < 0) {
                return ['success' => 3, 'nombre' => $herramienta->nombre, 'restar' => -$cambio, 'cantidad' => $herramienta->cantidad];
            }

            Herramientas::where('id', $id)->update(['cantidad' => $nueva]);
        }

        return null;
    }

    /** Solo guarda los cambios si la acción termina bien (success 1). */
    private function enTransaccion(callable $accion)
    {
        DB::beginTransaction();

        try {
            $respuesta = $accion();
            $respuesta['success'] === 1 ? DB::commit() : DB::rollBack();

            return $respuesta;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($e);

            return ['success' => 99];
        }
    }
}
