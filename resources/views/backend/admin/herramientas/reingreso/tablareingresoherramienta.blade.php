<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th style="width: 9%">Fecha</th>
        <th style="width: 9%"># Salida</th>
        <th style="width: 17%">Herramienta</th>
        <th style="width: 13%">Quien Recibe</th>
        <th style="width: 13%">Quien Entrega</th>
        <th style="width: 13%">Descripción</th>
        <th style="width: 11%" class="text-right">Pendiente</th>
        <th style="width: 15%" class="text-center">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listado as $dato)
        <tr data-fecha="{{ $dato->fecha }}" data-pendiente="{{ $dato->cantidad }}"
            data-herramientas="{{ json_encode([$dato->id_herramienta => $dato->nomherra . ($dato->codigo ? ' (' . $dato->codigo . ')' : '')], JSON_FORCE_OBJECT) }}"
            data-recibe="{{ $dato->idrecibe }}" data-recibe-nombre="{{ $dato->quienrecibe }}"
            data-entrega="{{ $dato->identrega }}" data-entrega-nombre="{{ $dato->quienentrega }}"
            data-texto="{{ implode(' ', [$dato->nomherra, '(' . $dato->codigo . ')', $dato->num_salida, $dato->quienrecibe, $dato->quienentrega, $dato->descripcion, $dato->fechaFormat]) }}">
            <td data-order="{{ $dato->fecha }}">{{ $dato->fechaFormat }}</td>
            <td>{{ $dato->num_salida }}</td>
            <td>
                <strong>{{ $dato->nomherra }}</strong>
                @if($dato->codigo)<small class="d-block text-muted">{{ $dato->codigo }}</small>@endif
            </td>
            <td>{{ $dato->quienrecibe }}</td>
            <td>{{ $dato->quienentrega }}</td>
            <td>{{ $dato->descripcion }}</td>
            <td class="text-right font-weight-bold">{{ $dato->cantidad }}</td>
            <td class="text-center text-nowrap">
                <button type="button" class="btn btn-success btn-xs" onclick="modalReingreso({{ $dato->id }})">
                    <i class="fas fa-undo"></i> Reingreso
                </button>
                <button type="button" class="btn btn-danger btn-xs ml-1" onclick="modalDescartar({{ $dato->id }})">
                    <i class="fas fa-trash"></i> Descartar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<script>
    iniciarTabla(7, 'No hay herramientas pendientes de reingreso');
</script>
