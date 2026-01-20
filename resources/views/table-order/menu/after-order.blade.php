@extends('table-order.layout.table-order')
@section('content')
    <section>
        <div class="container">
            <div class="banner-area one-screen-height d-flex justify-content-between align-items-stretch flex-column">

                <div class="mb-3 text-center mt-3">
                    <img style="max-width: 200px; margin: 0 auto;" src="{{ $logo }}" class="img-fluid" alt="...">
                    <h3 class="mt-2">{{ $restaurantName }}</h3>
                </div>

                <div>
                    <a href="#" class="btn btn-primary w-100 btn-lg rounded-pill mb-3" id="payNowButton"><i class="bi bi-cash me-3"></i> Pay Now <b class="price-show" id="price-show"></b> </a>
                    <a href="{{ route('table.menu',["tableId"=>$id]) }}" class="btn btn-outline-primary w-100 btn-lg rounded-pill mb-3"><i class="bi bi-journal-medical me-3"></i> View menu</a>
                    <a href="#" class="btn btn-outline-primary w-100 btn-lg rounded-pill mb-3"><i class="bi bi-bell me-3"></i> Call Waiter</a>
                </div>

                <div>
                    <div class="d-flex justify-content-center mt-3">
                        <button type="button" data-bs-toggle="modal" data-bs-target="#langModal" class="btn btn-outline-primary mb-3 btn-lg rounded-pill btn-sm"><i class="bi bi-globe me-2"></i> Eng</button>
                        <a href="#" class="d-inline-block ms-3"><img style="height: 24px; " src="{{ asset('table/img/tapgo.png') }}" alt=""></a>
                    </div>
                    <p class="text-center">by using Tapgo you accept our <a href="{{ route('terms.and.conditions') }}" class="link-info link-offset-2 link-underline link-underline-opacity-0">Terms and Conditions</a></p>
                </div>

            </div>
        </div>
    </section>
@endsection
@section('script')
    <script type="text/javascript" language="javascript">
        document.addEventListener("DOMContentLoaded", () => {
            loadAmountOrderPage();
        });
    </script>
@endsection