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
use App\Models\UnidadMedida;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class HerramientasController extends Controller
{

    public function indexInventarioHerramientas(){

        $lUnidad = UnidadMedida::orderBy('nombre')->get();

        return view('backend.admin.herramientas.inventario.vistainventario', compact('lUnidad'));
    }

    public function tablaInventarioHerramientas(){

        $lista = Herramientas::orderBy('nombre', 'ASC')->get();

        foreach ($lista as $item) {
            $medida = '';
            if($dataUnidad = UnidadMedida::where('id', $item->id_medida)->first()){
                $medida = $dataUnidad->nombre;
            }

            $item->medida = $medida;
        }

        return view('backend.admin.herramientas.inventario.tablainventario', compact('lista'));
    }

    public function nuevaHerramienta(Request $request){

        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        $dato = new Herramientas();
        $dato->id_medida = $request->unidad;
        $dato->nombre = $request->nombre;
        $dato->codigo = $request->codigo;
        $dato->cantidad = 0;

        if($dato->save()){
            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }


    public function informacionHerramienta(Request $request){
        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = Herramientas::where('id', $request->id)->first()){

            $arrayUnidad = UnidadMedida::orderBy('nombre', 'ASC')->get();

            return ['success' => 1, 'herramienta' => $lista, 'unidad' => $arrayUnidad];
        }else{
            return ['success' => 2];
        }
    }


    public function editarMaterial(Request $request){

        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        Herramientas::where('id', $request->id)->update([
            'id_medida' => $request->unidad,
            'nombre' => $request->nombre,
            'codigo' => $request->codigo
        ]);

        return ['success' => 1];
    }





    //****************************************************************************************



    public function indexRegistroHerramientas(){

        $herramientas = $this->listaHerramientas();

        return view('backend.admin.herramientas.registro.vistaregistroherramientas', compact('herramientas'));
    }

    /** Datos que usa la ventana de agregar herramientas (ingreso y salida). */
    private function listaHerramientas()
    {
        $medidas = UnidadMedida::pluck('nombre', 'id');

        return Herramientas::orderBy('nombre')->get()->toBase()->map(fn ($h) => [
            'id' => $h->id,
            'nombre' => $h->nombre,
            'codigo' => $h->codigo,
            'medida' => $medidas[$h->id_medida] ?? '',
            'cantidad' => $h->cantidad,
        ]);
    }


    public function guardarEntradaHerramienta(Request $request){

        $rules = array(
            'fecha' => 'required',
            'cantidad' => 'required|array',
            'cantidad.*' => 'required|numeric|decimal:0,2|gt:0|max:9000000',
        );

        $validator = Validator::make($request->all(), $rules);
        if ( $validator->fails()){
            return ['success' => 0];
        }

        DB::beginTransaction();


        try {

            // PRIMERO GUARDAR UN HISTORIAL
            $histoEntrada = new HistoHerramientaRegistro();
            $histoEntrada->fecha = $request->fecha;
            $histoEntrada->descripcion = $request->descripcion;
            $histoEntrada->save();


            for ($i = 0; $i < count($request->cantidad); $i++) {

                $nuevoIngreso = new HistoHerramientaRegistroDeta();
                $nuevoIngreso->id_herra_registro = $histoEntrada->id;
                $nuevoIngreso->id_herramienta = $request->datainfo[$i];
                $nuevoIngreso->cantidad = $request->cantidad[$i];
                $nuevoIngreso->save();

                // SUMAR CANTIDAD

                $detalle = Herramientas::where('id', $request->datainfo[$i])->first();
                $suma = round($detalle->cantidad + $request->cantidad[$i], 2);

                Herramientas::where('id', $detalle->id)->update([
                    'cantidad' => $suma,
                ]);
            }


            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('err ' . $e);
            DB::rollback();
            return ['success' => 2];
        }
    }





    //********************************************************************************



    // SALIDA DE HERRAMIENTAS PARA USUARIO

    public function indexSalidaHerramientas(){

        $arrayRecibe = QuienRecibe::orderby('nombre')->get();
        $arrayEntrega = QuienEntrega::orderby('nombre')->get();

        $herramientas = $this->listaHerramientas()->where('cantidad', '>', 0)->values();

        return view('backend.admin.herramientas.salidausuario.vistasalidausuario', compact('arrayRecibe', 'arrayEntrega', 'herramientas'));
    }


    public function salidaHerramientaUsuario(Request $request){


        $rules = array(
            'fecha' => 'required',
            'salida' => 'required|array',
            'salida.*' => 'required|numeric|decimal:0,2|gt:0|max:9000000',
        );

        // salida array
        // identrada array
        // descripcion
        // quienrecibe
        // quienentrega
        // numerosalida

        $validator = Validator::make($request->all(), $rules);
        if ( $validator->fails()){
            return ['success' => 0];
        }

        DB::beginTransaction();

        try {

            // SE GUARDA UN HISTORIAL DE SALIDA

            $r = new HistoHerramientaSalida();
            $r->fecha = $request->fecha;
            $r->descripcion = $request->descripcion;
            $r->quien_recibe = $request->quienrecibe;
            $r->quien_entrega = $request->quienentrega;
            $r->num_salida = $request->numerosalida;
            $r->save();

            for ($i = 0; $i < count($request->salida); $i++) {

                $infoHerra = Herramientas::where('id', $request->identrada[$i])->first();

                if($infoHerra->cantidad < $request->salida[$i]){
                    DB::rollback();
                    return ['success' => 1, 'fila' => ($i), 'cantidad' => $infoHerra->cantidad];
                }

                $rDetalle = new HistoHerramientaSalidaDetalle();
                $rDetalle->id_herra_salida = $r->id;
                $rDetalle->id_herramienta = $request->identrada[$i];
                $rDetalle->cantidad = $request->salida[$i];
                $rDetalle->save();

                $resta = round($infoHerra->cantidad - $request->salida[$i], 2);


                // REGISTRAR SALIDA PARA VOLVER A RETORNAR DESPUES


                $pendiente = new HerramientaPendiente();

                $pendiente->id_histo_herra_salida = $r->id;
                $pendiente->id_herramienta = $request->identrada[$i];
                $pendiente->fecha = $request->fecha;
                $pendiente->cantidad = $request->salida[$i];
                $pendiente->save();

                // ACTUALIZAR CANTIDAD RETIRADA
                Herramientas::where('id', $request->identrada[$i])->update([
                    'cantidad' => $resta,
                ]);



            }

            DB::commit();
            return ['success' => 2];


        }catch(\Throwable $e){
            Log::info('ee' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }




    //*******************************************************************************


    public function indexReingresoHerramientas(){
        return view('backend.admin.herramientas.reingreso.vistareingresoherramienta');
    }


    public function tablaReingresoHerramientas(){

        $listado = HerramientaPendiente::from('herramienta_pendiente as p')
            ->join('herramientas as h', 'h.id', '=', 'p.id_herramienta')
            ->join('histo_herramienta_salida as s', 's.id', '=', 'p.id_histo_herra_salida')
            ->leftJoin('quienrecibe as r', 'r.id', '=', 's.quien_recibe')
            ->leftJoin('quienentrega as e', 'e.id', '=', 's.quien_entrega')
            ->orderByDesc('s.fecha')->orderByDesc('p.id')
            ->get(['p.id', 'p.id_herramienta', 'p.cantidad', 's.fecha', 'h.nombre as nomherra', 'h.codigo', 's.descripcion', 's.num_salida',
                's.quien_recibe as idrecibe', 's.quien_entrega as identrega',
                'r.nombre as quienrecibe', 'e.nombre as quienentrega']);

        foreach ($listado as $dato){
            $dato->fechaFormat = date("d-m-Y", strtotime($dato->fecha));
        }

        return view('backend.admin.herramientas.reingreso.tablareingresoherramienta', compact('listado'));
    }


    public function reingresoInformacion(Request $request){

        $regla = array(
            'id' => 'required', // id de herramienta pendiente
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}


        $info = HerramientaPendiente::where('id', $request->id)->first();
        $datoHerra = Herramientas::where('id', $info->id_herramienta)->first();

        $histosal = HistoHerramientaSalida::where('id', $info->id_histo_herra_salida)->first();

        $fechasalida = date("d-m-Y", strtotime($histosal->fecha));


        return ['success' => 1, 'lista' => $info, 'lista2' => $datoHerra, 'fechasalio' => $fechasalida];
    }


    public function reingresoCantidadHerramienta(Request $request){

        $rules = array(
            'id' => 'required',
            'cantidad' => 'required|numeric|decimal:0,2|gt:0|max:9000000'
        );

        $validator = Validator::make($request->all(), $rules);
        if ( $validator->fails()){
            return ['success' => 0];
        }

        DB::beginTransaction();


        try {

            $infoPendiente = HerramientaPendiente::where('id', $request->id)->first();

            if($request->cantidad > $infoPendiente->cantidad){

                // cantidad a reingresar es mayor a la que está afuera de bodega
                return ['success' => 1];
            }


            //*************************
            // SUMAR CANTIDAD DE INVENTARIO

            $infoInventario = Herramientas::where('id', $infoPendiente->id_herramienta)->first();

            $sumatoria = round($infoInventario->cantidad + $request->cantidad, 2);


            Herramientas::where('id', $infoInventario->id)->update([
                'cantidad' => $sumatoria
            ]);



            //**************************
            // RESTAR CANTIDAD A HERRAMIENTAS PENDIENTES, BORRAR FILA SI LLEGA A CERO

            $restado = round($infoPendiente->cantidad - $request->cantidad, 2);

            $fechaCarbon = Carbon::parse(Carbon::now());

            // guardar historial de reingreso
            $datoReingre = new HistoHerramientaReingreso();
            $datoReingre->id_histo_herra_salida = $infoPendiente->id_histo_herra_salida;
            $datoReingre->id_herramienta = $infoInventario->id;
            $datoReingre->fecha = $fechaCarbon;
            $datoReingre->cantidad = $request->cantidad;
            $datoReingre->descripcion = $request->descripcion;
            $datoReingre->save();


            if($restado <= 0){
                // eliminar registro

                HerramientaPendiente::where('id', $request->id)->delete();

            }else{
                HerramientaPendiente::where('id', $request->id)->update([
                    'cantidad' => $restado
                ]);
            }


            DB::commit();
            return ['success' => 2];

        }catch(\Throwable $e){
            Log::info('err ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }



   public function descartarCantidadHerramienta(Request $request){


       $rules = array(
           'id' => 'required',
           'cantidad' => 'required|numeric|decimal:0,2|gt:0|max:9000000',
           'descripcion' => 'required'
       );

       $validator = Validator::make($request->all(), $rules);
       if ( $validator->fails()){
           return ['success' => 0];
       }

       DB::beginTransaction();


       try {

           $infoPendiente = HerramientaPendiente::where('id', $request->id)->first();

           if($request->cantidad > $infoPendiente->cantidad){

               // cantidad a descartar es mayor a la que está afuera de bodega
               return ['success' => 1];
           }




           //**************************
           // RESTAR CANTIDAD A HERRAMIENTAS PENDIENTES, BORRAR FILA SI LLEGA A CERO

           $restado = round($infoPendiente->cantidad - $request->cantidad, 2);

           $fechaCarbon = Carbon::parse(Carbon::now());

           $infoInventario = Herramientas::where('id', $infoPendiente->id_herramienta)->first();


           // guardar historial del descartado
           $datoDescarto = new HistoHerramientaDescartada();
           $datoDescarto->id_histo_herra_salida = $infoPendiente->id_histo_herra_salida;
           $datoDescarto->id_herramienta = $infoInventario->id;
           $datoDescarto->fecha = $fechaCarbon;
           $datoDescarto->cantidad = $request->cantidad;
           $datoDescarto->descripcion = $request->descripcion;
           $datoDescarto->save();


           if($restado <= 0){
               // eliminar registro

               HerramientaPendiente::where('id', $request->id)->delete();

           }else{
               HerramientaPendiente::where('id', $request->id)->update([
                   'cantidad' => $restado
               ]);
           }


           DB::commit();
           return ['success' => 2];

       }catch(\Throwable $e){
           Log::info('err ' . $e);
           DB::rollback();
           return ['success' => 99];
       }

   }
    public function infoHerramientaDescartar(Request $request){

        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        $info = Herramientas::where('id', $request->id)->first();


        return ['success' => 1, 'info' => $info];
    }

    public function descartarHerramientaInventario(Request $request){


        $rules = array(
            'id' => 'required',
            'cantidad' => 'required|numeric|decimal:0,2|gt:0|max:9000000',
            'descripcion' => 'required'
        );

        $validator = Validator::make($request->all(), $rules);
        if ( $validator->fails()){
            return ['success' => 0];
        }

        DB::beginTransaction();


        try {

            $infoHerra = Herramientas::where('id', $request->id)->first();

            if($request->cantidad > $infoHerra->cantidad){

                // cantidad a descartar es mayor a la del inventario
                return ['success' => 1];
            }


            //**************************
            // RESTAR CANTIDAD A HERRAMIENTAS

            $restado = round($infoHerra->cantidad - $request->cantidad, 2);
            $fechaCarbon = Carbon::parse(Carbon::now());

            Herramientas::where('id', $request->id)->update([
                'cantidad' => $restado
            ]);


            // guardar historial del descartado
            $datoDescarto = new HistoHerramientaDescartada();
            $datoDescarto->id_histo_herra_salida = null;
            $datoDescarto->id_herramienta = $infoHerra->id;
            $datoDescarto->fecha = $fechaCarbon;
            $datoDescarto->cantidad = $request->cantidad;
            $datoDescarto->descripcion = $request->descripcion;
            $datoDescarto->save();


            DB::commit();
            return ['success' => 2];

        }catch(\Throwable $e){
            Log::info('err ' . $e);
            DB::rollback();
            return ['success' => 99];
        }

    }
}
