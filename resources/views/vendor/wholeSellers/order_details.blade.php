
@extends("vendor.template.layout")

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
                            {{-- <th>Delivery Address</th>
                            <th>: @if(!empty($shiping_address)) 
                                <?php $shipdata = $shiping_address; ?>
                                {{$shipdata->full_name}}, <br>
                                {{$shipdata->building_name}},<br>
                                {{$shipdata->dial_code}} {{$shipdata->phone}}<br>

                              @endif
                        </th> --}}
                        </tr>
                        <tr>
                            <th>Sale Amount</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>
                            
                        </tr>
                      <tr>
                            <th>VAT</th>
                            <th>: {{number_format($list->tax, 2, '.', '')}}</th>
                            <th>Payment Mode</th>
                            <th>:

                                @if($list->payment_method==1)
                                    Wallet
                                @endif  
                                @if($list->payment_method==2)
                                    Card
                                @endif  
                                @if($list->payment_method==3)
                                    Apple Pay
                                @endif 
                            
                            </th>
                        </tr>
                        <tr>
                            {{-- <th>Discount</th>
                            <th>: {{number_format($list->discount, 2, '.', '')}}</th> --}}
                            <th>Store</th>
                            <th>{{$list->store->name}}<br>{{$list->store->dial_code}}{{$list->store->phone}}</th>
                        </tr>

                        
                         
                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            <th>Order Status</th>
                            <th>{{wholesale_store_status($list->request_status)}}</th>
                        </tr>
                        <tr>
                            <th>Rating</th>
                            <th>
                                @for ($i = 1; $i <= 5; $i++)
                                    @if ($i <= $list->rating)
                                        <span class="fa fa-star checked text-danger"></span>
                                    @else
                                        <span class="fa fa-star"></span>
                                    @endif
                                @endfor
                            </th>
                            <th>Review</th>
                            <th>{{ $list->review }}</th>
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
                    @if ($show_accept)
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <label for="">Amount</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control">
                        </div>
                    </div>
                    <button class="cancel-selection bg-success" data-role="accept-order" href="{{url('vendor/wholesale/order/change_status')}}" value="{{ config('global.wholesale_quote_added') }}" order_id="{{$list->id}}">Accept Order</button>
                    @endif
                    @if ($show_reject)
                    <button class="cancel-selection" data-role="reject-order" href="{{url('vendor/wholesale/order/change_status')}}" value="{{ config('global.wholesale_status_rejected') }}" order_id="{{$list->id}}">Reject Order</button>
                    @endif
                    @if ($show_ready_for_delivery)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/wholesale/order/change_status')}}" value="{{ config('global.wholesale_on_the_way') }}" order_id="{{$list->id}}">Ready For Delivery</button>
                    @endif
                    @if ($show_delivered)
                    <button class="cancel-selection  bg-success" data-role="delivered" href="{{url('vendor/wholesale/order/change_status')}}" value="{{ config('global.wholesale_completed') }}" order_id="{{$list->id}}">Deliver</button>
                    @endif
                    
                    </div>
                    <?php if(!empty($list->product)) { ?>
                    <form>
                        <div class="action-divs d-flex align-items-center">
                            
                        </div>
                        <div class="product-order-details-div">
                            <div class="row">
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                    <div class="row">
                                        <div class="col-xl-12 col-lg-6 col-md-12 col-sm-6 mb-3">
                                            <div class="product-headeing-title">
                                                <h4>Product</h4>
                                            </div>
                                            <div class="product_details-flex d-flex">
                                                <div class="producT_img">
                                                    
                                                    <img src="{{$list->product->ProductImages->first()->image ?? ''}}" style="width:100px;height:100px;object-fit:cover;">
                                                    
                                                </div>
                                                <div class="product_content">
                                                    <h4 class="product-name">{{$list->product->product_name}}</h4>
                                                    
                                                    <p><strong>Quantity: </strong> {{$list->required_quantity}}</p>
                                                    <p><strong>Total: </strong> {{$list->grand_total}}</p>

                                                </div>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <div class="product-headeing-title">
                                        <h4>Delivery Status</h4>
                                    </div>
                                    <div class="delivery-status-block">
                                        <ul class="list-unstyled">
                                            <li class="pending @if($list->request_status >= config('global.wholesale_status_pending')) active @endif"><button class="btn-design">Pending</button></li>
                                            @if($list->request_status != config('global.wholesale_status_rejected'))
                                                <li class="accepted @if($list->request_status >= config('global.wholesale_quote_added')) active @endif"><button class="btn-design">Accepted</button></li>
                                                @if ($list->request_status != config('global.wholesale_quote_rejected'))
                                                <li class="accepted @if($list->request_status >= config('global.wholesale_quote_accepted')) active @endif"><button class="btn-design">Accepted by Customer</button></li>
                                                <li class="ready-for-delivery @if($list->request_status >= config('global.wholesale_payment_completed')) active @endif"><button class="btn-design">Payment Complete</button></li>
                                                <li class="ready-for-delivery @if($list->request_status >= config('global.wholesale_on_the_way')) active @endif"><button class="btn-design">On the way</button></li>
                                                <li class="ready-for-delivery @if($list->request_status >= config('global.wholesale_completed')) active @endif"><button class="btn-design">Completed</button></li>
                                                @else
                                                <li class="accepted @if($list->request_status >= config('global.wholesale_quote_rejected')) active @endif"><button class="btn-design">Quote Rejected by Customer</button></li>
                                                @endif
                                            @else
                                                <li class="delivered @if($list->request_status >= config('global.wholesale_status_rejected')) active @endif"><button class="btn-design">Rejected</button></li>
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
            var amount = $('#amount').val()

            if (status_id == '{{ config('global.service_quote_added') }}' && ( amount == '')) {
                App.alert('Please enter amount', 'Failed!');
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
                        "amount": amount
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
