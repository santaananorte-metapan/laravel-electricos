<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th style="width: 10%">Fecha</th>
        <th style="width: 10%"># Salida</th>
        <th style="width: 21%">Herramientas</th>
        <th style="width: 14%">Quien Recibe</th>
        <th style="width: 14%">Quien Entrega</th>
        <th style="width: 14%">Descripción</th>
        <th style="width: 17%" class="text-center">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista as $dato)
        <tr data-fecha="{{ $dato->fecha }}"
            data-herramientas="{{ json_encode($dato->detalle->mapWithKeys(fn ($d) => [$d->id_herramienta => $d->nombre . ($d->codigo ? ' (' . $d->codigo . ')' : '')]), JSON_FORCE_OBJECT) }}"
            data-recibe="{{ $dato->quien_recibe }}" data-recibe-nombre="{{ $dato->nomrecibe }}"
            data-entrega="{{ $dato->quien_entrega }}" data-entrega-nombre="{{ $dato->nomentrega }}"
            data-texto="{{ implode(' ', [$dato->detalle->map(fn ($d) => $d->nombre . ' ' . $d->codigo)->implode(' '), $dato->num_salida, $dato->nomrecibe, $dato->nomentrega, $dato->descripcion, $dato->fechaFormat]) }}">
            <td data-order="{{ $dato->fecha }}">{{ $dato->fechaFormat }}</td>
            <td>{{ $dato->num_salida }}</td>
            <td>
                @foreach($dato->detalle->take(3) as $d)
                    <div><strong>{{ $d->cantidad }}</strong> × {{ $d->nombre }}</div>
                @endforeach
                @if($dato->detalle->count() > 3)<small class="text-muted">y {{ $dato->detalle->count() - 3 }} más</small>@endif
            </td>
            <td>{{ $dato->nomrecibe }}</td>
            <td>{{ $dato->nomentrega }}</td>
            <td>{{ $dato->descripcion }}</td>
            <td class="text-center text-nowrap">
                <button type="button" class="btn btn-primary btn-xs" onclick="informacion({{ $dato->id }})">
                    <i class="fas fa-edit"></i> Editar
                </button>
                <button type="button" class="btn btn-success btn-xs ml-1" onclick="detalleHistorial({{ $dato->id }})">
                    <i class="fas fa-eye"></i> Detalle
                </button>
                <button type="button" class="btn btn-danger btn-xs ml-1" onclick="borrar({{ $dato->id }})">
                    <i class="fas fa-trash"></i> Borrar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<script>
    iniciarTabla(6, 'No hay salidas de herramientas');
</script>
