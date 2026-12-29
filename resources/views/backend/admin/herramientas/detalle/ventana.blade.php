{{-- Ventana para elegir herramientas. Recibe: limitar (true: solo lo disponible) --}}
<div class="modal fade" id="modalHerramientas" data-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fas fa-tools mr-2"></i>Agregar Herramienta</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <form onsubmit="event.preventDefault(); agregarAlDetalle();">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="filtro">Buscar</label>
                        <input type="text" class="form-control" id="filtro" autocomplete="off" maxlength="300" placeholder="Nombre o código…">
                    </div>
                    <div id="lista-herramientas" class="content">
                        <table class="table table-sm mb-0" id="tabla-herramientas">
                            <thead>
                            <tr>
                                <th>Herramienta</th>
                                <th style="width: 120px">U/M</th>
                                <th style="width: 100px" class="text-right">{{ $limitar ? 'Disponible' : 'En Bodega' }}</th>
                                <th style="width: 130px">Cantidad</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Escriba la cantidad en una o varias herramientas y presione Agregar. Se aceptan hasta 2 decimales.
                        @unless($limitar) Si no aparece, regístrela primero en <a href="{{ route('admin.inventario.herramientas.index') }}">Inventario</a>. @endunless
                    </p>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Agregar</button>
                </div>
            </form>
        </div>
    </div>
</div>
