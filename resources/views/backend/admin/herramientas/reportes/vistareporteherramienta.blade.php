@extends('backend.plantilla')

@section('titulo', 'Reportes de Herramientas')

@section('css-pagina')
    <link href="{{ asset('css/estiloToggle.css') }}" type="text/css" rel="stylesheet" />
@endsection

@section('content')
<div id="divcc" style="display: none">
            <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="callout callout-info">
                        <h5><i class="fas fa-info"></i> Generar Reporte de Herramientas</h5>
                        <div class="card">
                            <form class="form-horizontal">
                                <div class="card-body">

                                    <div class="form-group row">
                                        <div class="col-sm-3">
                                            <div class="info-box shadow">
                                                <div class="info-box-content">
                                                    <div class="form-group">
                                                        <label>Desde:</label>
                                                        <input type="date" class="form-control" id="fecha-desde">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-sm-3">
                                            <div class="info-box shadow">
                                                <div class="info-box-content">
                                                    <div class="form-group">
                                                        <label>Hasta:</label>
                                                        <input type="date" class="form-control" id="fecha-hasta">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <h6>Reporte de Salida de Herramientas</h6>

                                    <div class="form-group row">
                                        <div class="col-sm-7">
                                            <div class="info-box shadow">

                                                <button type="button" onclick="pdfSalidaHerramientas()" class="btn btn-pdf">
                                                    <img src="{{ asset('images/logopdf.png') }}" alt="" width="32" height="32">
                                                    Generar PDF
                                                </button>
                                            </div>
                                        </div>
                                    </div>


                                    <hr>


                                    <h6>Reporte de Reingreso de Herramientas</h6>

                                    <div class="form-group row">
                                        <div class="col-sm-7">
                                            <div class="info-box shadow">

                                                <button type="button" onclick="pdfReingresoHerramientas()" class="btn btn-pdf">
                                                    <img src="{{ asset('images/logopdf.png') }}" alt="" width="32" height="32">
                                                    Generar PDF
                                                </button>
                                            </div>
                                        </div>
                                    </div>


                                    <h6>Reporte de Ingreso de Nueva Herramienta</h6>

                                    <div class="form-group row">
                                        <div class="col-sm-7">
                                            <div class="info-box shadow">

                                                <button type="button" onclick="pdfNuevasHerramientas()" class="btn btn-pdf">
                                                    <img src="{{ asset('images/logopdf.png') }}" alt="" width="32" height="32">
                                                    Generar PDF
                                                </button>
                                            </div>
                                        </div>
                                    </div>


                                    <h6>Reporte de Herramientas Descartadas (No se toman Fechas)</h6>

                                    <div class="form-group row">
                                        <div class="col-sm-7">
                                            <div class="info-box shadow">

                                                <button type="button" onclick="pdfHerramientasDescartadas()" class="btn btn-pdf">
                                                    <img src="{{ asset('images/logopdf.png') }}" alt="" width="32" height="32">
                                                    Generar PDF
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <h6>Reporte de Inventario Actual (No se toman Fechas)</h6>

                                    <div class="form-group row">
                                        <div class="col-sm-7">
                                            <div class="info-box shadow">

                                                <button type="button" onclick="pdfInventarioActual()" class="btn btn-pdf">
                                                    <img src="{{ asset('images/logopdf.png') }}" alt="" width="32" height="32">
                                                    Generar PDF
                                                </button>
                                            </div>
                                        </div>
                                    </div>


                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


</div>
@endsection

@section('archivos-js')
    <script>
        $(document).ready(function() {
            document.getElementById("divcc").style.display = "block";
        });

        $('#select-equipo').select2({
            theme: "bootstrap-5",
            "language": {
                "noResults": function(){
                    return "Búsqueda no encontrada";
                }
            },
        });

    </script>

    <script>

        function pdfInventarioActual(){
            window.open("{{ URL::to('admin/pdf/herramientas/inventario/actual') }}");
        }

        function pdfSalidaHerramientas() {
            var desde = document.getElementById('fecha-desde').value;
            var hasta = document.getElementById('fecha-hasta').value;

            if(desde === ''){
                toastr.error('Fecha desde es requerido');
                return;
            }

            if(hasta === ''){
                toastr.error('Fecha hasta es requerido');
                return;
            }

            var fechaDesde = new Date(desde);
            var fechaHasta = new Date(hasta);

            if (fechaDesde > fechaHasta) {
                toastr.error('Fecha desde no puede ser mayor que fecha hasta');
                return;
            }


            window.open("{{ URL::to('admin/pdf/herramientas/salidas') }}/" + desde + "/" + hasta);
        }

        function pdfReingresoHerramientas(){

            var desde = document.getElementById('fecha-desde').value;
            var hasta = document.getElementById('fecha-hasta').value;

            if(desde === ''){
                toastr.error('Fecha desde es requerido');
                return;
            }

            if(hasta === ''){
                toastr.error('Fecha hasta es requerido');
                return;
            }

            var fechaDesde = new Date(desde);
            var fechaHasta = new Date(hasta);

            if (fechaDesde > fechaHasta) {
                toastr.error('Fecha desde no puede ser mayor que fecha hasta');
                return;
            }

            window.open("{{ URL::to('admin/pdf/herramientas/reingreso') }}/" + desde + "/" + hasta);

        }


        function pdfHerramientasDescartadas(){

            window.open("{{ URL::to('admin/pdf/herramientas/descartadas') }}");
        }



        function pdfNuevasHerramientas(){

            var desde = document.getElementById('fecha-desde').value;
            var hasta = document.getElementById('fecha-hasta').value;

            if(desde === ''){
                toastr.error('Fecha desde es requerido');
                return;
            }

            if(hasta === ''){
                toastr.error('Fecha hasta es requerido');
                return;
            }

            var fechaDesde = new Date(desde);
            var fechaHasta = new Date(hasta);

            if (fechaDesde > fechaHasta) {
                toastr.error('Fecha desde no puede ser mayor que fecha hasta');
                return;
            }

            window.open("{{ URL::to('admin/pdf/herramientas/nuevosingresos') }}/" + desde + "/" + hasta);

        }



    </script>
@endsection
