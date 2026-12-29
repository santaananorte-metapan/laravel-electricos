{{--
    Filtros de los listados de herramientas. Recibe: ruta (de la tabla).
    Cada fila lleva data-texto y, según los filtros de la pantalla: data-fecha, data-herramientas (json id => nombre),
    data-recibe, data-entrega y data-medida (con su -nombre) y data-existencia.
--}}
<script>
    var filtros = {};    // los aplicados con Buscar; se conservan al recargar el listado

    $(function () {
        $('#filtros select').select2({
            theme: "bootstrap-5",
            language: { noResults: function () { return "Búsqueda no encontrada"; } }
        });

        $.fn.dataTable.ext.search.push(coincide);
        recargar();
    });

    function recargar() {
        $('#tablaDatatable').load("{{ $ruta }}");
    }

    // Sin mayúsculas ni tildes
    function normalizar(texto) {
        return String(texto).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    // Decide si una fila del listado se muestra
    function coincide(settings, datos, indice) {
        if (settings.nTable.id !== 'tabla') return true;

        var fila = settings.aoData[indice].nTr.dataset;
        if (filtros.herramienta && !(filtros.herramienta in JSON.parse(fila.herramientas))) return false;
        if (['recibe', 'entrega', 'medida', 'existencia'].some(function (campo) {
            return filtros[campo] && fila[campo] !== filtros[campo];
        })) return false;
        if (filtros.desde && fila.fecha < filtros.desde) return false;
        if (filtros.hasta && fila.fecha > filtros.hasta) return false;

        // Todas las palabras escritas, en cualquier orden
        var texto = normalizar(fila.texto);
        return normalizar(filtros.texto || '').split(/\s+/).every(function (palabra) { return texto.includes(palabra); });
    }

    function aplicarFiltros() {
        var nuevos = {};
        ['texto', 'herramienta', 'recibe', 'entrega', 'medida', 'existencia', 'desde', 'hasta'].forEach(function (campo) {
            nuevos[campo] = $('#filtro-' + campo).val() || '';
        });

        if (nuevos.desde && nuevos.hasta && nuevos.desde > nuevos.hasta) {
            toastr.error('La fecha Desde no puede ser mayor que Hasta');
            return;
        }

        filtros = nuevos;
        if ($.fn.DataTable.isDataTable('#tabla')) $('#tabla').DataTable().draw();
    }

    function limpiarFiltros() {
        $('#filtros input').val('');
        $('#filtros select').val('').trigger('change.select2');
        aplicarFiltros();
    }

    // Llena las listas solo con lo que hay en el listado
    function cargarOpciones() {
        ['herramienta', 'recibe', 'entrega', 'medida'].forEach(function (campo) {
            var select = $('#filtro-' + campo), elegido = select.val(), nombres = {};
            if (!select.length) return;

            $('#tabla tbody tr').each(function () {
                if (campo === 'herramienta') Object.assign(nombres, JSON.parse(this.dataset.herramientas));
                else if (this.dataset[campo]) nombres[this.dataset[campo]] = this.dataset[campo + 'Nombre'];
            });

            select.find('option:not(:first)').remove();
            Object.keys(nombres).sort(function (a, b) { return nombres[a].localeCompare(nombres[b], 'es'); })
                .forEach(function (id) { select.append(new Option(nombres[id], id)); });

            select.val(elegido in nombres ? elegido : '').trigger('change.select2');
            if (!(filtros[campo] in nombres)) filtros[campo] = '';
        });
    }

    // La llama cada tabla al cargarse. sinOrden: columna de los botones
    function iniciarTabla(sinOrden, vacia, orden) {
        cargarOpciones();

        $("#tabla").DataTable({
            "dom": "rt<'row'<'col-md-4'l><'col-md-3'i><'col-md-5'p>>",
            "order": [orden || [0, 'desc']],
            "columnDefs": [{ "targets": sinOrden, "orderable": false }],
            "autoWidth": false,
            "pagingType": "full_numbers",
            "pageLength": 25,
            "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "Todo"]],
            "language": {
                "sLengthMenu": "Mostrar _MENU_ registros",
                "sZeroRecords": "Ningún registro coincide con los filtros",
                "sEmptyTable": vacia,
                "sInfo": "_START_ al _END_ de _TOTAL_",
                "sInfoEmpty": "0 registros",
                "sInfoFiltered": "(de _MAX_ en total)",
                "sInfoThousands": ",",
                "oPaginate": { "sFirst": "Primero", "sLast": "Último", "sNext": "Siguiente", "sPrevious": "Anterior" }
            }
        });
    }
</script>
