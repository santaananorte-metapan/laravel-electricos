    <style>
        .cabecera-accion { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; }
        .cabecera-accion::after { display: none; }
        .contador { background: rgba(255, 255, 255, .2); border-radius: 20px; padding: 2px 12px; font-size: 12px; margin-left: .5rem; }
        .codigo-herramienta { display: block; font-size: 12px; font-weight: 400; color: #6c757d; }
        .content table#matriz { min-width: 560px; }
        #lista-herramientas { max-height: 50vh; overflow: auto; border: 1px solid #dee2e6; border-radius: 6px; }
        #tabla-herramientas thead th { position: sticky; top: 0; z-index: 1; border-top: 0; }
        #tabla-herramientas tbody tr.elegida { background: #eaf0fb; }
        /* En el teléfono se oculta la medida para que quepa la cantidad */
        @media (max-width: 575.98px) {
            .content table#matriz { min-width: 0; }
            #matriz th:nth-child(3), #matriz td:nth-child(3) { display: none; }
            #matriz th, #matriz td { padding: .6rem .4rem; }
            #matriz th:nth-child(1) { width: 32px !important; }
            #matriz th:nth-child(4), #matriz th:nth-child(5) { width: 82px !important; }
            #tabla-herramientas th:nth-child(2), #tabla-herramientas td:nth-child(2) { display: none; }
            #tabla-herramientas th:nth-child(3), #tabla-herramientas th:nth-child(4) { width: 90px !important; }
        }
    </style>
