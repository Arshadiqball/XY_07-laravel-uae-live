<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1"> -->
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> -->
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0"/> -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <title>TapGo</title>
    <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('table/img/favicon/apple-icon-57x57.png') }}">
    <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('table/img/favicon/apple-icon-60x60.png') }}">
    <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('table/img/favicon/apple-icon-72x72.png') }}">
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('table/img/favicon/apple-icon-76x76.png') }}">
    <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('table/img/favicon/apple-icon-114x114.png') }}">
    <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('table/img/favicon/apple-icon-120x120.png') }}">
    <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('table/img/favicon/apple-icon-144x144.png') }}">
    <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('table/img/favicon/apple-icon-152x152.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('table/img/favicon/apple-icon-180x180.png') }}">
    <link rel="icon" type="image/png" sizes="192x192"  href="{{ asset('table/img/favicon/android-icon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('table/img/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('table/img/favicon/favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('table/img/favicon/favicon-16x16.png') }}">
    <link rel="manifest" href="{{ asset('table/img/favicon/manifest.json') }}">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="{{ asset('table/img/favicon/ms-icon-144x144.png') }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="{{ asset('table/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('table/css/custom.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
    body {
      touch-action: pan-x pan-y;
      overflow-x: hidden;
    }
</style>
    @yield('style')
</head>
<body>
@yield('content')

<!-- Categories Modal -->
<div class="modal fade" id="langModal" tabindex="-1" aria-labelledby="langModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="langModalLabel">Language</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action active" aria-current="true">English</a>
                    <a href="#" class="list-group-item list-group-item-action">Arabic</a>
                    <!-- <a href="menu.html" class="list-group-item list-group-item-action">Spanish</a> -->
                </div>
            </div>
        </div>
    </div>
</div>
@yield('script_payment')
<script src="{{ asset("table/js/popper.min.js") }}"></script>
<script src="{{ asset("table/js/bootstrap.bundle.min.js") }}"></script>
<script src="{{ asset('table/js/jquery-3.7.1.min.js') }}" language="javascript"></script>
<script language="javascript">
    @if(isset($id))
        let tableId = "{{ $id }}";
    @endif
    @if (request()->is('*pay-bill*'))
    @else
    let URL     = " {{ url("/") }}";
    @endif
</script>
<script src="{{ asset("table/js/script.js") }}" type="text/javascript" language="javascript"></script>
<script>
    // Prevent zoom on focus event for input and button elements
    document.querySelectorAll('input, button').forEach(function (element) {
      element.addEventListener('focus', function () {
        // Disables zoom on input fields and buttons when focused
        document.body.style.zoom = 1;
      });

      element.addEventListener('blur', function () {
        // Resets zoom when focus is lost
        document.body.style.zoom = ''; 
      });
    });
  </script>
@yield('script')
</body>
</html>