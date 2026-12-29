<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th style="width: 12%">Fecha</th>
        <th style="width: 41%">Herramientas</th>
        <th style="width: 30%">Descripción</th>
        <th style="width: 17%" class="text-center">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista as $dato)
        <tr data-fecha="{{ $dato->fecha }}"
            data-herramientas="{{ json_encode($dato->detalle->mapWithKeys(fn ($d) => [$d->id_herramienta => $d->nombre . ($d->codigo ? ' (' . $d->codigo . ')' : '')]), JSON_FORCE_OBJECT) }}"
            data-texto="{{ implode(' ', [$dato->detalle->map(fn ($d) => $d->nombre . ' ' . $d->codigo)->implode(' '), $dato->descripcion, $dato->fechaFormat]) }}">
            <td data-order="{{ $dato->fecha }}">{{ $dato->fechaFormat }}</td>
            <td>
                @foreach($dato->detalle as $d)
                    <div><strong>{{ $d->cantidad }}</strong> × {{ $d->nombre }}</div>
                @endforeach
            </td>
            <td>{{ $dato->descripcion }}</td>
            <td class="text-center text-nowrap">
                <button type="button" class="btn btn-primary btn-xs" onclick="informacion({{ $dato->id }})">
                    <i class="fas fa-edit"></i> Editar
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
    iniciarTabla(3, 'No hay entradas de herramientas');
</script>
