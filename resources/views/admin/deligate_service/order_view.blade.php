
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

                <h4>Order NO: {{$list->service_invoice_id}} </h4>
                <div class="table-responsive">
                <table width="100%">
                    <thead>
                        <tr>
                            <th>Service.</th>
                            <th>: {{$list->deligate_service->service_name}}</th>
                            <th>Customer</th>
                            <th>: {{$list->user->name}}</th>
                        </tr>
                        <tr>
                            <th>Pickup location</th>
                            <th>: {{$list->pickup_location}}</th>
                            <th>Dropoff Location</th>
                            <th>{{$list->dropoff_location}}</th>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <th>: {{$list->service_description}}
                            <th>Created on.</th>
                            <th>: {{web_date_in_timezone($list->created_at,'d-M-Y h:i A')}} </th>

                        </tr>
                      <tr>
                            <th>Special Cate</th>
                            <th>: {{$list->special_care}}</th>
                            <th>Payment Mode</th>
                            <th>{{ getPaymentMode($list->payment_method) }}</th>
                        </tr>
                        <tr>
                            <th>Delivery Charges</th>
                            <th>: {{number_format($list->delivery_charge, 2, '.', '')}}</th>
                        </tr>
                        <tr>
                            <th>Service Charge</th>
                            <th>: {{number_format($list->service_charge, 2, '.', '')}}</th>
                            <th>Bill Total</th>
                            <th>{{$list->bill_total}}</th>
                        </tr>



                        <tr>
                            <th>Tax</th>
                            <th>{{number_format($list->tax, 2, '.', '')}}</th>
                            <th>Grand Total</th>
                            <th>: {{number_format($list->grand_total, 2, '.', '')}} </th>
                            
                        </tr>
                        <tr>
                            <th>Application Fee Deducted From delivery charge</th>
                            <th>: {{number_format($list->application_fee_deducted_from_delivery_charge, 2, '.', '')}} </th>
                            <th>Order Status</th>
                            <th>{{get_deligate_service_status_text($list->service_status)}}</th>
                        </tr>
                        <tr>
                            <th>Driver</th>
                            <th>
                                @if(isset($list->driver->name) && $list->driver->name!='')
                                {{$list->driver->name}} <br> {{ '+'.$list->driver->dial_code}} {{$list->driver->phone}}
                                @endif
                                <br>
                                {{$list->delivery_type->deligate_name}}
                            </th>
                            @if($list->delivery_date)
                            <th>Delivery Date</th>
                            <th>: {{web_date_in_timezone($list->delivery_date,'d-M-Y h:i A')}}</th>
                            @endif
                        </tr>
                        
                      
                    </thead>

                </table>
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
