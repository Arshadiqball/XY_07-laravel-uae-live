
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
                        
                <h4>Order NO: {{$list->subscription_invoice_id}} </h4>
                <div class="table-responsive">
                <table width="100%">
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>: {{$list->subscription_invoice_id}}</th>
                            <th>Customer</th>
                            <th>: {{$list->user->name}}</th>
                        </tr>
                        <tr>
                            <th>Bill No.</th>
                            <th>: {{$list->subscription_invoice_id}}</th>
                            <th>Service Charge </th>
                            <th>:
                                {{$list->service_charge??'NA'}}
                        </th>
                        </tr>
                        <tr>
                            <th> Amount</th>
                            <th>: {{number_format($list->sub_total, 2, '.', '')}}</th>
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>
                            
                        </tr>
                        <tr>
                            {{-- <th>Service Charge</th>
                            <th>: {{number_format($list->service_charge, 2, '.', '')}}</th> --}}
                            <th>VAT</th>
                            <th>: {{number_format($list->tax, 2, '.', '')}}</th>
                            <th>Store</th>
                            <th>{{$list->store->name}}<br>{{$list->store->dial_code}}{{$list->store->phone}}</th>
                        </tr>
                        
                        <tr>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            <th>Status</th>
                            <th>{{gym_status($list->subscription_status)}}</th>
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
                    <div class="cancel_btn">
                        @if ($show_accept)
                        <div class="row mb-1 d-none">
                            <div class="col-md-6">
                                <label for="">Accept Note</label>
                                <input type="text" name="accept_note" id="accept_note" required class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="">Subscription Number</label>
                                <input type="text" name="subscription_number" id="subscription_number" class="form-control">
                            </div>
                        </div>

                        <button class="cancel-selection bg-success" data-role="accept-booking" href="{{url('vendor/gym/orders/change_status')}}" value="{{ config('global.gym_status_completed') }}" data-id="{{$list->id}}" data-subscription_no="{{ $list->subscription_no }}">Confirm Subscription</button>
                        @endif
                        @if ($show_reject)
                        <button class="cancel-selection" data-role="reject-booking" href="{{url('vendor/gym/orders/change_status')}}" value="{{ config('global.gym_status_rejected') }}" data-id="{{$list->id}}" data-subscription_no="{{ $list->subscription_no }}">Reject Subscription</button>
                        @endif
                        {{-- @if($show_cancel)
                            <button class="cancel-selection" data-role="cancel-booking" href="{{url('vendor/gym/orders/change_status')}}" value="{{ config('global.gym_status_cancelled') }}" data-id="{{$list->id}}" data-subscription_no="{{ $list->subscription_no }}" title="Confirm Cancel Subscription" message="Are you sure that you want to cancel this subscription?">Cancel Subscription</button>
                        @endif --}}
                    </div>
                    <div class="product-order-details-div">
                        <div class="row">
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Subscription </th>
                                            <th>: {{$list->subscription_title}}</th>
                                            
                                        </tr>
                                        <tr>
                                            <th>No of days </th>
                                            <th>: {{$list->subscription_no_of_days}}</th>
                                            
                                        </tr>
                                        <tr>
                                            <th>End Date </th>
                                            <th>: {{$list->subscription_end_date}}</th>
                                            
                                        </tr>
                                        <!--<tr>-->
                                        <!--    <th> Note</th>-->
                                        <!--    <th>: {{$list->note??'NA'}}</th>-->
                                            
                                        <!--</tr>-->
                                        <tr>
                                            <th>Customer</th>
                                            <th>: {{$list->full_name}}<br>
                                                :  {{$list->age}},{{$list->gender}}<br>
                                                :  {{$list->dial_code}} {{$list->phone}}<br>
                                                :  {{$list->email}}
                                         </th>
                                            
                                        </tr>
                                    </thead>
                                </table>
                                
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                <div class="product-headeing-title">
                                    <h4>Subscription Status</h4>
                                </div>
                                <div class="delivery-status-block">
                                    <ul class="list-unstyled">
                                        <li class="pending @if($list->subscription_status >= config('global.gym_status_pending')) active @endif">
                                            <button class="btn-design">{{gym_status(config('global.gym_status_pending'))}}</button>
                                        </li>
                                        @if($list->subscription_status == config('global.gym_status_completed'))
                                        <li class="accepted @if($list->subscription_status >= config('global.gym_status_completed')) active @endif">
                                            <button class="btn-design">{{gym_status(config('global.gym_status_completed'))}}</button>
                                        </li>
                                        @else
                                        <li class="delivered @if($list->subscription_status >= config('global.gym_status_rejected')) active @endif">
                                            <button class="btn-design">{{gym_status(config('global.gym_status_rejected'))}}</button>
                                        </li>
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
            var id = $(this).data('id');
            var title = $(this).attr('title') || 'Confirm Status Change';
            var accept_note = $('#accept_note').val()
            var subscription_no = $('#subscription_number').val()

            // if (status_id == 1 && (subscription_no == '')) {
            //     App.alert('Please enter subscription number', 'Failed!');
            //     return;
            // }

            App.confirm(title, msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "status_id": status_id,
                        "id": id,
                        'accept_note':accept_note,
                        'subscription_no':subscription_no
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
