{{-- Tarjeta con las herramientas agregadas. Recibe: titulo, boton --}}
<div class="card">
    <div class="card-header cabecera-accion">
        <h3 class="card-title"><i class="fas fa-list mr-2"></i>{{ $titulo }} <span class="contador" id="contador-filas"></span></h3>
        <button type="button" class="btn btn-light btn-sm" onclick="abrirModal()">
            <i class="fas fa-plus mr-1"></i> Agregar Herramienta
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0" id="matriz">
            <thead>
            <tr>
                <th style="width: 50px" class="text-center">#</th>
                <th>Herramienta</th>
                <th style="width: 140px">U/M</th>
                <th style="width: 120px" class="text-right">Cantidad</th>
                <th style="width: 110px" class="text-center">Opciones</th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div class="card-body text-right">
        <button type="button" class="btn btn-success" id="btn-guardar" onclick="guardar()">
            <i class="fas fa-save mr-1"></i> {{ $boton }}
        </button>
    </div>
</div>
