<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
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
</head>
<body>


<section>
    <div class="container">
        <div class="banner-area one-screen-height d-flex justify-content-between align-items-stretch flex-column">

            <div class="mb-3 text-center mt-3">
                <img style="max-width: 200px; margin: 0 auto;" src="{{ $logo }}" class="img-fluid rounded" alt="...">
                <h3 class="mt-2">{{ $restaurantName }}</h3>
            </div>

            <div>
                @if(session()->get("order_type") == "table-pre-book")
                    <a href="{{ route('table.booking', ['id'=>$id]) }}" class="btn btn-primary w-100 btn-lg rounded-1 mb-3"><i class="bi bi-journal-medical me-3"></i>Table Booking</a>
                @else
                    @if(empty($order_id))
                        <a href="{{ route('table.menu',["tableId"=>$id]) }}" class="btn btn-primary w-100 btn-lg rounded-1 mb-3"><i class="bi bi-journal-medical me-3"></i> Start Order</a>
                    @else
                        <a href="{{ route('pay.bill', ['id'=>session()->get("identifier")]) }}" class="btn btn-primary w-100 btn-lg rounded-1 mb-3"><i class="bi bi-cash me-3"></i> Pay Now <b>(AED
                                {{ $order_total }})</b> </a>
                        <a href="{{ route('table.menu',["tableId"=>$id]) }}" class="btn btn-outline-primary w-100 btn-lg rounded-1 mb-3"><i class="bi bi-journal-medical me-3"></i> View Menu</a>
                    @endif

                    <!--@if(session()->get("order_type") == "table")-->
                    <!--    <button class="btn btn-outline-primary w-100 btn-lg rounded-1 mb-3 call-waiter-btn" onclick="callWaiter({{ $id }})"><i class="bi bi-bell me-3"></i> Call Waiter</button>-->
                    <!--@endif-->
                @endif

            </div>

            <div>
                <div class="d-flex justify-content-center mt-3">
                    {{--<button type="button" data-bs-toggle="modal" data-bs-target="#langModal" class="btn btn-outline-primary mb-3 btn-lg rounded-1 btn-sm"><i class="bi bi-globe me-2"></i> Eng</button>--}}
                    <a href="#" class="d-inline-block ms-3 mb-3"><img style="height: 24px; " src="{{ asset('table/img/tapgo.png') }}" alt=""></a>
                </div>
                <p class="text-center">by using Tapgo you accept our
                    <a href="{{ route('terms.and.conditions') }}" class="link-info link-offset-2 link-underline link-underline-opacity-0">Terms and Conditions</a></p>
            </div>

        </div>
    </div>
</section>

@if(session()->get("order_type") == "table")
                        <button class="btn btn-outline-primary w-100 btn-lg rounded-1 mb-3 call-waiter-btn" onclick="callWaiter({{ $id }})" style="border-radius: 8px !important;"><i class="bi bi-bell me-3"></i> Call Waiter</button>
                    @endif
<style>
    .pulse {
        animation: pulse-animation 2s infinite;
    }

    @keyframes pulse-animation {
        0% {
            box-shadow: 0 0 0 0px rgba(240, 21, 67, 0.5);
        }
        100% {
            box-shadow: 0 0 0 20px rgba(240, 21, 67, 0);
        }
    }
</style>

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
<script src="{{ asset('table/js/popper.min.js') }}"></script>
<script src="{{ asset('table/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('table/js/jquery-3.7.1.min.js') }}" language="javascript"></script>
<script src="{{ asset('table/js/script.js') }}" language="javascript"></script>
<script language="javascript" type="text/javascript">
    function callWaiter(id) {
        $.ajax({
            url: "{{ route('table.call.waiter') }}",
            type: "POST",
            dataType: "json",
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                id: id
            },
            success: function (response) {
                console.log(response);
                toast(response.message);
            }
        });
    }
</script>
</body>
</html>