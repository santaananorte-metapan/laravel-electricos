<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th style="width: 15%">Código</th>
        <th style="width: 40%">Nombre</th>
        <th style="width: 15%">Medida</th>
        <th style="width: 13%" class="text-right">Cantidad</th>
        <th style="width: 17%" class="text-center">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista as $dato)
        <tr data-medida="{{ $dato->id_medida }}" data-medida-nombre="{{ $dato->medida }}"
            data-existencia="{{ $dato->cantidad > 0 ? 'con' : 'sin' }}"
            data-texto="{{ $dato->nombre }} {{ $dato->codigo }} {{ $dato->medida }}">
            <td>{{ $dato->codigo }}</td>
            <td><strong>{{ $dato->nombre }}</strong></td>
            <td>{{ $dato->medida }}</td>
            <td class="text-right font-weight-bold {{ $dato->cantidad > 0 ? '' : 'text-danger' }}">{{ $dato->cantidad }}</td>
            <td class="text-center text-nowrap">
                <button type="button" class="btn btn-primary btn-xs" onclick="informacion({{ $dato->id }})">
                    <i class="fas fa-edit"></i> Editar
                </button>
                <button type="button" class="btn btn-danger btn-xs ml-1" onclick="infoModalDescartar({{ $dato->id }})">
                    <i class="fas fa-trash"></i> Descartar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<script>
    iniciarTabla(4, 'No hay herramientas registradas', [1, 'asc']);
</script>
