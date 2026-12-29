@extends('backend.plantilla')

@section('titulo', 'Registrar Salida de Herramienta')

@section('css-pagina')
    @include('backend.admin.herramientas.detalle.estilos')
@endsection

@section('content')

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>Información de salida</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="fecha">Fecha <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fecha">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="num-salida"># de Salida (Opcional)</label>
                            <input type="text" class="form-control" autocomplete="off" maxlength="100" id="num-salida" placeholder="Ej: 001">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="select-entrega">Quien Entrega <span class="text-danger">*</span></label>
                            <select class="form-control" id="select-entrega" style="width: 100%">
                                <option value="">Seleccionar</option>
                                @foreach($arrayEntrega as $sel)
                                    <option value="{{ $sel->id }}" @selected(count($arrayEntrega) === 1)>{{ $sel->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="select-recibe">Quien Recibe <span class="text-danger">*</span></label>
                            <select class="form-control" id="select-recibe" style="width: 100%">
                                <option value="">Seleccionar</option>
                                @foreach($arrayRecibe as $sel)
                                    <option value="{{ $sel->id }}" @selected(count($arrayRecibe) === 1)>{{ $sel->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 form-group mb-0">
                            <label for="descripcion">Descripción (Opcional)</label>
                            <input type="text" class="form-control" autocomplete="off" maxlength="800" id="descripcion" placeholder="Descripción de la salida…">
                        </div>
                    </div>
                </div>
            </div>

            @include('backend.admin.herramientas.detalle.tabla', ['titulo' => 'Detalle de salida', 'boton' => 'Guardar Salida'])
        </div>
    </section>

    @include('backend.admin.herramientas.detalle.ventana', ['limitar' => true])
@endsection

@section('archivos-js')
    @include('backend.admin.herramientas.detalle.funciones', ['limitar' => true])

    <script>
        $(function () {
            $('#select-entrega, #select-recibe').select2({
                theme: 'bootstrap-5',
                language: { noResults: function () { return 'Búsqueda no encontrada'; } }
            });
        });

        // ── Guardar ───────────────────────────────────────────────
        function guardar() {
            if (!$('#fecha').val()) { toastr.error('Fecha es requerida'); return; }
            if (!$('#select-entrega').val()) { toastr.error('Seleccione quién entrega'); return; }
            if (!$('#select-recibe').val()) { toastr.error('Seleccione quién recibe'); return; }
            if (!filas.length) { toastr.error('Agregue al menos una herramienta'); return; }

            var formData = new FormData();
            formData.append('fecha', $('#fecha').val());
            formData.append('descripcion', $('#descripcion').val());
            formData.append('quienrecibe', $('#select-recibe').val());
            formData.append('quienentrega', $('#select-entrega').val());
            formData.append('numerosalida', $('#num-salida').val());
            filas.forEach(function (f) {
                formData.append('salida[]', f.cantidad);
                formData.append('identrada[]', f.id);
            });

            openLoading();
            axios.post(url + '/salida/herramienta/a/usuario', formData)
                .then(function (response) {
                    closeLoading();
                    var r = response.data;

                    if (r.success === 2) {
                        toastr.success('Registrado correctamente');
                        filas.forEach(function (f) {
                            var h = buscar(f.id);
                            h.cantidad = redondear(h.cantidad - f.cantidad);
                        });
                        filas = [];
                        $('#descripcion, #num-salida').val('');
                        pintarDetalle();
                    } else if (r.success === 1) {
                        // Alguien más sacó de esta herramienta mientras tanto
                        var h = buscar(filas[r.fila].id);
                        h.cantidad = Number(r.cantidad);
                        Swal.fire({
                            title: 'Cantidad no disponible',
                            html: '<b>' + escapar(h.nombre) + '</b><br><br>Solicitado: <b>' + filas[r.fila].cantidad + '</b><br>Disponible: <b>' + h.cantidad + '</b>',
                            icon: 'warning',
                            confirmButtonColor: '#2156af',
                            confirmButtonText: 'Entendido'
                        });
                    } else {
                        toastr.error('Error al guardar');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Error al guardar');
                });
        }
    </script>
@endsection
