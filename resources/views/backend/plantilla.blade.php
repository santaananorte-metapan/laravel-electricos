{{--
    Plantilla de todas las pantallas del panel (menú en config/adminlte.php, estilos en css/panel.css).
    Cada pantalla define: titulo, botones (opcional), css-pagina (opcional), content y archivos-js.
--}}
@extends('adminlte::page')

@section('title')@yield('titulo')@endsection

@section('content_header')
    <div class="encabezado-panel">
        <h1>@yield('titulo')</h1>
        @hasSection('botones')
            <div class="botones">@yield('botones')</div>
        @endif
    </div>
@endsection

@section('content_top_nav_right')
    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i> {{ auth()->user()->nombre }}
        </span>
    </li>
@endsection

@section('css')
    <link rel="icon" type="image/png" href="{{ asset('images/escudo-blanco.png') }}">
    <link href="{{ asset('css/dataTables.bootstrap4.css') }}" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" rel="stylesheet">
    @yield('css-pagina')
    <link href="{{ asset('css/panel.css') }}?v={{ filemtime(public_path('css/panel.css')) }}" rel="stylesheet">
@endsection

@section('js')
    {{-- Cerrar sesión desde el menú: se envía por POST con el token CSRF --}}
    <form id="form-cerrar-sesion" action="{{ route('admin.logout') }}" method="POST" style="display:none">@csrf</form>

    <script>
        // Raíz de las peticiones: sirve en local y cuando el sistema está dentro de una carpeta
        var url = "{{ url('/admin') }}";

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#menu-cerrar-sesion')) return;
            e.preventDefault();
            document.getElementById('form-cerrar-sesion').submit();
        });
    </script>
    <script src="{{ asset('js/jquery.dataTables.js') }}"></script>
    <script src="{{ asset('js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>
    @yield('archivos-js')
@endsection
