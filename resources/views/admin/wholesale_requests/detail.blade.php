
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
                            <th>: {{$list->user->name}}</th>
                        </tr>
                        <tr>
                            <th>Bill No.</th>
                            <th>: {{$list->invoice_id}}</th>
                            <th>Required Quantity </th>
                            <th>:
                                {{$list->required_quantity}}
                        </th>
                        </tr>
                        <tr>
                            <th> Unit Price</th>
                            <th>: {{number_format($list->total_amount, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>
                            
                        </tr>
                        <tr>
                            <th>Total Amount</th>
                            <th>: {{number_format($list->total_amount, 2, '.', '')}}</th>
                            <th>Store</th>
                            <th>{{$list->store->name}}<br>{{$list->store->dial_code}}{{$list->store->phone}}</th>
                        </tr>
                      <tr>
                            <th>VAT</th>
                            <th>: {{number_format($list->tax, 2, '.', '')}}</th>
                            <th>Payment Mode</th>
                            <th>:

                                @if($list->payment_method==1)
                                    Card
                                @endif  
                                @if($list->payment_method==2)
                                    Wallet
                                @endif  
                                @if($list->payment_method==3)
                                    Apple Pay
                                @endif 
                            
                            </th>
                        </tr>
                        

                        
                         
                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            <th>Request Status</th>
                            <th>{{wholesale_status($list->request_status)}}</th>
                        </tr>
                        <tr>
                            @if ($list->completed_on)
                            <th>Completed on</th>
                            <th>: {{web_date_in_timezone($list->completed_on,'d-M-Y h:i A')}} </th>
                            @endif
                            <th>Product</th>
                            <th>{{ $list->product->product_name }}</th>
                        </tr>
                        @if($list->rating)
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
                            <th>Review from Customer</th>
                            <th>{{ $list->review }}</th>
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
                    @if ($show_accept)
                    <div class="row mb-2">
                        
                        <div class="col-md-3">
                            <label for="">Amount</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control">
                        </div>
                        
                        
                    </div>
                    <button class="cancel-selection bg-success" data-role="accept-order" href="{{url('admin/wholesale/accept')}}" value="{{ config('global.wholesale_quote_added') }}" service_id="{{$list->id}}">Accept Order</button>
                    @endif
                    
                    @if ($show_reject)
                    <button class="cancel-selection" data-role="reject-order" href="{{url('admin/wholesale/reject')}}" service_id="{{$list->id}}">Reject Order</button>
                    @endif
                    {{-- @if($show_cancel)
                        <button class="cancel-selection" data-role="cancel-order" href="{{url('admin/wholesale/cancel')}}"  service_id="{{$list->id}}" title="Confirm Cancel Order" message="Are you sure that you want to cancel this order?">Cancel Order</button>
                    @endif --}}
                    @if ($waiting_for_customer)
                    <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Waiting for Customer to Accept</button>
                    @endif
                    @if ($show_service_on_the_way)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('admin/wholesale/on_the_way')}}"  service_id="{{$list->id}}">Ready For Delivery</button>
                    @endif
                    @if ($show_service_work_started)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('admin/wholesale/work_start')}}"  service_id="{{$list->id}}">Start Work</button>
                    @endif
                    @if ($show_complete)
                    <button class="cancel-selection  bg-success" data-role="dispatched" href="{{url('admin/service/work_complete')}}" value="{{ config('global.order_status_dispatched') }}" service_id="{{$list->id}}">Complete Work</button>
                    @endif
                    @if ($show_pending_payment)
                    <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Pending Payment</button>
                    @endif
                    @if($show_finish)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('admin/wholesale/finish')}}"  service_id="{{$list->id}}">Finish Work</button>
                    @endif
                    <div class="product-order-details-div">
                        <div class="row">
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Remark</th>
                                            <th>: {{$list->remark}}</th>
                                            
                                        </tr>
                                        
                                    </thead>
                                </table>
                                
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                <div class="product-headeing-title">
                                    <h4>Request Status</h4>
                                </div>
                                <div class="delivery-status-block">
                                    <ul class="list-unstyled">
                                        <li class="pending @if($list->request_status >= config('global.wholesale_status_pending')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_status_pending'))}}</button></li>
                                        @if($list->request_status != config('global.wholesale_status_rejected'))
                                        <li class="accepted @if($list->request_status >= config('global.wholesale_quote_added')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_quote_added'))}}</button></li>
                                            @if($list->request_status != config('global.wholesale_quote_rejected'))
                                                <li class="ready-for-delivery @if($list->request_status >= config('global.wholesale_quote_accepted')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_quote_accepted'))}}</button></li>
                                                
                                                <li class="delivered @if($list->request_status >= config('global.wholesale_on_the_way')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_on_the_way'))}}</button></li>
                                                
                                                <li class="delivered @if($list->request_status >= config('global.wholesale_payment_completed')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_payment_completed'))}}</button></li>
                                                <li class="delivered @if($list->request_status >= config('global.wholesale_completed')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_completed'))}}</button></li>
                                            @else
                                            <li class="delivered @if($list->request_status >= config('global.wholesale_quote_rejected')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_quote_rejected'))}}</button></li>
                                            @endif
                                        @else
                                        <li class="delivered @if($list->request_status >= config('global.wholesale_status_rejected')) active @endif"><button class="btn-design">{{wholesale_status(config('global.wholesale_status_rejected'))}}</button></li>
                                        @endif

                                    </ul>
                                </div>

                                
                            </div>
                        </div>
                    </div>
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
            var id = $(this).attr('service_id');
            var title = $(this).attr('title') || 'Confirm Status Change';
            var accept_note = $('#accept_note').val()
            var amount = $('#amount').val()
            var service_charges = $('#service_charges').val()

            if (status_id == '{{ config('global.service_quote_added') }}' && (accept_note == '' || amount == '' || service_charges == '')) {
                App.alert('Please enter quote details', 'Failed!');
                return;
            }

            App.confirm(title, msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "id": id,
                        'accept_note':accept_note,
                        'amount':amount,
                        'service_charges':service_charges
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
