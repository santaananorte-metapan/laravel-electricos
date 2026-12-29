@extends('backend.plantilla')

@section('titulo', 'Historial de Entradas de Herramientas')

@section('content')

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Listado</h3>
                </div>
                <div class="card-body">
                    @include('backend.admin.herramientas.filtros.formulario', ['campos' => ['herramienta', 'desde', 'hasta'], 'ayuda' => 'Herramienta, código, descripción…'])

                    <div id="tablaDatatable"></div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="modalEditar" data-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fas fa-edit mr-2"></i>Editar Entrada</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <form onsubmit="event.preventDefault(); editar();">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="fecha-editar">Fecha <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="fecha-editar">
                            </div>
                            <div class="col-md-8 form-group">
                                <label for="descripcion-editar">Descripción (Opcional)</label>
                                <input type="text" class="form-control" id="descripcion-editar" autocomplete="off" maxlength="800">
                            </div>
                        </div>
                        <div class="table-responsive content">
                            <table class="table table-sm mb-0" id="tabla-editar">
                                <thead>
                                <tr>
                                    <th>Herramienta</th>
                                    <th style="width: 130px">Cantidad</th>
                                    <th style="width: 60px"></th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <p class="text-muted small mt-2 mb-0">Al cambiar o quitar cantidades se ajustan las existencias de la bodega.</p>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('archivos-js')
    @include('backend.admin.herramientas.filtros.funciones', ['ruta' => url('/admin/historial/entrada/herramienta/tabla')])

    <script>
        var idEditar = null;

        function escapar(texto) {
            return $('<div>').text(texto == null ? '' : texto).html();
        }

        function informacion(id) {
            openLoading();
            axios.post(url + '/historial/entrada/herramienta/informacion', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success !== 1) { toastr.error('Información no encontrada'); return; }

                    var info = response.data.info;
                    idEditar = id;
                    $('#fecha-editar').val(info.fecha);
                    $('#descripcion-editar').val(info.descripcion);
                    $('#tabla-editar tbody').html(response.data.detalle.map(function (d) {
                        return '<tr>' +
                            '<td><strong>' + escapar(d.nombre) + '</strong>' + (d.codigo ? '<small class="d-block text-muted">' + escapar(d.codigo) + '</small>' : '') + '</td>' +
                            '<td><input type="text" inputmode="decimal" class="form-control form-control-sm text-right" autocomplete="off" maxlength="12" ' +
                            'data-id="' + Number(d.id) + '" value="' + Number(d.cantidad) + '" aria-label="Cantidad"></td>' +
                            '<td class="text-center"><button type="button" class="btn btn-danger btn-xs" title="Quitar" onclick="quitarFila(this)"><i class="fas fa-trash"></i></button></td></tr>';
                    }).join(''));
                    $('#modalEditar').modal('show');
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function quitarFila(boton) {
            if ($('#tabla-editar tbody tr').length === 1) {
                toastr.error('La entrada debe tener al menos una herramienta. Para eliminarla use Borrar en el listado.');
                return;
            }
            $(boton).closest('tr').remove();
        }

        function editar() {
            if (!$('#fecha-editar').val()) { toastr.error('Fecha es requerida'); return; }

            var formData = new FormData(), valido = true;
            formData.append('id', idEditar);
            formData.append('fecha', $('#fecha-editar').val());
            formData.append('descripcion', $('#descripcion-editar').val());

            $('#tabla-editar tbody input').each(function () {
                var cantidad = this.value.trim().replace(',', '.');
                var correcta = /^(\d+(\.\d{1,2})?|\.\d{1,2})$/.test(cantidad) && Number(cantidad) > 0 && Number(cantidad) <= 1000000;
                $(this).toggleClass('is-invalid', !correcta);
                valido = valido && correcta;
                formData.append('iddetalle[]', this.dataset.id);
                formData.append('cantidad[]', cantidad);
            });

            if (!valido) { toastr.error('Escriba cantidades mayores que cero, con máximo 2 decimales'); return; }

            enviar('/historial/entrada/herramienta/actualizar', formData, 'Actualizado correctamente');
        }

        function borrar(id) {
            Swal.fire({
                title: '¿Borrar esta entrada?',
                text: 'Se restarán de la bodega las cantidades que ingresó. No se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, borrar'
            }).then(function (result) {
                if (result.isConfirmed) enviar('/historial/entrada/herramienta/borrar', { id: id }, 'Entrada borrada');
            });
        }

        function enviar(ruta, datos, mensaje) {
            openLoading();
            axios.post(url + ruta, datos)
                .then(function (response) {
                    closeLoading();
                    var r = response.data;

                    if (r.success === 1) {
                        toastr.success(mensaje);
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else if (r.success === 3) {
                        Swal.fire({
                            title: 'No hay suficientes en bodega',
                            html: '<b>' + escapar(r.nombre) + '</b><br><br>Hay que restar: <b>' + Number(r.restar) + '</b><br>En bodega: <b>' + Number(r.cantidad) + '</b><br><br>' +
                                'El resto ya salió o fue descartado.',
                            icon: 'warning',
                            confirmButtonColor: '#2156af',
                            confirmButtonText: 'Entendido'
                        });
                    } else {
                        toastr.error('No se pudo completar la acción');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('No se pudo completar la acción');
                });
        }
    </script>
@endsection
