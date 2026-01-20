@extends("vendor.template.layout")

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section('content')
    <div class="card">
        <div class="card-body">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">
                <form action="" method="get">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Date From</label>
                            <input type="text" name="from" class="form-control flatpickr-input" autocomplete="off" value="{{ $from??'' }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Date To</label>
                            <input type="text" name="to" class="form-control flatpickr-input" autocomplete="off" value="{{ $to??'' }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Search Invoice ID</label>
                            <input type="text" name="order_id" class="form-control" autocomplete="off" value="{{ $order_id }}">
                        </div>
                        
                        @if (request()->get('statusType') == 'pending')
                            <input type="hidden" name="statusType" value="pending">
                        @endif
                        <!-- <div class="col-md-3 form-group">
                            <label>Customer Name</label>
                            <input type="text" name="name" class="form-control" autocomplete="off" value="{{$name}}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Vendor Name</label>
                            <input type="text" name="vendor_name" class="form-control" autocomplete="off" value="{{$vendor_name}}">
                        </div> -->
                        <div class="col-md-5 form-group mt-4">
                        <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                        <!-- <input type="submit" name="excel" value="Export" class="btn btn-warning mb-4 ml-2 btn-rounded"> -->
                        <a href="{{ url('vendor/table_bookings') . (request()->get('statusType') ? '?statusType='.request()->get('statusType') : '') }}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                    </div>
                    </div>
                </form>

                <div class="filter-buttons">
                    <a href="{{ route('vendor.table_bookings', ['filter' => 'today']) }}" class="btn btn-primary">Today</a>
                    <a href="{{ route('vendor.table_bookings', ['filter' => 'last7days']) }}" class="btn btn-primary">Last 7 Days</a>
                    <a href="{{ route('vendor.table_bookings', ['filter' => 'last30days']) }}" class="btn btn-primary">Last 30 Days</a>
                    <a href="{{ route('vendor.table_bookings', ['filter' => 'last6months']) }}" class="btn btn-primary">Last 6 Months</a>
                    <a href="{{ route('vendor.table_bookings', ['filter' => 'lastyear']) }}" class="btn btn-primary">Last Year</a>
                </div>


                    <div class="row mt-3 d-none">
                        <div class="col-sm-12 col-md-6">
                            <div class="dataTables_length" id="column-filter_length">
                            </div>
                        </div>


                    </div>
                    <div class="table-responsive">
                    <table class="table table-condensed table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Order No</th>
                                <th>Name</th>
                                <th>Mobile Number</th>
                                <th>Email</th>
                                <th>Position</th>
                                <th>Status</th>
                                <th>Slot </th>
                                <th>Booked On</th>
                                {{-- @if(check_permission('orders','Details')) --}}
                                
                                {{-- @endif --}}
                                <th>Actions</th>
                            </tr>
                        </thead>
                         <tbody>
                        @if ($list->total() > 0)


                            <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                            @foreach ($list as $item)
                                <?php   $i++; ?>
                                <tr>
                                    <td>{{ $i }}</td>
                                    <td> {{$item->invoice_id}}</td>
                                    <td>{{ $item->customer_name??'Not Available' }}</td>
                                    <td>{{ $item->customer_phone??'Not Available' }}</td>
                                    <td>{{ $item->customer_email?? 'Not Available' }}</td>
                                    <td>{{$item->table_possition->position_name??''}}</td>

                                    <td>{{ get_table_booking_status_text($item->booking_status) }} </td>
                                    <td>
                                        {{web_date_in_timezone($item->booking_date,'d M Y')}}, {{date('h:i a',strtotime($item->booking_from))}} - {{ date('h:i a',strtotime($item->booking_to))  }}
                                    </td>
                                    <td>
                                        {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                                    </td>
                                    {{-- @if(check_permission('orders','Details')) --}}
                                    
                                    {{-- @endif --}}
                                    <td> <a href="{{ route('download.tablereceipt', $item->invoice_id) }}" class="badge  mb-2"><img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" alt="Print"  style="width: 20px; cursor: pointer;"></a></td>
                                </tr>
                            @endforeach
                             @else
                             <tr><td colspan="12" align="center" class="pt-2 p-0">

                        <div class="alert alert-warning">
                            <p>No Orders found</p>
                        </div>
                    </td>
                </tr>
                    @endif
                        </tbody>

                    </table>
                </div>


                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $list->appends(request()->all())->links('admin.template.pagination') !!}
                    </div>
                </div>


            </div>
        </div>
    </div>
