{{-- Lista, ventana y detalle de herramientas. Recibe: herramientas, limitar. La pantalla define guardar() --}}
<script>
    var LIMITAR = @json($limitar);            // true: no deja pasar de lo disponible
    var herramientas = @json($herramientas);   // { id, nombre, codigo, medida, cantidad }
    var filas = [];                            // detalle: { id, cantidad }
    var escritas = {};                         // cantidades escritas en la ventana, por id

    $(function () {
        var hoy = new Date();
        // Fecha local (toJSON usa UTC y por la noche daría el día siguiente)
        $('#fecha').val(hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0'));

        $('#filtro').on('input', pintarHerramientas);
        $('#modalHerramientas').on('shown.bs.modal', function () { $('#filtro').trigger('focus'); });
        $('#tabla-herramientas').on('input', 'input', function () {
            escritas[this.dataset.id] = this.value;
            $(this).removeClass('is-invalid').closest('tr').toggleClass('elegida', this.value.trim() !== '');
        });

        pintarDetalle();
    });

    function escapar(texto) {
        return $('<div>').text(texto == null ? '' : texto).html();
    }

    function redondear(numero) {
        return Math.round(numero * 100) / 100;
    }

    function buscar(id) {
        return herramientas.find(function (h) { return h.id == id; });
    }

    // Al sacar: existencias menos lo que ya está en el detalle
    function libre(h) {
        var fila = LIMITAR && filas.find(function (f) { return f.id == h.id; });
        return redondear(h.cantidad - (fila ? fila.cantidad : 0));
    }

    function nombreConCodigo(h) {
        return '<strong>' + escapar(h.nombre) + '</strong>' +
            (h.codigo ? '<span class="codigo-herramienta">' + escapar(h.codigo) + '</span>' : '');
    }

    // ── Ventana de agregar ────────────────────────────────────
    function abrirModal() {
        escritas = {};
        $('#filtro').val('');
        pintarHerramientas();
        $('#modalHerramientas').modal('show');
    }

    function pintarHerramientas() {
        var filtro = $('#filtro').val().trim().toLowerCase();
        var disponibles = herramientas.filter(function (h) { return !LIMITAR || libre(h) > 0; });
        var visibles = disponibles.filter(function (h) {
            return (h.nombre + ' ' + (h.codigo || '')).toLowerCase().includes(filtro);
        });

        $('#tabla-herramientas tbody').html(visibles.map(function (h) {
            var escrita = escritas[h.id] || '';
            return '<tr class="' + (escrita.trim() ? 'elegida' : '') + '">' +
                '<td>' + nombreConCodigo(h) + '</td>' +
                '<td>' + escapar(h.medida) + '</td>' +
                '<td class="text-right font-weight-bold">' + libre(h).toLocaleString('en-US') + '</td>' +
                '<td><input type="text" inputmode="decimal" class="form-control form-control-sm text-right" autocomplete="off" maxlength="12" ' +
                'placeholder="0" data-id="' + h.id + '" value="' + escapar(escrita).replace(/"/g, '&quot;') + '" ' +
                'aria-label="Cantidad"></td></tr>';
        }).join('') || '<tr><td colspan="4" class="text-center text-muted py-4">' +
            (disponibles.length ? 'Ninguna herramienta coincide con la búsqueda.' : (LIMITAR ? 'No hay herramientas disponibles.' : 'No hay herramientas registradas.')) + '</td></tr>');
    }

    function agregarAlDetalle() {
        var nuevas = [], error = null;

        Object.keys(escritas).forEach(function (id) {
            var texto = escritas[id].trim().replace(',', '.');
            if (!texto || error) return;

            var h = buscar(id), mensaje = null;
            if (!/^(\d+(\.\d{1,2})?|\.\d{1,2})$/.test(texto) || Number(texto) <= 0) mensaje = 'escriba una cantidad mayor que cero, con máximo 2 decimales';
            else if (LIMITAR && Number(texto) > libre(h)) mensaje = 'solo hay ' + libre(h) + ' disponibles';
            else if (Number(texto) > 1000000) mensaje = 'la cantidad máxima es 1 millón';

            if (mensaje) { error = { id: id, texto: h.nombre + ': ' + mensaje }; return; }
            nuevas.push({ id: h.id, cantidad: Number(texto) });
        });

        if (error) {
            // El filtro puede estar ocultando la herramienta con el error
            if (!$('#tabla-herramientas input[data-id="' + error.id + '"]').length) { $('#filtro').val(''); pintarHerramientas(); }
            $('#tabla-herramientas input[data-id="' + error.id + '"]').addClass('is-invalid').trigger('focus');
            toastr.error(escapar(error.texto));
            return;
        }
        if (!nuevas.length) { toastr.error('Escriba la cantidad de al menos una herramienta'); return; }

        nuevas.forEach(function (n) {
            var existente = filas.find(function (f) { return f.id == n.id; });
            if (existente) existente.cantidad = redondear(existente.cantidad + n.cantidad);
            else filas.push(n);
        });

        pintarDetalle();
        $('#modalHerramientas').modal('hide');
        toastr.success('Agregado al detalle');
    }

    // ── Detalle ───────────────────────────────────────────────
    function borrarFila(indice) {
        filas.splice(indice, 1);
        pintarDetalle();
    }

    function pintarDetalle() {
        $('#matriz tbody').html(filas.map(function (f, i) {
            var h = buscar(f.id);
            return '<tr>' +
                '<td class="text-center text-muted">' + (i + 1) + '</td>' +
                '<td>' + nombreConCodigo(h) + '</td>' +
                '<td>' + escapar(h.medida) + '</td>' +
                '<td class="text-right font-weight-bold">' + f.cantidad.toLocaleString('en-US') + '</td>' +
                '<td class="text-center"><button type="button" class="btn btn-danger btn-xs" onclick="borrarFila(' + i + ')">' +
                '<i class="fas fa-trash"></i> Borrar</button></td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-center text-muted py-5"><i class="fas fa-tools fa-2x mb-2 d-block"></i>' +
            'Aún no hay herramientas. Use «Agregar Herramienta».</td></tr>');

        $('#contador-filas').text(filas.length + (filas.length === 1 ? ' ítem' : ' ítems'));
        $('#btn-guardar').prop('disabled', !filas.length);
    }
</script>
