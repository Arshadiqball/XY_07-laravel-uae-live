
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

                <h4>Order NO: {{$list->service_invoice_id}} </h4>
                <div class="table-responsive">
                <table width="100%">
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>: {{$list->service_invoice_id}}</th>
                            <th>Customer</th>
                            <th>: {{$list->user->name}}</th>
                        </tr>
                        <tr>
                            <th>Bill No.</th>
                            <th>: {{$list->service_invoice_id}}</th>
                            <th>Location </th>
                            <th>:
                                {{$list->location_name}}
                        </th>
                        </tr>
                        <tr>
                            <th> Amount</th>
                            <th>: {{number_format($list->amount, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>

                        </tr>
                        <tr>
                            <th></th>
                            <th></th>
                            <th>Store</th>
                            <th>{{$list->store->name}}<br>+{{$list->store->dial_code}}{{$list->store->phone}}</th>
                        </tr>
                      <tr>
                            <th>Tax</th>
                            <th>: {{number_format($list->tax, 2, '.', '')}}</th>
                            <th>Payment Mode</th>
                            <th>:

                                @if($list->payment_method==1)
                                    Card
                                @endif
                                @if($list->payment_method==2)
                                    Cash
                                @endif
                                @if($list->payment_method==3)
                                    Wallet
                                @endif

                            </th>
                        </tr>




                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->total_amount, 2, '.', '')}} </th>
                            <th>Service Status</th>
                            <th>{{service_status($list->status)}}</th>
                        </tr>
                        <tr>
                            @if ($list->completed_on)
                            <th>Completed on</th>
                            <th>: {{web_date_in_timezone($list->completed_on,'d-M-Y h:i A')}} </th>
                            @endif
                            <th></th>
                            <th></th>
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
                    <div class="row mb-2 d-none">
                        <div class="col-md-3" >
                            <label for="">Accept Note</label>
                            <input type="text" name="accept_note" id="accept_note" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="">Amount</label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="">Service Charges</label>
                            <input type="number" step="0.01" name="service_charges" id="service_charges" class="form-control">
                        </div>

                    </div>
                    <button class="cancel-selection bg-success" data-role="accept-order" href="{{url('vendor/service/accept')}}" value="{{ config('global.service_quote_accepted') }}" service_id="{{$list->id}}">Accept Order</button>
                    @endif

                    @if ($show_reject)
                    <button class="cancel-selection" data-role="reject-order" href="{{url('vendor/service/reject')}}" service_id="{{$list->id}}">Reject Order</button>
                    @endif
                    {{-- @if($show_cancel)
                        <button class="cancel-selection" data-role="cancel-order" href="{{url('vendor/service/cancel')}}"  service_id="{{$list->id}}" title="Confirm Cancel Order" message="Are you sure that you want to cancel this order?">Cancel Order</button>
                    @endif --}}
                    @if ($waiting_for_customer)
                    <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Waiting for Customer to Accept</button>
                    @endif
                    @if ($show_service_on_the_way)
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/on_the_way')}}"  service_id="{{$list->id}}">On The Way</button>
                    @endif
                    @if ($show_service_work_started)
                    <div class="row mb-2">
                        <div class="col-md-3" >
                            <label for="">Otp</label>
                            <input type="number" name="otp" id="otp" max="999" min="100" class="form-control">
                        </div>
                    </div>
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/work_start')}}" value="{{config('global.service_on_the_way')}}"  service_id="{{$list->id}}">Reached Site</button>
                    @endif
                    @if ($show_complete)
                    <!--        <div class="row mb-2">-->
                    <!--        <div class="col-md-3">-->
                    <!--            <label for="">Complete Work Note</label>-->
                    <!--            <input type="text" name="accept_note" id="accept_note" class="form-control">-->
                    <!--        </div>-->
                    <!--        </div>-->
                    <!--<button class="cancel-selection  bg-success" data-role="dispatched" href="{{url('vendor/service/work_complete')}}" value="{{ config('global.order_status_dispatched') }}" service_id="{{$list->id}}">Complete Work</button>-->
                    <!--<button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/finish')}}"  service_id="{{$list->id}}">Finish Work</button>-->
                    <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/finish')}}"  service_id="{{$list->id}}">Work Completed</button>
                    @endif
                    @if ($show_pending_payment)
                    <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Pending Payment</button>
                    @endif
                    @if($show_finish)
                        @if($list->payment_method == 2)
                            <p>Payment Received?</p>
                                <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/finish')}}"  service_id="{{$list->id}}">Yes</button>
                                <button class="cancel-selection  bg-secondary" data-role="ready-for-delivery" disabled>No</button>
                        @else
                        <button class="cancel-selection  bg-success" data-role="ready-for-delivery" href="{{url('vendor/service/finish')}}"  service_id="{{$list->id}}">Work Completed</button>
                    @endif
                    @endif
                    <div class="product-order-details-div">
                        <div class="row">
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Service Description</th>
                                            <th>: {{$list->description}}</th>

                                        </tr>
                                        <!--<tr>-->
                                        <!--    <th>Accept Note</th>-->
                                        <!--    <th>: {{$list->accept_note??'NA'}}</th>-->

                                        <!--</tr>-->
                                        <!--<tr>-->
                                        <!--    <th>Payment Note</th>-->
                                        <!--    <th>: {{$list->payment_note??'NA'}}</th>-->
                                        <!--</tr>-->
                                    </thead>
                                </table>
                                @if($list->serviceImage()->isNotEmpty())
                                    <div class="images">
                                        <h4>Uploads</h4>
                                        @foreach($list->serviceImage() as $item)
                                            <a href="{{$item->image}}" target="_blank"><img width="100" height="100" src="{{$item->image}}"></a>
                                        @endforeach
                                    </div>
                                    @endif
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                <div class="product-headeing-title">
                                    <h4>Service Status</h4>
                                </div>
                                <div class="delivery-status-block">
                                    <ul class="list-unstyled">
                                        <li class="pending @if($list->status >= config('global.service_status_pending')) active @endif"><button class="btn-design">{{service_status(config('global.service_status_pending'))}}</button></li>
                                        @if($list->status != config('global.service_status_rejected'))
                                        <li class="accepted @if($list->status >= config('global.service_quote_added')) active @endif"><button class="btn-design">{{service_status(config('global.service_quote_added'))}}</button></li>
                                            @if($list->status != config('global.service_quote_rejected'))
                                                <!--<li class="ready-for-delivery @if($list->status >= config('global.service_quote_accepted')) active @endif"><button class="btn-design">{{service_status(config('global.service_quote_accepted'))}}</button></li>-->
                                                <!--<li class="dispatched @if($list->status >= config('global.service_location_added')) active @endif"><button class="btn-design">{{service_status(config('global.service_location_added'))}}</button></li>-->
                                                <li class="delivered @if($list->status >= config('global.service_on_the_way')) active @endif"><button class="btn-design">{{service_status(config('global.service_on_the_way'))}}</button></li>
                                                <!--<li class="delivered @if($list->status >= config('global.service_work_started')) active @endif"><button class="btn-design">{{service_status(config('global.service_work_started'))}}</button></li>-->
                                                <!--<li class="delivered @if($list->status >= config('global.service_work_completed')) active @endif"><button class="btn-design">{{service_status(config('global.service_work_completed'))}}</button></li>-->
                                                <!--<li class="delivered @if($list->status >= config('global.service_payment_completed')) active @endif"><button class="btn-design">{{service_status(config('global.service_payment_completed'))}}</button></li>-->
                                                <li class="delivered @if($list->status >= config('global.service_service_completed')) active @endif"><button class="btn-design">{{service_status(config('global.service_service_completed'))}}</button></li>
                                            @else
                                            <li class="delivered @if($list->status >= config('global.service_quote_rejected')) active @endif"><button class="btn-design">{{service_status(config('global.service_quote_rejected'))}}</button></li>
                                            @endif
                                        @else
                                        <li class="delivered @if($list->status >= config('global.service_status_rejected')) active @endif"><button class="btn-design">{{service_status(config('global.service_status_rejected'))}}</button></li>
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
            var otp = $('#otp').val();

            if (status_id == '{{ config('global.service_quote_added') }}' && (accept_note == '' || amount == '' || service_charges == '')) {
                App.alert('Please enter quote details', 'Failed!');
                return;
            }
            
            if(status_id == '{{ config('global.service_on_the_way') }}' && otp == ''){
                App.alert('Please enter otp', 'Failed!');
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
                        'service_charges':service_charges,
                        'otp':otp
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