<!-- Modal -->
<div id="completModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <!-- Modal content-->
    <div class="modal-content">
      
      <div class="modal-body">
          <form method="post" action="{{route('vendor.complete_booking')}}" id="v-form2">
              @csrf
              <input type="hidden" id="booking_id" name="booking_id" value="0">
              <div class="form-group">
                  <label>Otp</label>
                  <input type="text" name="otp" class="form-control numberonly" value="">
              </div>
              <div class="from-group">
                <button type="submit" class="btn btn-primary">Submit</button>
              </div>
          </form>
        
      </div>
      
    </div>

  </div>
</div>

@stop

@section('script')
    
    <script>
        jQuery.noConflict();
        (function($) {
            $(".numberonly").keypress(function (e) {
                //if the letter is not digit then display error and don't type anything
                if (e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {

                    return false;
                }
            });
            $('[data-role="complete-order"]').click(function(e){
                e.preventDefault();
                let oid = $(this).attr("data-oid");
                $('#booking_id').val(oid);
                $('#completModal').modal("show");
            })
            $('[data-role="accept-order"]').click(function(e){
                e.preventDefault();
                let oid = $(this).attr("data-oid");
                $.ajax(
                    {
                        type:"POST",
                        url: "{{route('vendor.accept_table_booking')}}",
                        data: {booking_id: oid,'_token':'{{csrf_token()}}'},
                        dataType: "json",
                        success: function (data) {
                            if(data.status == 1){
                                App.alert(data.message);
                                setTimeout(function(){
                                    window.location.reload();
                                },3000);
                            }
                        }

                    }
                );

            })

            $('[data-role="reject-order"]').click(function(e){
                e.preventDefault();
                let oid = $(this).attr("data-oid");
                $.ajax(
                    {
                        type:"POST",
                        url: "{{route('vendor.reject_table_booking')}}",
                        data: {booking_id: oid,'_token':'{{csrf_token()}}'},
                        dataType: "json",
                        success: function (data) {
                            if(data.status == 1){
                                App.alert(data.message);
                                setTimeout(function(){
                                    window.location.reload();
                                },3000);
                            }
                        }

                    }
                );

            })

            App.initFormView();
            $('body').off('submit', '#v-form2');
            $('body').on('submit', '#v-form2', function(e) {
                e.preventDefault();
                var $form = $(this);
                var formData = new FormData(this);
                $(".invalid-feedback").remove();

                App.loading(true);
                $form.find('button[type="submit"]')
                    .text('Saving')
                    .attr('disabled', true);

                $.ajax({
                    type: "POST",
                    enctype: 'multipart/form-data',
                    url: $form.attr('action'),
                    data: formData,
                    processData: false,
                    contentType: false,
                    cache: false,
                    dataType: 'json',
                    timeout: 600000,
                    success: function(res) {
                        App.loading(false);

                        if (res['status'] == 0) {
                            if (typeof res['errors'] !== 'undefined' &&  res['errors'].length) {
                                var error_def = $.Deferred();
                                var error_index = 0;
                                jQuery.each(res['errors'], function(e_field, e_message) {
                                    if (e_message != '') {
                                        $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                        $('<div class="invalid-feedback">' + e_message + '</div>')
                                            .insertAfter($('[name="' + e_field + '"]').eq(0));
                                        if (error_index == 0) {
                                            error_def.resolve();
                                        }
                                        error_index++;
                                    }
                                });
                                error_def.done(function() {
                                    var error = $form.find('.is-invalid').eq(0);
                                    $('html, body').animate({
                                        scrollTop: (error.offset().top - 100),
                                    }, 500);
                                });
                            } else {
                                var m = res['message'];
                                App.alert(m, 'Oops!');
                            }
                        } else {
                            App.alert(res['message']);
                            setTimeout(function(){
                                window.location.reload();
                            },2000);

                        }

                        $form.find('button[type="submit"]')
                            .text('Save')
                            .attr('disabled', false);
                    },
                    error: function(e) {
                        App.loading(false);
                        $form.find('button[type="submit"]')
                            .text('Save')
                            .attr('disabled', false);
                        App.alert(e.responseText, 'Oops!');
                    }
                });
            });

        })(jQuery);
    </script>
@stop
