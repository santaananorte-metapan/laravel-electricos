{{--
    Filtros de los listados de herramientas. Se aplican con Buscar o con Enter.
    Recibe: campos (cuáles mostrar) y ayuda (texto guía, opcional).
--}}
<style>
    #tabla { table-layout: fixed; }
    #tabla th, #tabla td { box-sizing: border-box; }
    #tablaDatatable .dataTables_wrapper > .row { margin: 0; }
    @media (max-width: 1699.98px) {
        .content #tablaDatatable { overflow-x: auto; }
        .content #tablaDatatable #tabla { min-width: 960px; }
        #tabla td:last-child .btn { display: block; width: 100%; margin: 3px 0 !important; }
    }
</style>

<form class="row" id="filtros" onsubmit="event.preventDefault(); aplicarFiltros();">
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-texto">Texto</label>
        <input type="text" class="form-control" id="filtro-texto" autocomplete="off" placeholder="{{ $ayuda ?? 'Herramienta, código, # de salida, persona…' }}">
    </div>
    @if(in_array('herramienta', $campos))
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-herramienta">Herramienta</label>
        <select class="form-control" id="filtro-herramienta" style="width: 100%"><option value="">Todas</option></select>
    </div>
    @endif
    @if(in_array('recibe', $campos))
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-recibe">Quien Recibe</label>
        <select class="form-control" id="filtro-recibe" style="width: 100%"><option value="">Todos</option></select>
    </div>
    @endif
    @if(in_array('entrega', $campos))
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-entrega">Quien Entrega</label>
        <select class="form-control" id="filtro-entrega" style="width: 100%"><option value="">Todos</option></select>
    </div>
    @endif
    @if(in_array('desde', $campos))
    <div class="col-6 col-md-4 col-xl-2 form-group">
        <label for="filtro-desde">Desde</label>
        <input type="date" class="form-control" id="filtro-desde">
    </div>
    @endif
    @if(in_array('hasta', $campos))
    <div class="col-6 col-md-4 col-xl-2 form-group">
        <label for="filtro-hasta">Hasta</label>
        <input type="date" class="form-control" id="filtro-hasta">
    </div>
    @endif
    @if(in_array('medida', $campos))
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-medida">Medida</label>
        <select class="form-control" id="filtro-medida" style="width: 100%"><option value="">Todas</option></select>
    </div>
    @endif
    @if(in_array('existencia', $campos))
    <div class="col-md-6 col-xl-4 form-group">
        <label for="filtro-existencia">Existencias</label>
        <select class="form-control" id="filtro-existencia" style="width: 100%">
            <option value="">Todas</option>
            <option value="con">Con existencias</option>
            <option value="sin">Sin existencias</option>
        </select>
    </div>
    @endif
    <div class="col-md-4 ml-auto form-group d-flex align-items-end">
        <button type="submit" class="btn btn-primary flex-fill mr-2"><i class="fas fa-search mr-1"></i> Buscar</button>
        <button type="button" class="btn btn-outline-secondary flex-fill" onclick="limpiarFiltros()"><i class="fas fa-eraser mr-1"></i> Limpiar</button>
    </div>
</form>
