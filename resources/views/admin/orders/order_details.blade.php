
@extends("admin.template.layout")

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('') }}admin_assets/plugins/table/datatable/custom_dt_customer.css">
        <style>
            .bg-success{
                background-color: #5ac231!important;
            }
            .bg-secondary{
                background-color: #6c757d!important;
            }
            </style>
@stop


@section('content')
    <div class="order-detail-page">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">




                <!-- <div class="row mt-3">
                    <div class="col-sm-12 col-md-6">
                        <div class="dataTables_length" id="column-filter_length">
                        </div>
                    </div>


                </div> -->

                <div class="order-totel-details">
                    <div class="card">
                    <div class="card-body">
                    <div class="col-sm-12">

                <h4>Order NO: {{$list->invoice_id}} </h4>
                <div class="table-responsive">
                <table width="100%">
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>: {{$list->invoice_id}}</th>
                            <th>Customer</th>
                            <th>: {{$list->customer->name}}</th>
                        </tr>
                        <tr>
                            <th>Bill No.</th>
                            <th>: {{$list->invoice_id}}</th>
                            <th>Contact Details</th>
                            <th>: @if(!empty($shiping_address))
                                <?php $shipdata = $shiping_address; ?>
                                {{--{{$shipdata->full_name}}, <br>
                                {{ $shipdata->flat_no }}, {{$shipdata->building_name}}
                                {{$shipdata->address}}, <br>
                                {{ $shipdata->postcode }}, <br>
                                {{ $shipdata->landmark }}--}}
                                {{$list->customer->email}},<br>
                                +{{$shipdata->dial_code}} {{$shipdata->phone}}
                                {{-- {{$shipdata->city_name}},<br>
                                {{$shipdata->country_name}},<br> --}}

                              @endif
                        </th>
                        </tr>
                        <tr>
                            <th>Sale Amount</th>
                            <th>: {{number_format($list->total, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>

                        </tr>
                        <tr>
                            <th>Application Fee</th>
                            <th>: {{number_format($list->application_fee, 2, '.', '')}}</th>
                            <th>Tip</th>
                            <th>: {{number_format($list->tip_amount, 2, '.', '')}} </th>

                        </tr>
                      <tr>
                            <th>TAX</th>
                            <th>: {{number_format($list->vat, 2, '.', '')}}</th>
                            <th>Payment Mode</th>
                            <th>{{ getPaymentMode($list->payment_mode) }}</th>
                        </tr>
                        <tr>
                            <th>Delivery Charges</th>
                            <th>: {{number_format($list->shipping_charge, 2, '.', '')}}</th>
                        </tr>
                        <tr>
                            <th>Discount</th>
                            <th>: {{number_format($list->discount, 2, '.', '')}}</th>
                            <th>Restaurant</th>
                            <th>{{$list->store->name}}<br>+{{$list->store->dial_code}}{{$list->store->phone}}</th>
                        </tr>



                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            <th>Order Status</th>
                            <th>{{order_status($list->status)}}</th>
                        </tr>
                        <tr class="d-none">
                            <th>Driver</th>
                            <th>
                                @if(isset($list->driver->name) && $list->driver->name!='')
                                {{$list->driver->name}} <br> {{ '+'.$list->driver->dial_code}} {{$list->driver->phone}}
                                @endif
                            </th>
                            @if($list->delivery_date)
                            <th>Delivery Date</th>
                            <th>: {{web_date_in_timezone($list->delivery_date,'d-M-Y h:i A')}}</th>
                            @endif
                        </tr>
                        @if($list->driver_review_verified == 1)
                        <tr class="d-none">
                            <th>Driver Rating</th>
                            <th>
{{--                                @for ($i = 1; $i <= 5; $i++)--}}
{{--                                    @if ($i <= $list->driver_rating)--}}
{{--                                        <span class="fa fa-star checked text-danger"></span>--}}
{{--                                        @endif--}}
{{--                                    @if($list->driver_rating == $i+.5)--}}
{{--                                        <i class="fa-solid fa-star-half"></i>--}}
{{--                                    @endif--}}
{{--                                    @if($i+.5 > $list->driver_rating)--}}
{{--                                        <span class="fa fa-star"></span>--}}
{{--                                    @endif--}}
{{--                                @endfor--}}
                                @for($i=0; $i<5; ++$i)
                                    <span class="fa fa-star{{$list->driver_rating==$i+.5?'-half checked text-danger':''}}{{$i<=$list->driver_rating?' checked text-danger':''}}
        "></span>
@endfor
                            </th>
                            <th>Driver Review</th>
                            <th>{{ $list->driver_review }}</th>
                        </tr>
                        @endif
                        @if($list->store_review_verified == 1)
                        <tr class="d-none">
                            <th>Store Rating</th>
                            <th>
                                @for ($i = 1; $i <= 5; $i++)
{{--                                    @if ($i <= $list->store_rating)--}}
{{--                                        <span class="fa fa-star checked text-danger"></span>--}}
{{--                                    @else--}}
{{--                                        <span class="fa fa-star"></span>--}}
{{--                                    @endif--}}
                                    @for($i=0; $i<5; ++$i)
                                        <span class="fa fa-star{{$list->store_rating==$i+.5?'-half checked text-danger':''}}{{$i<=$list->store_rating?' checked text-danger':''}}
                                                "></span>
                                    @endfor
                                @endfor
                            </th>
                            <th>Store Review</th>
                            <th>{{ $list->store_review }}</th>
                        </tr>
                        @endif
                    </thead>

                </table>
                </div>
                    </div>
                    </div>
                    </div>
                </div>
                <div class="order-totel-details">
                <div class="card">
                <div class="card-body">

                <div class="order-page-infomatics">
                    <div class="cancel_btn">
                    @if ($show_accept)
                    <button class="cancel-selection bg-success" data-role="accept-order" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_accepted') }}" order_id="{{$list->order_id}}">Accept Order</button>
                    @endif
                    @if ($show_reject)
                    <button class="cancel-selection" data-role="reject-order" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_rejected') }}" order_id="{{$list->order_id}}">Reject Order</button>
                    @endif
                    @if ($show_pending_payment)
                    <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Pending Payment</button>
                    @endif
                    {{-- @if($show_cancel)
                        <button class="cancel-selection" data-role="cancel-order" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_cancelled') }}" order_id="{{$list->order_id}}" title="Confirm Cancel Order" message="Are you sure that you want to cancel this order?">Cancel Order</button>
                    @endif --}}
                    @if ($show_ready_for_delivery)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_ready_for_delivery') }}" order_id="{{$list->order_id}}">Ready For Delivery</button>
                    @endif
                    @if ($waiting_for_driver)
                    <button disabled class="cancel-selection bg-secondary" data-role="waiting-for-driver">Waiting For Driver</button>
                    @endif
                    @if ($show_dispatched)
                    <button class="cancel-selection  bg-success" data-role="dispatched" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_dispatched') }}" order_id="{{$list->order_id}}">Dispatch</button>
                    @endif
                    @if($on_the_way)
                        <button disabled class="cancel-selection bg-secondary" data-role="on-the-way">Dispatched</button>
                    @endif
                    @if ($show_delivered)
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <label for="">Customer OTP</label>
                            <input type="text" name="otp" id="otp" class="form-control">
                        </div>
                    </div>
                    <button class="cancel-selection  bg-success" data-role="delivered" href="{{url('admin/order/change_status')}}" value="{{ config('global.order_status_delivered') }}" order_id="{{$list->order_id}}">Deliver</button>
                    @endif
                    @if ($show_return)
                    <button class="cancel-selection " data-role="return" href="{{url('admin/order/change_return_status')}}" value="{{ config('global.order_status_returned') }}" order_id="{{$list->order_id}}">Return</button>
                    @endif

                    </div>
                    <?php if(!empty($list->products)) {  ?>
                    <form>
                        <div class="action-divs d-flex align-items-center">

                        </div>
                        <div class="product-order-details-div">
                            <div class="row">
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                    <?php foreach($list->products as $datavalue) {  ?>
                                    <div class="row">
                                        <div class="col-xl-12 col-lg-6 col-md-12 col-sm-6 mb-3">
                                            <div class="product-headeing-title">
                                                <h4>Products</h4>
                                            </div>
                                            <div class="product_details-flex d-flex">
                                                <div class="producT_img">
                                                    @if($datavalue->product_attribute_list)
                                                    <img src="{{$datavalue->product_attribute_list->getSingleImage() ?? ''}}" style="width:100px;height:100px;object-fit:cover;">
                                                    @endif

                                                </div>
                                                <div class="product_content">
                                                    @if($datavalue->product_attribute_list)
                                                    <h4 class="product-name">{{$datavalue->product_attribute_list->product->product_name??'NA'}}</h4>
                                                    @else
                                                    <h4 class="product-name">NA</h4>
                                                    @endif
                                                    <p><strong>Quantity: </strong> {{$datavalue->quantity}}</p>
                                                    <!-- <p><strong>Shipping Charge: </strong> {{ number_format($datavalue->shipping_charge,2) }}</p> -->
                                                    
                                                     @if($datavalue->product_attribute_list)
                                                    <p><strong>Product Unit Price: </strong> {{$datavalue->product_attribute_list->product->productPrice()->sale_price}}</p>
                                                    @else
                                                    <p><strong>Product Unit Price: </strong> {{$datavalue->price}}</p>
                                                    @endif
                                                    <p><strong>Total: </strong> {{$datavalue->total}}</p>
                                                    <p> 
                                                    @foreach($datavalue->product_variation_list as $var)
                                                        <p><b>{{$var->product_variation_attribute->attribute_name}} </b> : {{$var->product_variation_attribute_value->attribute_values}}</p>
                                                    @endforeach
                                                    </p>
                                                        
                                                        

                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                    <?php } ?>
                                </div>
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <div class="product-headeing-title">
                                        <h4>Delivery Status</h4>
                                    </div>
                                    <div class="delivery-status-block">
                                        <ul class="list-unstyled">
                                            <li class="pending @if($list->status >= config('global.order_status_pending')) active @endif"><button class="btn-design">Pending</button></li>
                                            @if($list->status != config('global.order_status_cancelled'))
                                            <li class="accepted @if($list->status >= config('global.order_status_accepted')) active @endif"><button class="btn-design">Accepted</button></li>
                                            <li class="ready-for-delivery @if($list->status >= config('global.order_status_ready_for_delivery')) active @endif"><button class="btn-design">Ready For Delivery</button></li>
                                            <li class="ready-for-delivery @if($list->status >= config('global.order_status_driver_accepted')) active @endif"><button class="btn-design">Driver Accepted Order</button></li>
                                            <li class="dispatched @if($list->status >= config('global.order_status_dispatched')) active @endif"><button class="btn-design">Dispatched</button></li>
                                            <li class="delivered @if($list->status >= config('global.order_status_delivered')) active @endif"><button class="btn-design">Delivered</button></li>
                                            @if($list->is_returned)
                                            <li class="delivered @if($list->status >= config('global.order_status_returned')) active @endif"><button class="btn-design">

                                                @if(!$list->ret_status) Return Pending @endif
                                                @if($list->ret_status==1) Returned @endif
                                                @if($list->ret_status==2) Return Rejected @endif

                                            </button></li>
                                            @endif
                                            @else
                                            <li class="delivered @if($list->status >= config('global.order_status_cancelled')) active @endif"><button class="btn-design">Cancelled</button></li>
                                            @endif

                                        </ul>
                                    </div>


                                </div>
                            </div>
                        </div>
                    </form>
                    <?php } ?>
                </div>
            </div>
            </div>
             </div>
            </div>
    </div>
@stop

@section('script')
    <script src="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.js"></script>
    <script>
        $('body').off('click', '.cancel-selection');
        $('body').on('click', '.cancel-selection', function(e) {
            e.preventDefault();
            var msg = $(this).attr('message') || 'Are you sure that you want to change status?';
            var href = $(this).attr('href');
            var status_id = $(this).attr('value');
            var order_id = $(this).attr('order_id');
            var title = $(this).attr('title') || 'Confirm Status Change';
            var otp = $('#otp').val();

            if (status_id == '{{ config('global.order_status_delivered') }}' && (otp == '' || otp == null)) {
                App.alert('Please enter customer otp', 'Failed!');
                return;
            }

            App.confirm(title, msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "status_id": status_id,
                        "order_id": order_id,
                        "otp": otp
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Status changed successfully', 'Success!');
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);

                        } else {
                            App.alert(res['message'] || 'Unable to change the record.',
                                'Failed!');
                        }
                    },
                    error: function(jqXhr, textStatus, errorMessage) {

                    }
                });
            });

        });

    </script>
@stop
