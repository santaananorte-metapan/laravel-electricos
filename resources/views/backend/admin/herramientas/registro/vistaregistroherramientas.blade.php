@extends('backend.plantilla')

@section('titulo', 'Registro de Herramienta')

@section('css-pagina')
    @include('backend.admin.herramientas.detalle.estilos')
@endsection

@section('content')

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>Información de ingreso</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group mb-md-0">
                            <label for="fecha">Fecha <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha">
                        </div>
                        <div class="col-md-9 form-group mb-0">
                            <label for="descripcion">Descripción (Opcional)</label>
                            <input type="text" class="form-control" autocomplete="off" maxlength="800" id="descripcion" placeholder="Descripción del ingreso…">
                        </div>
                    </div>
                </div>
            </div>

            @include('backend.admin.herramientas.detalle.tabla', ['titulo' => 'Detalle de ingreso', 'boton' => 'Guardar Ingreso'])
        </div>
    </section>

    @include('backend.admin.herramientas.detalle.ventana', ['limitar' => false])
@endsection

@section('archivos-js')
    @include('backend.admin.herramientas.detalle.funciones', ['limitar' => false])

    <script>
        function guardar() {
            if (!$('#fecha').val()) { toastr.error('Fecha es requerida'); return; }
            if (!filas.length) { toastr.error('Agregue al menos una herramienta'); return; }

            var formData = new FormData();
            formData.append('fecha', $('#fecha').val());
            formData.append('descripcion', $('#descripcion').val());
            filas.forEach(function (f) {
                formData.append('cantidad[]', f.cantidad);
                formData.append('datainfo[]', f.id);
            });

            openLoading();
            axios.post(url + '/entrada/herramienta/guardar', formData)
                .then(function (response) {
                    closeLoading();
                    if (response.data.success !== 1) { toastr.error('Error al guardar'); return; }

                    toastr.success('Registrado correctamente');
                    filas.forEach(function (f) {
                        var h = buscar(f.id);
                        h.cantidad = redondear(h.cantidad + f.cantidad);
                    });
                    filas = [];
                    $('#descripcion').val('');
                    pintarDetalle();
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }
    </script>
@endsection
