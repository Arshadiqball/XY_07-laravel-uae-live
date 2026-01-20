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

                        <h4>Order NO: {{$list->booking_id}} </h4>
                        <div class="table-responsive">
                            <table width="100%">
                                <thead>
                                    <tr>
                                        <th>Order No.</th>
                                        <th>: {{$list->booking_id}}</th>
                                        <th>Customer</th>
                                        <th>: {{$list->user->name}}</th>
                                    </tr>
                                    <tr>
                                        <th>Bill No.</th>
                                        <th>: {{$list->booking_id}}</th>
                                        <th>Booking Date </th>
                                        <th>:
                                            {{ \Carbon\Carbon::parse($list->start_date_time)->format('d-M-Y') }}
                                        </th>
                                    </tr>
                                    <tr>
                                        <th> Amount</th>
                                        <th>: {{number_format($list->booking_price, 2, '.', '')}}</th>
                                        @if ($list->diffInDays() > 1)
                                        <th>Booking End Date </th>
                                        <th>:
                                            {{\Carbon\Carbon::parse($list->start_date_time)->format('d-M-Y')}}
                                        </th>
                                        @endif

                                    </tr>
                                    <tr>
                                        <th>Service Charge</th>
                                        <th>: {{number_format($list->service_charges, 2, '.', '')}}</th>
                                        <th>Created on.</th>
                                        <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>
                                    </tr>
                                    <tr>
                                        <th>VAT</th>
                                        <th>: {{number_format($list->tax_charges, 2, '.', '')}}</th>
                                        <th>Vendor</th>
                                        <th>{{$list->vendor->name}}<br>{{$list->vendor->dial_code}}{{$list->vendor->phone}}
                                        </th>
                                    </tr>
                                    <tr>
                                        <th>Tip</th>
                                        <th>: {{number_format($list->tip_amount, 2, '.', '')}}</th>
                                        
                                    </tr>



                                    <tr>
                                        <th>Grand Total</th>
                                        <th>: {{number_format($list->total_amount, 2, '.', '')}} </th>
                                        <th>Status</th>
                                        <th>{{seller_reservation_status($list->status)}}</th>
                                    </tr>
                                    @if($list->ratings)
                                    <tr>
                                        <th>Vendor Rating</th>
                                        <th>
                                            @for ($i = 1; $i <= 5; $i++)
                                                @if ($i <= $list->ratings->ratings)
                                                    <span class="fa fa-star checked text-danger"></span>
                                                @else
                                                    <span class="fa fa-star"></span>
                                                @endif
                                            @endfor
                                        </th>
                                        <th>Review from Customer</th>
                                        <th>{{ $list->ratings->review }}</th>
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
                            <button class="cancel-selection bg-success" data-role="accept-booking" href="{{url('admin/reservation/change_status/')}}" value="{{ config('global.booking_status_reserved') }}" data-id="{{$list->id}}">Confirm Booking</button>
                            @endif
                            @if ($show_reject)
                            <button class="cancel-selection" data-role="reject-booking" href="{{url('admin/reservation/change_status/')}}" value="{{ config('global.booking_status_rejected') }}" data-id="{{$list->id}}">Reject Booking</button>
                            @endif
                            @if ($show_pending_payment)
                            <button disabled class="cancel-selection bg-secondary" data-role="pending-payment">Pending Payment</button>
                            @endif
                            {{-- @if($show_cancel)
                                <button class="cancel-selection" data-role="cancel-booking" href="{{url('admin/reservation/change_status/')}}" value="{{ config('global.reservation_status_cancelled') }}" data-id="{{$list->id}}" title="Confirm Cancel Booking" message="Are you sure that you want to cancel this booking?">Cancel Booking</button>
                            @endif --}}
                            
                            @if ($list->status == 2)
                            <div class="row mb-2">
                                <div class="col-md-3" >
                                    <label for="">Otp</label>
                                    <input type="number" name="otp" id="otp" max="999" min="100" class="form-control">
                                </div>
                            </div>
                            <button class="cancel-selection bg-success" data-role="complete-booking" href="{{url('admin/reservation/change_status/')}}" value="{{ config('global.booking_status_completed') }}" data-id="{{$list->id}}">Complete Booking</button>
                            @endif
                        </div>
                        <div class="product-order-details-div">
                            <div class="row">
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 mb-3">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Reservation </th>
                                                <th>: {{$list->reservation_products->name ?? '-'}}</th>

                                            </tr>
                                            <tr>
                                                <th>No of days </th>
                                                <th>: {{$list->diffInDays()}}</th>

                                            </tr>
                                            <tr>
                                                <th>Date </th>
                                                <th>: {{\Carbon\Carbon::parse($list->start_date_time)->format('d-M-Y')}}
                                                </th>

                                            </tr>
                                            @if ($list->diffInDays() > 1)
                                            <tr>
                                                <th>Booking End Date </th>
                                                <th>: {{\Carbon\Carbon::parse($list->end_date_time)->format('d-M-Y')}}
                                                </th>

                                            </tr>
                                            @endif
                                            @if ($list->activity_type_id == $HOTEL_ACTIVITY_ID)
                                            <tr>
                                                <th>Room(s)</th>
                                                <th>: {{$list->hotel_detail->count ?? 1}}
                                                </th>
                                            </tr>
                                            <tr>
                                                <th>Adults</th>
                                                <th>: {{$list->hotel_detail->adults ?? 0}}
                                                </th>
                                            </tr>
                                            <tr>
                                                <th>Children above 2</th>
                                                <th>: {{$list->hotel_detail->children_above_two ?? 0}}
                                                </th>
                                            </tr>
                                            <tr>
                                                <th>Children below 2</th>
                                                <th>: {{$list->hotel_detail->children_below_two ?? 0}}</th>
                                            </tr>
                                            @endif
                                            @if ($list->activity_type_id == $PLAYGROUND_ACTIVITY_ID)
                                                <tr>
                                                    <th>Slot</th>
                                                    <th>{{ $list->bookingTimeSlot->getSlotValue() }} </th>
                                                </tr>
                                            @endif
                                            <tr>
                                                <th>Customer</th>
                                                <th>: {{$list->user->name ?? ''}}<br>
                                                    : +{{$list->user->dial_code}} {{$list->user->phone}}<br>
                                                    : {{$list->user->email}}
                                                </th>

                                            </tr>
                                        </thead>
                                    </table>

                                </div>
                                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <div class="product-headeing-title">
                                        <h4>Reservation Status</h4>
                                    </div>
                                    <div class="delivery-status-block">
                                        <ul class="list-unstyled">
                                            <li class="pending @if($list->status >= config('global.booking_status_waiting_for_confirmation')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.booking_status_waiting_for_confirmation')) }}</button></li>
                                            @if($list->status != config('global.reservation_status_cancelled') && $list->status != config('global.order_status_rejected'))
                                            <li class="accepted @if($list->status >= config('global.booking_status_booking_confirmed')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.booking_status_booking_confirmed')) }}</button></li>
                                            <li class="ready-for-delivery @if($list->status >= config('global.booking_status_wait_for_schedule')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.booking_status_wait_for_schedule')) }}</button></li>
                                            {{-- <li class="dispatched @if($list->status >= config('global.booking_status_reserved')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.booking_status_reserved')) }}</button></li> --}}
                                            <li class="delivered @if($list->status >= config('global.booking_status_completed')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.booking_status_completed')) }}</button></li>
                                            @elseif ($list->status == config('global.order_status_rejected'))
                                            <li class="delivered @if($list->status >= config('global.order_status_rejected')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.order_status_rejected')) }}</button></li>
                                            @else
                                            <li class="delivered @if($list->status >= config('global.reservation_status_cancelled')) active @endif"><button class="btn-design">{{ seller_reservation_status(config('global.reservation_status_cancelled')) }}</button></li>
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
        var otp = $("#otp").val();
        if(status_id == '{{ config('global.booking_status_completed') }}' && otp == ''){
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
                    "status_id": status_id,
                    "id": id,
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