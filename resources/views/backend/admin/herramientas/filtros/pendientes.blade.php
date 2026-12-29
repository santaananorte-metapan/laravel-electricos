{{--
    Lista de herramientas con su total pendiente, bajo el filtro Texto.
    Cada fila del listado lleva data-herramientas (json id => nombre) y data-pendiente.
--}}
<style>
    #lista-pendientes { display: none; position: absolute; z-index: 1000; max-height: 320px; overflow-y: auto; box-shadow: 0 6px 18px rgba(0, 0, 0, .18); }
    #lista-pendientes .list-group-item { padding: 8px 12px; cursor: pointer; }
    #lista-pendientes .activa { background: #e8f0fe; }
</style>

<script>
    $(function () {
        var campo = $('#filtro-texto');
        var lista = $('<div id="lista-pendientes" class="list-group">').insertAfter(campo);

        // Suma lo pendiente de cada herramienta en todo el listado
        function pendientes() {
            var total = {};
            if (!$.fn.DataTable.isDataTable('#tabla')) return [];

            $('#tabla').DataTable().rows().nodes().each(function (fila) {
                var herramientas = JSON.parse(fila.dataset.herramientas);
                Object.keys(herramientas).forEach(function (id) {
                    total[id] = total[id] || { nombre: herramientas[id], cantidad: 0, salidas: 0 };
                    total[id].cantidad += Number(fila.dataset.pendiente);
                    total[id].salidas++;
                });
            });

            return Object.values(total).sort(function (a, b) { return a.nombre.localeCompare(b.nombre, 'es'); });
        }

        function mostrar(todas) {
            var palabras = todas ? [] : normalizar(campo.val()).split(/\s+/);

            lista.empty();
            pendientes().filter(function (h) {
                return palabras.every(function (palabra) { return normalizar(h.nombre).includes(palabra); });
            }).forEach(function (h) {
                $('<div class="list-group-item d-flex justify-content-between align-items-center">')
                    .append($('<span class="mr-2">').text(h.nombre)
                        .append($('<small class="d-block text-muted">').text(h.salidas === 1 ? 'En 1 salida' : 'En ' + h.salidas + ' salidas')))
                    .append($('<span class="badge badge-primary">').text(Number(h.cantidad.toFixed(2)) + ' pend.'))
                    .data('nombre', h.nombre)
                    .appendTo(lista);
            });

            lista.css({ width: campo.outerWidth(), left: campo.position().left, top: campo.position().top + campo.outerHeight() + 2 })
                .toggle(lista.children().length > 0);
        }

        function elegir(opcion) {
            campo.val(opcion.data('nombre'));
            $('#filtro-herramienta').val('').trigger('change.select2');
            lista.hide();
            aplicarFiltros();
        }

        campo.on('focus click', function () { if (!lista.is(':visible')) mostrar(true); })
            .on('input', function () { mostrar(false); })
            .on('blur', function () { lista.hide(); })
            .on('keydown', function (e) {
                if (e.key === 'Escape') lista.hide();
                if (!lista.is(':visible')) return;

                var opciones = lista.children(), actual = opciones.index(lista.children('.activa'));
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    actual = e.key === 'ArrowDown' ? Math.min(actual + 1, opciones.length - 1) : Math.max(actual - 1, 0);
                    opciones.removeClass('activa').eq(actual).addClass('activa')[0].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter' && actual >= 0) {
                    e.preventDefault();
                    elegir(opciones.eq(actual));
                }
            });

        // mousedown evita que el campo pierda el foco antes del clic
        lista.on('mousedown', function (e) { e.preventDefault(); })
            .on('click', '.list-group-item', function () { elegir($(this)); });
        $('#filtros').on('submit', function () { lista.hide(); });
    });
</script>
