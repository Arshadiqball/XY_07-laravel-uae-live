
@extends("admin.template.layout")

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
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
    <div class="order-detail-page" id="print-section">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">
               <!-- <div class="text-center mb-4">
                    <button class="btn btn-primary" onclick="printPage()">Print Order</button>
                </div> -->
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
                            @if($list->order_from==2)
                            @elseif($list->order_from==1)
                                <th>Table Name</th>
                                <th>: {{ $list->restaurantTable->name }}</th>
                            @endif
                        </tr>
                        <tr>
                            <th>Bill No.</th>
                            <th>: {{$list->invoice_id}}</th>
                            <th>Order Type</th>
                            <th>: @if($list->order_from==1)
                                    Table Order
                                @elseif($list->order_from ==2)
                                    Drive Through
                                @elseif($list->order_from ==3)
                                    Walk-in
                                @endif
                            </th>
                        </tr>

                        <tr>
                            <th>Customer Name</th>
                            <th>: {{ $list->customer_name }}</th>
                            <th>Customer Mobile Number</th>
                            <th>: {{ $list->customer_phone }}</th>
                            
                        </tr>
                        <tr>
                        <!-- <th>Special Request</th>
                            <th style="white-space: normal; word-wrap: break-word; max-width: 300px;">
                                :{{ $list->special_request }}
                            </th>
                            
                        </tr> -->
                        <tr>
                            <th>Sale Amount</th>
                            <th>: {{number_format($list->total, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>
                            
                        </tr>

                        
                            <tr>
                                <th>Service Fee</th>
                                <th>: {{number_format($list->application_fee, 2, '.', '')}}</th>
                                <th>Tip</th>
                                <th>: {{ $list->tip_amount }} </th>


                            </tr>
                            <tr>
                                <th>Tip Type</th>
                                <th>: @if($list->tip_type==1)
                                        Percentage
                                    @elseif($list->tip_type==0)
                                        Custom
                                    @else
                                    No Tip
                                    @endif
                                </th>
                                <th>Paid as </th>
                                <th>: @if($list->paid_type ==0)
                                        Full Paid
                                          @else
                                    Split Paid
                                    @endif
                                    </th>
                            </tr>
                       

                        @if($list->transaction_ref)
                            <tr>
                                {{--<th>Payment Status</th>
                                <th>: Completed</th>--}}
                                <th>Payment Mode</th>
                                <th>: {{ getPaymentMode($list->payment_mode) }}</th>
                            </tr>
                        @else
                            <tr>
                                {{--<th>Payment Status</th>
                                <th>: Pending</th>--}}
                                <th>Payment Mode</th>
                                <th>: N/A</th>
                            </tr>
                        @endif


                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            <!-- <th>Order Status</th>
                            <th>: {{order_status($list->status)}}</th> -->
                        </tr>


                        @if($list->order_from == 2 and $list->drive)
                            <tr>

                                <th>Country</th>
                                <th>: {{ $list->drive->country->name }}</th>
                                
                            </tr>

                            <tr>
                                <th>City</th>
                                <th>: {{ $list->drive->city->name }}</th>
                                <th>Vehicle Brand</th>
                                <th>: {{ $list->drive->brand->name }}</th>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <th>: {{$list->drive->category}}</th>

                                <th>Plate Number</th>
                                <th>: {{ $list->drive->plate_number }}</th>
                            </tr>
                        @endif

                        <tr class="">
                            <th>Store Rating</th>
                            <th>
                                @for ($i = 1; $i <= 5; $i++)
                                    @if ($i <= $list->store_rating)
                                        <span class="fa fa-star checked text-danger"></span>
                                    @else
                                        <span class="fa fa-star"></span>
                                    @endif
                                @endfor
                            </th>
                            <th>Store Review</th>
                            <th>{{ $list->store_review }}</th>
                        </tr>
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
                       {{--@if ($show_accept)
                        <button class="cancel-selection bg-success d-none" data-role="accept-order" href="{{url('admin/food/order/change_status')}}" value="{{ config('global.order_status_accepted') }}" order_id="{{$list->order_id}}">Set Status as Food Served</button>
                        @endif--}}

                           @if ($list->status == config('global.order_payment_completed'))
                               <button class="cancel-selection bg-success d-none" data-role="accept-order" href="{{url('admin/food/order/change_status')}}" value="{{ config('global.order_status_accepted') }}" order_id="{{$list->order_id}}">Set Status as Food Served</button>
                           @endif

                    <?php if(!empty($list->products)) { ?>
                    <form>
                        <div class="action-divs d-flex align-items-center">
                            
                        </div>
                        <div class="product-order-details-div">
                            <div class="row">
                                <div class="col-xl-12 col-lg-12 col-md-12 col-sm-6 mb-3">
                                    <?php foreach($list->products as $datavalue) { ?>
                                    <div class="row">
                                        <div class="col-xl-12 col-lg-6 col-md-12 col-sm-6 mb-3">
                                            <div class="product-headeing-title">
                                                <h4>Products</h4>
                                            </div>
                                            <div class="product_details-flex d-flex">
                                                <div class="producT_img">
                                                    <img src="{{$datavalue->product->getPrimaryImage() ?? ''}}" style="width:100px;height:100px;object-fit:cover;">
                                                </div>
                                                <div class="product_content">
                                                    <h4 class="product-name">{{$datavalue->product->product_name ?? ''}}</h4>
                                                    
                                                    <p><strong>Quantity: </strong> {{$datavalue->quantity}}</p>
                                                    <!-- <p><strong>Shipping Charge: </strong> {{ number_format($datavalue->shipping_charge,2) }}</p> -->
                                                    <p><strong>Total: </strong> {{$datavalue->total}}</p>
                                                    
                                                    @if(isset($datavalue->combo_items) && !empty($datavalue->combo_items))
                                                        @foreach($datavalue->combo_items as $combo)
                                                            <hr>
                                                            <div class="product_details-flex d-flex">
                                                                
                                                                <div class="product_content">
                                                                    <h4 class="product-name"><strong>Add-on: </strong>{{$combo->product_item->product_name ?? ''}}</h4>
                                                                    
                                                                    <p><strong>Quantity: </strong> {{$combo->combo_quantity}}</p>
                                                                    <!-- <p><strong>Shipping Charge: </strong> {{ number_format($datavalue->shipping_charge,2) }}</p> -->
                                                                    <!--<p><strong>Total ( {{$combo->combo_quantity}} * {{$combo->combo_unit_price}}) : </strong> {{$combo->combo_total_price}}</p>-->
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    @endif

                                                </div>
                                            </div>
                                        </div>
                                        
                                    </div>
                                    <?php } ?>
                                </div>
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3 d-none">
                                    <div class="product-headeing-title">
                                        <h4>Order Status</h4>
                                    </div>
                                    <div class="delivery-status-block">
                                        <ul class="list-unstyled">

                                            <li class="delivered @if($list->status >= config('global.order_payment_completed')) active @endif"><button class="btn-design">{{food_seller_order_status(config('global.order_payment_completed'))}}</button></li>
                                            @if($list->status >= config('global.order_payment_completed'))
                                                <li class="delivered active"><button class="btn-design">{{food_seller_order_status(config('global.order_status_pending'))}}</button></li>
                                            @endif
                                            <li class="accepted @if($list->status >= config('global.order_status_delivered')) active @endif"><button class="btn-design">Food Served</button></li>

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
    <script src="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.js"></script>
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

        function printPage() {
            
            var printContents = document.getElementById('print-section').innerHTML;
            

            var originalContents = document.body.innerHTML;  
            document.body.innerHTML = printContents;  
            
            window.print();  
            
            document.body.innerHTML = originalContents;  
        }

    </script>
@stop
