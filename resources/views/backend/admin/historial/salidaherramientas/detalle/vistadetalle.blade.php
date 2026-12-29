@extends('backend.plantilla')

@section('titulo', 'Detalle de Historial Salidas de Herramientas')

@section('content')
<style>
    table{
        /*Ajustar tablas*/
        table-layout:fixed;
    }
    .select2-container{
        height: 30px !important;
    }

</style>

<div id="divcontenedor" style="display: none">



    <section class="content">
        <div class="container-fluid">
            <div class="card card-success">
                <div class="card-header">
                    <h3 class="card-title">Listado</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div id="tablaDatatable">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>



</div>
@endsection

@section('archivos-js')
    <script type="text/javascript">
        $(document).ready(function() {

            var id = {{ $id }};
            var ruta = "{{ URL::to('/admin/historial/salida/herramientas/detalletabla') }}/" + id;
            $('#tablaDatatable').load(ruta);


            document.getElementById("divcontenedor").style.display = "block";
        });
    </script>

    <script>




    </script>
@endsection
