@extends('table-order.layout.table-order')
@section('content')
    <header>
        <nav class="navbar navbar-expand-lg bg-body-tertiary">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <a onclick="window.history.back()" class="btn btn-primary rounded-circle me-3"><i class="bi bi-arrow-left"></i></a>
                    <h3 class="mb-0">Pay the Bill</h3>
                </div>
            </div>
        </nav>
    </header>
    <input type="hidden" id="service_fee" name="service_fee" value="{{$serviceFee}}">
    <input type="hidden" id="tipamount" name="tipamount" value="{{ $tip }}">
    <input type="hidden" id="tiptype" name="tiptype" value="">
    @if($order_type == "drive")
    <div class="container-fluid">
        <div class="card text-bg-light mb-3 mt-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <p class="mb-0">Customer name:</p>
                    <h6 class="mb-0">{{ $vehicle['customer_name'] }}</h6>
                </div>
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <p class="mb-0">Mobile number:</p>
                    <h6 class="mb-0">{{ $vehicle['customer_phone'] }}</h6>
                </div>
                <div class="d-flex justify-content-center align-items-center">
                    <img src="{{ $vehicle['brand_logo'] }}" class="me-3" height="80px" width="80px" alt="">
                    <div class="numplate box-shadow d-flex justify-content-center align-items-center card flex-row">
                        <span id="categoryView" style="background-color: #c61312;" class="categ text-white rounded-start h3 mb-0 fw-bold p-2">{{ $vehicle['category'] }}</span>
                        <img  id="regionView" src="{{ $vehicle['city_logo'] }}" class="mx-2" height="30px" alt="">
                        <span id="plateNoView" class="pnumber h3 mb-0 fw-bold p-2">{{ $vehicle['plate_number'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
    <div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden pay-box-full">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                @if($order_type == "table")
                    <h6 class="mb-2 fst-normal">Table:</h6>
                    <h6 class="mb-2">{{ $table->name }}</h6>
                @endif
            </div>

            @if($order_type == "table")
                <table class="table mt-4 mb-0 table-borderless border-bottom border-top py-2">
                    <tbody>
                    @foreach($cart as $item)
                        <tr>
                            <td colspan="2" scope="row" style="padding: .5rem 0rem;">
                                <p class="mb-0"><span class="qty-bdg">{{ $item->quantity }}X</span> {{$item->product->product_name}}</p>
                                <!--<p class="mb-0"><span class="qty-bdg">{{ $item->quantity }}x{{ $item->quantity}}</span> {{$item->product->product_name}}</p>-->
                                <div style="padding-left: 35px;">

                                    @foreach($item->cart_combos as $cm)
                                        <p class="mb-0">
                                            {{$cm->combo->foodHeading->name}} :-
                                            {{$cm->combo_item->foodItem->name}} ( {{$cm->combo_item->extra_price}} AED x {{$cm->combo_quantity}} )
                                        </p>

                                    @endforeach
                               {{-- @foreach($product->combo_items as $cm)
                                    <p class="mb-10"><span class="qty-bdg">{{ $cm->combo_quantity }}x</span>{{$cm->product_item->name}}</p>
                                @endforeach --}}
                                </div>
                            </td>
                            <th class="text-end">AED {{ $item->quantity * $item->product->sale_price }}</th>
                        </tr>
                    @endforeach

                    </tbody>
                </table>
                <table class="table mb-0 table-borderless border-bottom py-2 mt-2">
                    <tbody>
                    <tr>
                        <td scope="row"><span class="qty-bdg"><i class="bi bi-receipt"></i></span> Service fee</td>
                        <th class="text-end"> AED {{$serviceFee}}</th>
                        <!--<th class="text-end"><i class="bi bi-info-circle me-1" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="custom-tooltip" data-bs-title="Tooltip Text"></i> AED {{$serviceFee}}</th>-->
                    </tr>
                    <tr>
                        <td scope="row"><span class="qty-bdg"><i class="bi bi-receipt"></i></span> Total bill</td>
                        <th class="text-end">AED {{ $order_total }}</th>
                    </tr>
                    </tbody>
                </table>

                <div class="pay-switch-are mt-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">Payable amount</h4>
                            <small>Inclusive of all taxes and charges</small>
                        </div>

                        <h4>AED {{ $order_total }}</h4>
                    </div>
                    {{--<div class="d-flex justify-content-between align-items-center mt-3">
                        <button type="button"  class="btn btn-outline-primary w-100 btn-lg rounded-1 me-2"
                                data-bs-toggle="offcanvas"  data-bs-target="#offcanvasSplitOnboard" aria-controls="offcanvasSplitOnboard">Split bill</button>
                        <button type="button"  class="btn btn-primary w-100 btn-lg rounded-1 ms-2">Pay fully</button>
                    </div>--}}
                </div>

                <div class="tip-area mt-4 border-bottom border-top pt-3 mt-3">
                    <h4 class="mb-2">Your tip matters!</h4>
                    <p>Tip Amount <b class="tip-amount">AED {{ $tip }}</b> </p>

                    <div class="d-flex justify-content-between row gx-2">
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option5" autocomplete="off" value="7">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option5">7%
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option6" autocomplete="off" checked value="10">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option6">10%
                                <span class="badge text-bg-secondary rounded-1 position-absolute start-50 translate-middle-x bg-dark">Most Common</span>
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option8" autocomplete="off" value="15">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option8">15%
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                    </div>
                    <div class="d-flex h5 mt-4" data-bs-toggle="offcanvas"  data-bs-target="#offcanvasCustomTip" aria-controls="offcanvasCustomTip">
                        <i class="bi bi-pencil-fill me-2"></i>
                        <p>Pay custom tip</p>
                    </div>
                </div>

                <div class="pay-switch-are mt-3">
                    <div class="d-flex justify-content-between">
                        <p class="mb-1">Tip amount</p>
                        <p class="mb-1 tip-amount">AED {{ $tip }}</p>
                    </div>
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">You pay</h4>
                            <small>Inclusive of all taxes and charges</small>
                        </div>

                        <h4 class="total-amount">AED {{ (floatval($order_total) + floatval($tip)) }}</h4>
                    </div>
                </div>
            @else
                <table class="table mt-4 mb-0 table-borderless border-bottom border-top py-2">
                    <tbody>
                    @foreach($cart as $item)
                        <tr>
                            <td colspan="2" scope="row">
                                <p><span class="qty-bdg">{{ $item->quantity }}X {{ $item->quantity}}</span> {{$item->product->product_name}}</p>
                                <div class="col-xs-12 col-md-12 p-4">

                                    @foreach($item->cart_combos as $cm)
                                        <p class="mb-10">
                                            {{$cm->combo->foodHeading->name}} :-
                                            {{$cm->combo_item->foodItem->name}} ( {{$cm->combo_item->extra_price}} AED x {{$cm->combo_quantity}} )
                                        </p>

                                    @endforeach
                            {{-- @foreach($product->combo_items as $cm)
                                    <p class="mb-10"><span class="qty-bdg">{{ $cm->combo_quantity }}X </span> {{$cm->product_item->name}}</p>
                                @endforeach --}}
                                </div>
                            </td>
                            <th class="text-end">AED {{ $item->quantity * $item->product->sale_price }}</th>
                        </tr>
                    @endforeach

                    </tbody>
                </table>
                <table class="table mb-0 table-borderless border-bottom py-2 mt-2">
                    <tbody>
                    <tr>
                        <td scope="row"><span class="qty-bdg"><i class="bi bi-receipt"></i></span> Service fee</td>
                        <th class="text-end"><i class="bi bi-info-circle me-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                                data-bs-custom-class="custom-tooltip"
                                                data-bs-title=""></i> AED {{$serviceFee}}</th>
                    </tr>
                    <tr>
                        <td scope="row"><span class="qty-bdg"><i class="bi bi-receipt"></i></span> Total bill</td>
                        <th class="text-end">AED {{ $order_total }}</th>
                    </tr>
                    </tbody>
                </table>
                <div class="tip-area mt-4 border-bottom border-top pt-3 mt-3">
                    <h4 class="mb-2">Your tip matters!</h4>
                    <p>Tip Amount <b class="tip-amount">AED {{ $tip }}</b> </p>

                    <div class="d-flex justify-content-between row gx-2">
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option5" autocomplete="off" value="7">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option5">7%
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option6" autocomplete="off" checked value="10">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option6">10%
                                <span class="badge text-bg-secondary rounded-1 position-absolute start-50 translate-middle-x bg-dark">Most Common</span>
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tip-percent" id="option8" autocomplete="off" value="15">
                            <label class="btn btn-lg btn-outline-primary w-100 position-relative rounded-1" for="option8">15%
                                <span class="clear position-absolute top-0 start-100 translate-middle"><i class="bi bi-x-circle"></i></span>
                            </label>
                        </div>
                    </div>
                    <div class="d-flex h5 mt-4" data-bs-toggle="offcanvas"  data-bs-target="#offcanvasCustomTip" aria-controls="offcanvasCustomTip">
                        <i class="bi bi-pencil-fill me-2"></i>
                        <p>Pay custom tip</p>
                    </div>
                </div>
                <div class="pay-switch-are mt-3">
                    <div class="d-flex justify-content-between">
                        <p class="mb-1">Tip amount</p>
                        <p class="mb-1 tip-amount">AED {{ $tip }}</p>
                    </div>
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">You pay</h4>
                            <small>Inclusive of all taxes and charges</small>
                        </div>

                        <h4 class="total-amount">AED {{ (floatval($order_total) + floatval($tip)) }}</h4>
                    </div>
                </div>
            @endif


            <div class="payment-methods mt-4 border-bottom mb-5">
                 <h4 class="mb-4">Payment Method</h4>

                <div class="d-flex flex-wrap">
                    <div style="width:400px; margin: auto;">
                        <div id="unified-session"></div>
                    </div>
                
                    <!-- This is a div element can be used as a container for Apple Pay -->
                    <div style="width:400px; margin: auto;">
                        <div id="apple-pay"></div>
                        <!-- This is the custom button for Apple Pay. -->
                        <!-- <button onclick="startApplePay()" style="display: block; margin: 0 auto; width: 400px; height: 30px; cursor: pointer; background-color: #000000; border: none; color: white; font-size: 16px; border-radius: 8px">Apple Pay</button> -->
                    </div>
                
                    <!-- This is a div element can be used as a container for Google Pay -->
                    <div style="width: 400px; margin: 0; position: absolute; top: 0; left: 0;">
                        <div id="google-pay"></div>
                    </div>
                
                    <!-- This is a div element can be used as a container for STC Pay -->
                    <div style="width: 400px; margin: 0; position: absolute; top: 0; left: 0;">
                        <div id="stc-pay"></div>
                    </div>
                </div> 

                <p class="text-center" style="margin-top: 20px;">by using TapGo you accept our <a href="{{ route('terms.and.conditions') }}" class="link-info link-offset-2 link-underline link-underline-opacity-0">Terms and Conditions</a></p>

            </div>

            <!-- <a onclick="payNow()" id="payButton" class="btn btn-dark w-100 btn-lg rounded-1 mt-3">Pay with <img class="ms-2" style="width: 60px;" src="{{ asset('table/img/apple-pay-white.png') }}" alt=""></a> -->
            <div class="fixed_btn_pay d-none">
                <a onclick="payNow()" id="payButton" class="btn btn-dark w-100 btn-lg rounded-1">Pay Now</a>
            </div>
            <!-- <p class="card-text smll-descrp">Spicy chicken patty topped with melted cheese slice, leafy lettuce,
              homemade pickle, crispy fresh onion, tomato and Burgerias special sauce on a potato bun.</p> -->

        </div>
    </div>


    <!-- Custom Tip Amount -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasCustomTip" aria-labelledby="offcanvasCustomTipLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="offcanvasCustomTipLabel">Custom Tip Amount</h5>
            <button type="button" class="btn-close tip-window-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="mb-3">
                <input type="text" class="form-control form-control-lg decimal-only" id="tip-custom" name="tip-custom" placeholder="Enter Amount">
            </div>
        </div>
        <div class="offcanvas-header offcanvas-footer">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div>
                    <span class="smll-rec fst-italic mb-0">Your tip amount</span>
                    <h4 class="price tip-amount">AED {{ $tip }}</h4>
                    
                    
                    
                </div>
                <!-- Initial Add to Cart button -->
                <button type="button"  class="btn btn-primary btn-lg rounded-1 px-4" id="submitTipButton"><i class="bi bi-check-circle me-2"></i> Submit</button>
            </div>
        </div>
    </div>



    <!-- Split Bill -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasSplitOnboard" aria-labelledby="offcanvasSplitOnboardLabel">
        <div class="offcanvas-header align-items-baseline">
            <div>
                <h5 class="offcanvas-title" id="offcanvasSplitOnboardLabel">Split with bill</h5>
                <small>You can pay for your share by selecting one of the options shown below.</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">

            <div class="list-group">
                <button type="button"  data-bs-toggle="offcanvas"  data-bs-target="#offcanvasCustomShare" aria-controls="offcanvasCustomShare"
                        class="btn btn-lg rounded-1 btn-outline-secondary justify-content-between d-flex mb-3" aria-current="true">
                    Pay custom amount <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" data-bs-toggle="offcanvas"  data-bs-target="#offcanvasDivideEqual" aria-controls="offcanvasDivideEqual"
                        class="btn btn-lg rounded-1 btn-outline-secondary justify-content-between d-flex mb-3">
                    Divide the bill equally <i class="bi bi-chevron-right"></i>
                </button>
                <button type="button" data-bs-toggle="offcanvas"  data-bs-target="#offcanvasPayYourItem" aria-controls="offcanvasPayYourItem"
                        class="btn btn-lg rounded-1 btn-outline-secondary justify-content-between d-flex mb-3">
                    Pay for your item
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>

        </div>
    </div>


    <!-- Custom Share Amount -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasCustomShare" aria-labelledby="offcanvasCustomShareLabel">
        <div class="offcanvas-header align-items-baseline">
            <h5 class="offcanvas-title" id="offcanvasCustomShareLabel">Pay custom amount</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body">
            <div class="mb-3">
                <input type="number" class="form-control form-control-lg" id="" placeholder="Enter Amount">
            </div>
        </div>

        <div class="offcanvas-header offcanvas-footer flex-wrap border-top">

            <div class="d-flex justify-content-between w-100 mb-3">
                <div>
                    <h4 class="price">You share</h4>
                    <span class="smll-rec fst-italic mb-0">Additional fees may be applied</span>
                </div>
                <h4 class="price">AED 30.00</h4>
            </div>

            <div class="d-flex justify-content-between align-items-center w-100">
                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 me-2 btn-outline-danger btn-lg rounded-1 px-4">Remove split</button>
                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 ms-2 btn-primary btn-lg rounded-1 px-4" disabled>Confrim</button>
            </div>
        </div>
    </div>


    <!-- Divide Equal Bill -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasDivideEqual" aria-labelledby="offcanvasDivideEqualLabel">
        <div class="offcanvas-header align-items-baseline">
            <h5 class="offcanvas-title" id="offcanvasDivideEqualLabel">Divide the bill equally</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body progressbar-offcanvas">
            <!-- Progress Circle -->
            <div class="d-flex justify-content-center mb-3">
                <div id="progress-circle" class="progress-circle">
                    <h4>AED 102.65</h4>
                    <span class="progress-text small d-block fst-normal">Total bill amount</span>
                </div>
            </div>

            <!-- Total People -->
            <div class="d-flex justify-content-center align-items-center mb-3">
                <p class="mb-0">Total people</p>
                <div class="cart-item mx-1">
                    <div class="quantity-changer d-flex align-items-center bg-primary rounded-1 p-2">
                        <button class="btn btn-light rounded-circle minus me-1"><i class="bi bi-dash"></i></button>
                        <input
                                style="max-width: 35px; background: none;"
                                type="number"
                                value="1"
                                min="1"
                                class="form-control quantity px-0 total-people text-center border-0 text-white fs-5 fw-medium"
                        />
                        <button class="btn btn-light rounded-circle plus ms-1"><i class="bi bi-plus"></i></button>
                    </div>
                </div>
                <p class="mb-0">at your table</p>
            </div>

            <!-- People You'll Pay For -->
            <div class="d-flex justify-content-center align-items-center mb-3">
                <p class="mb-0">Total people</p>
                <div class="cart-item mx-1">
                    <div class="quantity-changer d-flex align-items-center bg-primary rounded-1 p-2">
                        <button class="btn minus btn-light rounded-circle me-1"><i class="bi bi-dash"></i></button>
                        <input
                                style="max-width: 35px; background: none;"
                                type="number"
                                value="1"
                                min="1"
                                class="form-control quantity px-0 pay-for-people text-center border-0 text-white fs-5 fw-medium"
                        />
                        <button class="btn btn-light rounded-circle plus ms-1"><i class="bi bi-plus"></i></button>
                    </div>
                </div>
                <p class="mb-0">you'll pay for</p>
            </div>
        </div>




        <div class="offcanvas-header offcanvas-footer flex-wrap border-top">

            <div class="d-flex justify-content-between w-100 mb-3">
                <div>
                    <h4 class="price">You share</h4>
                    <span class="smll-rec fst-italic mb-0">Inclusive of all taxes and charges</span>
                </div>
                <h4 class="price" id="progress-value">AED 30.00</h4>
            </div>

            <div class="d-flex justify-content-between align-items-center w-100">

                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 me-2 btn-outline-danger btn-lg rounded-1 px-4">Remove split</button>
                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 ms-2 btn-primary btn-lg rounded-1 px-4" disabled>Confrim</button>

            </div>

        </div>
    </div>


    <!-- Pay Your Items -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasPayYourItem" aria-labelledby="offcanvasPayYourItemLabel">
        <div class="offcanvas-header align-items-baseline">
            <h5 class="offcanvas-title" id="offcanvasPayYourItemLabel">Pay for your items</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body">


            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between px-0 py-2">
                    <label class="form-check-label stretched-link d-flex justify-content-between w-100 pe-3" for="firstCheckboxStretched">
                        Cheeseburger
                        <h6>AED 20.00</h6>
                    </label>
                    <input class="form-check-input me-1" type="checkbox" value="" id="firstCheckboxStretched">
                </li>
                <li class="list-group-item d-flex justify-content-between px-0 py-2">
                    <label class="form-check-label stretched-link d-flex justify-content-between w-100 pe-3" for="secondCheckboxStretched">
                        Cheeseburger
                        <h6>AED 20.00</h6>
                    </label>
                    <input class="form-check-input me-1" type="checkbox" value="" id="secondCheckboxStretched">
                </li>
                <li class="list-group-item d-flex justify-content-between px-0 py-2">
                    <label class="form-check-label stretched-link d-flex justify-content-between w-100 pe-3" for="thirdCheckboxStretched">
                        Cheeseburger
                        <h6>AED 20.00</h6>
                    </label>
                    <input class="form-check-input me-1" type="checkbox" value="" id="thirdCheckboxStretched">
                </li>
            </ul>


        </div>

        <div class="offcanvas-header offcanvas-footer flex-wrap border-top">

            <div class="d-flex justify-content-between w-100 mb-3">
                <div>
                    <h6 class="price fw-normal">Left to Pay</h6>
                </div>
                <h6 class="price fw-normal">AED 10.00</h6>
            </div>

            <div class="d-flex justify-content-between w-100 mb-3">
                <div>
                    <h4 class="price">You share</h4>
                    <span class="smll-rec fst-italic mb-0">Inclusive of all taxes and charges</span>
                </div>
                <h4 class="price">AED 30.00</h4>
            </div>

            <div class="d-flex justify-content-between align-items-center w-100">

                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 me-2 btn-outline-danger btn-lg rounded-1 px-4">Remove split</button>
                <button type="button"  data-bs-dismiss="offcanvas" class="btn w-100 ms-2 btn-primary btn-lg rounded-1 px-4" disabled>Confrim</button>

            </div>

        </div>
    </div>
@endsection

@section('script')
    <script src="{{ asset('table/js/circle-progress.min.js') }}"></script>
    @if(config('global.payment_gatway_mode')=='test')
    <script src="https://demo.myfatoorah.com/payment/v1/session.js"></script>
    <!--<script src="https://demo.myfatoorah.com/applepay/v3/applepay.js"></script>-->
    @else
    <script src="https://portal.myfatoorah.com/payment/v1/session.js"></script>
    <!--<script src="https://portal.myfatoorah.com/applepay/v3/applepay.js"></script>-->
    @endif
        <script>
        var total_amount = parseFloat({{ $order_total }});
        var tip          = "{{ $tip }}";
        var tipType      = 1;
        var percent      = 10;
        
        var sessionId = "{{$session_id}}";
        @if(config('global.payment_gatway_mode')=='test')
        var countryCode = "KWT";
        @else
        var countryCode = "ARE";
        @endif
        var currencyCode = "AED";
        var amount = "{{ (floatval($order_total) + floatval($tip)) }}";

        var config = {
            sessionId: sessionId,
            countryCode: countryCode,
            currencyCode: currencyCode,
            amount: amount,
            callback: payment,
            containerId: "unified-session",
            paymentOptions: ["GooglePay", "ApplePay", "Card"], //"GooglePay", "ApplePay", "Card", "STCPay"
            supportedNetworks: ["visa", "masterCard"], //"visa", "masterCard", "mada", "amex"
            language: "en", //ar en
            settings: {
                /*applePay: {
                    //supportedNetworks: "["visa", "masterCard", "mada"]",
                    //containerId: "",
                    //callback: paymentAP,
                    //language: "ar",

                    style: {
                        frameHeight: "50px",
                        frameWidth: "100%",

                        button: {
                            height: "40px",
                            type: "pay", //["plain", "buy", "pay", "checkout", "continue", "book", "donate", "subscribe", "reload", "add", "topup", "order", "rent", "support", "contribute", "setup", "tip"]
                            borderRadius: "10px"
                        }
                    },

                    useCustomButton: false,
                    sessionStarted: sessionStarted,
                    sessionCanceled: sessionCanceled,
                    requiredShippingContactFields: ["postalAddress", "name", "phone", "email"],
                    requiredBillingContactFields: ["postalAddress", "name", "phone"]
                },*//*
                /*googlePay: {
                    //supportedNetworks: ["visa", "masterCard"],
                    //containerId: "google-pay",
                    //callback: paymentGP,
					//language: "ar",

                    style: {
                        frameHeight: "70px",
                        frameWidth: "100%",

                        button: {
                            height: "40px",
                            type: "pay", //Accepted texts ["book", "buy", "checkout", "donate", "order", "pay", "plain", "subscribe"]
                            borderRadius: "10px",
                            color: "black",
                            language: "en"
                        }
                    }
                },*/
                /*card: {
                    onCardBinChanged: handleCardBinChanged,

                    style: {
                        hideNetworkIcons: false,
                        cardHeight: "180px",
                        tokenHeight: "180px",

                        input: {
                            color: "black",
                            fontSize: "20px",
                            fontFamily: "Times",
                            inputHeight: "32px",
                            inputMargin: "-1px",
                            borderColor: "black",
                            //backgroundColor: "green",
                            borderWidth: "1px",
                            borderRadius: "30px",
                            outerRadius: "10px",
                            //boxShadow: "0 0 10px 5px purple, 0 0 15px 10px lightblue"

                            placeHolder: {
                                holderName: "Name On Card",
                                cardNumber: "Number",
                                expiryDate: "MM/YY",
                                securityCode: "CVV"
                            }
                        },

                        text: {
                            saveCard: "Save card info for future payments",
                            addCard: "Use another Card!",
                            deleteAlert: {
                                title: "Delete",
                                message: "Are you sure?",
                                confirm: "YES",
                                cancel: "NO"
                            }
                        },

                        label: {
                            display: false,
                            color: "black",
                            fontSize: "13px",
                            fontWeight: "bold",
                            fontFamily: "Times",

                            text: {
                                holderName: "Card Holder Name",
                                cardNumber: "Card Number",
                                expiryDate: "Expiry Date",
                                securityCode: "Security Code"
                            }
                        },

                        error: {
                            borderColor: "red",
                            //boxShadow: "0 0 10px 5px purple, 0 0 15px 10px lightblue",
                            borderRadius: "8px"
                        },

                        button: {
                            useCustomButton: false,
                            //onButtonClicked: submit,//You will have to implement this function and call myfatoorah.submitCardPayment()
                            textContent: "Pay",
                            fontSize: "16px",
                            fontFamily: "Times",
                            color: "white",
                            backgroundColor: "#4daee0",
                            height: "30px",
                            borderRadius: "8px",
                            width: "70%",
                            margin: "0 auto",
                            cursor: "pointer"
                        },

                        separator: {
                            useCustomSeparator: false,
                            textContent: "Enter your card",
                            fontSize: "20px",
                            color: "#4daee0",
                            fontFamily: "sans-serif",
                            textSpacing: "2px",
                            lineStyle: "dashed",
                            lineColor: "black",
                            lineThickness: "3px"
                        }
                    }
                },*/
                stcPay: {
                    //containerId: "stc-pay",
                    //callback: paymentSTC,

                    mobileNumber: "0557877988",
                    useCustomButton: false,
                    sessionStarted: stcSessionStarted,
                    style: {
                        frameHeight: "40px",
                        frameWidth: "100%",

                        //language: "en",
                        //input: {

                        //color: "#582490",
                        //fontSize: "14px",
                        //fontFamily: "'roboto', sans-serif",
                        //inputHeight: "40px",

                        //borderColor: "black",
                        //borderWidth: "2px",
                        //borderRadius: "9px",

                        //placeHolder: {
                        //  mobileNumber: "05________",
                        //otpValue: "Enter OTP!"
                        //}
                        //},
                        //button: {
                        //borderRadius: "9px",
                        //height: "40px"
                        //}
                    }
                }
            }
        };


        myfatoorah.init(config);
        //myfatoorah.submitStcOtp("1234");

        //Embedded Functions
        function payment(response) {
          // alert('hi');
            //Pass session id to your backend here
            if (response.isSuccess) {
                switch (response.paymentType) {
                     //executePayment(response);
                    case "ApplePay":
                        console.log("Apple Pay Response>>\n" + JSON.stringify(response));
                        executePayment(response);
                        break;
                    case "GooglePay":
                        console.log("Google Pay response >>\n" + JSON.stringify(response));
                        executePayment(response);
                        break;
                    case "Card":
                        console.log("Card Response >>\n" + JSON.stringify(response));
                        executePayment(response);
                        break;
                    case "StcPay":
                        console.log("STC Pay response >>\n" + JSON.stringify(response));
                        executePayment(response);
                        break;
                    default:
                        console.log("Unknown payment type >>\n" + JSON.stringify(response));
                        executePayment(response);
                        break;
                }
            } else {
                console.log("error", response);
            }
        }

        // #region STC Pay
        function stcSessionStarted(data) {
            console.log("STC Session Started\n" + JSON.stringify(data));
        }

        function paymentSTC(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var STCMobileNumber = response.mobileNumber;

            console.log("SessionID via STC >> ", sessionId);
            console.log("Mobile Number via STC >> ", STCMobileNumber);
            console.log("response via STC >> ", response);
        }

        // #endregion

        function sessionCanceled() {
            console.log("Failed");
        }

        function sessionStarted() {
            console.log("Start");
        }

        //This function enables you to update the amount displayed on Apple Pay and Google Pay after the initiation of the config.
        function updateAmount(amount) {
            myfatoorah.updateAmount(amount);
        }

        //You need to implement here the handling of the callback for Apple Pay
        function paymentAP(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var cardBrandAP = response.card.brand;

            console.log("SessionID via AP >> ", sessionId);
            console.log("cardBrand via AP >> ", cardBrandAP);
            console.log("response via AP >> ", response);
        }

        //You need to implement here the handling of the callback for Google Pay
        function paymentGP(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var cardBrandGP = response.card.brand;

            console.log("SessionID via GP >> ", sessionId);
            console.log("cardBrand via GP >> ", cardBrandGP);
            console.log("response via GP >> ", response);
        }

        //Here you implement the function of clicking on the payment button using your own function
        function submit() {
            console.log("Submit");
            myfatoorah.submitCardPayment(); //It is mandatory to call this function
        }

        //Here you implement the function of clicking on your custom payment button
        function customSubmit() {
            console.log("Custom Submit");
            myfatoorah.submitCardPayment(); //It is mandatory to call this function
        }

        function handleCardBinChanged(response) {
            console.log(response);
        }

        //Here you specify the actions you need to do when customer clicks on your custom Apple Pay button
        function startApplePay() {
            console.log("using custom button");
            myfatoorah.initApplePayPayment(); //It is mandatory to call this function
        }
        
        function executePayment(response){
            //alert('hi');
            const tip_type =  $("#tiptype").val();
            const tip_amount =  $("#tipamount").val();
            const service_fee =  $("#service_fee").val();
            
            let paymentData = {
                '_token': '{{csrf_token()}}',
                'session_id': response.sessionId,
                'init_value':amount,
                "tip_type": tipType,
                "tip_amount": tip_amount,
                "percentage": percent,
                "service_fee": service_fee,
                "payment_mode":1,
                'store_id':tableId
            }
            
            $.ajax({
                url: "{{ route('pay.execute_payment') }}",
                method: "POST",
                dataType: "json",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: paymentData,
                success: function (response) {
                    console.log(response);
                    if(response.status == 'success'){
                        if(response.data.IsSuccess){
                            window.location.href = response.data.Data.PaymentURL;
                        }
                    }
                }, error: function (error) {
                    console.log(error);
                    $('#payButton').text('Pay with Card').attr('disabled', false);
                }
            });
        }
    </script>

    <script type="text/javascript" language="javascript">

       
        function tipCalculation(tip_type = 0, tip_amount=0.00){
            tipType = tip_type;
            const tip = parseFloat(tip_amount);
            $(".tip-amount").html("AED " + parseFloat(tip_amount).toFixed(2));
            $("#tipamount").val(parseFloat(tip_amount).toFixed(2));
            $("#tiptype").val(tipType);
            let totalAmount = parseFloat(total_amount + tip, 2);
            $(".total-amount").html("AED " + totalAmount.toFixed(2));
            amount = totalAmount.toFixed(2);
            updateAmount(totalAmount.toFixed(2));
        }
        $(document).ready(function () {
            $("body").on("click", "#submitTipButton", function () {
                let tip_amount = $("#tip-custom").val();
                if(tip_amount == ""){
                    tip_amount = 0.00;
                    tipType = 0;
                } else {
                    tipType = 2;
                }
                $(".clear").click();
                tipCalculation(tipType, tip_amount);
                $(".tip-window-close").click();
            });
            $(document).on("click", ".clear", function (event) {
                event.preventDefault();
                event.stopPropagation();

                // Find the associated input radio button
                const input = $(this).closest('.col-4').find('input[type="radio"]');

                // Uncheck the radio button
                input.prop('checked', false);

                // Remove Bootstrap's active class from the label
                const label = input.next('label');
                label.removeClass('active');
                tip = "0.00";

                // Trigger a change event in case anything is listening for it
                input.trigger('change');
            });

            $("body").on("change", "[name='tip-percent']", function (event) {
                event.preventDefault();
                percent = tip = $("[name='tip-percent']:checked").val() || 0.00;
                console.log(percent);
                if(percent != "0.00"){
                    tip = (total_amount * percent) / 100;
                    tipType = 1;
                } else {
                    tipType = 0;
                }
                // Calculate the tip
                tipCalculation(tipType, tip.toFixed(2));
            });
        });

        function payNow(){
            const tip_type =  $("#tiptype").val();
            const tip_amount =  $("#tipamount").val();
            const service_fee =  $("#service_fee").val();
            const paymentData = {
                "tip_type": tipType,
                "tip_amount": tip_amount,
                "percentage": percent,
                "service_fee": service_fee,
                // "payment_mode":$('input[name="payment-methods"]:checked').val(),
                "payment_mode":1,
                'store_id':tableId
            };
            $('#payButton').text('Processing...').attr('disabled', true);
            $.ajax({
                url: "{{ route('pay.order') }}",
                method: "POST",
                dataType: "json",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: paymentData,
                success: function (response) {
                    console.log(response);
                    if(response.status == "success"){
                        window.location.href = response.redirect_url;
                    } else {
                        $('#payButton').text('Pay with Card').attr('disabled', false);
                        toast(response.message);
                    }
                }, error: function (error) {
                    console.log(error);
                    $('#payButton').text('Pay with Card').attr('disabled', false);
                }
            });
        }


        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
        const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))

        const totalAmount = "{{ $order_total }}"; // Total bill amount
        const totalPeopleInput = document.querySelector('.total-people');
        const payForPeopleInput = document.querySelector('.pay-for-people');

        function updateProgressCircle() {
            const totalPeople = parseInt(totalPeopleInput.value, 10);
            const payForPeople = parseInt(payForPeopleInput.value, 10);

            if (payForPeople > totalPeople) {
                payForPeopleInput.value = totalPeople;
                return updateProgressCircle(); // Recalculate if pay-for exceeds total
            }

            const individualShare = totalAmount / totalPeople;
            const yourAmount = individualShare * payForPeople;
            const percentage = Math.min((yourAmount / totalAmount), 1); // Cap at 100%

            // Update Circle Progress
            $('#progress-circle').circleProgress({
                value: percentage,
                size: 200,
                thickness: 20,
                startAngle: -Math.PI / 2,
                fill: { gradient: ["#0D75FA", "#0D52AC"] },
            }).on('circle-animation-progress', function (event, progress) {
                $('#progress-value').text(`AED ${yourAmount.toFixed(2)}`);
            });
        }

        function attachListeners(quantityInput) {
            const minusButton = quantityInput.closest('.cart-item').querySelector('.minus');
            const plusButton = quantityInput.closest('.cart-item').querySelector('.plus');

            minusButton.addEventListener('click', () => {
                const currentValue = parseInt(quantityInput.value, 10);
                if (currentValue > parseInt(quantityInput.min, 10)) {
                    quantityInput.value = currentValue - 1;
                    updateProgressCircle();
                }
            });

            plusButton.addEventListener('click', () => {
                const currentValue = parseInt(quantityInput.value, 10);
                quantityInput.value = currentValue + 1;
                updateProgressCircle();
            });

            quantityInput.addEventListener('input', () => {
                const value = parseInt(quantityInput.value, 10);
                if (isNaN(value) || value < parseInt(quantityInput.min, 10)) {
                    quantityInput.value = quantityInput.min;
                }
                updateProgressCircle();
            });
        }

        // Attach listeners
        attachListeners(totalPeopleInput);
        attachListeners(payForPeopleInput);

        // Initialize Circle Progress
        $('#progress-circle').circleProgress({
            value: 1, // Default to 100%
            size: 200,
            thickness: 20,
            startAngle: -Math.PI / 2,
            fill: { gradient: ["#0D75FA", "#0D52AC"] },
        });

        // Update progress on load
        updateProgressCircle();

        $(document).ready(function () {
            
            function updatePaymentButton() {
                
                let selectedPayment = $('input[name="payment-methods"]:checked').val();

                if (selectedPayment === "{{ PAYMENT_TYPE_APPLE_PAY }}") {
                    $("#payButton").html('Pay with <img class="ms-2" style="width: 60px;" src="{{ asset("table/img/apple-pay-white.png") }}" alt="">');
                } else if (selectedPayment === "{{ PAYMENT_TYPE_CARD }}") {
                    $("#payButton").html("Pay with Card");
                }
            }

            $('input[name="payment-methods"]').change(updatePaymentButton);

            updatePaymentButton();
        });
</script>
@endsection
