@extends("admin.template.layout")

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section('content')
    <div class="card mb-5">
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
                            <input type="text" name="invoice_id" class="form-control" autocomplete="off" value="{{ $invoice_id }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Customer Name</label>
                            <input type="text" name="name" class="form-control" autocomplete="off" value="{{$name}}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Vendor Name</label>
                            <input type="text" name="vendor_name" class="form-control" autocomplete="off" value="{{$vendor_name}}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Activity Type<b class="text-danger">*</b></label>
                            <select name="activity_id" class="form-control jqv-input select2"
                                    data-parsley-required-message="Select Activity Type" id="activity-id">
                                <option value="">Select Activity Type</option>
                                @foreach ($activity_types as $activity_type)
                                   
                                        <option <?= $activity_id == $activity_type->id ? 'selected' : '' ?> value="{{ $activity_type->id }}" >{{ $activity_type->activity_name }}
                                        </option>

                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5 form-group mt-4">
                            <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                            <input type="submit" name="excel" value="Export" class="btn btn-warning mb-4 ml-2 btn-rounded">
                            <a href="{{url('admin/report/table-order')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                        </div>
                    </div>
                </form>
                    <div class="row mt-3">
                        <div class="col-sm-12 col-md-6">
                            <div class="dataTables_length" id="column-filter_length">
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                    <table class="table table-condensed table-striped display nowrap">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Order Date</th>
                                <th>Order No</th>
                                <th>Invoice ID</th>
                                <th>Restaurant & Cafe</th>
                                <th>Customer Name</th>
                                <th>Phone Number</th>
                                <th>Vehicle Details</th>
                                <th>Total</th>
                                <th>Payment Mode</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($list->total() > 0)


                                <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                                @foreach ($list as $item)
                                    <?php   $i++; ?>
                                    <tr>
                                        <td>{{ $i }}</td>
                                        <td>
                                            {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                                        </td>
                                        <td> <?php echo config('global.order_prefix').date(date('Ymd', strtotime($item->created_at))).$item->order_id; ?></td>
                                        <td>{{ $item->invoice_id }}</td>
                                        <td>{{ $item->vendor }}</td>
                                        <td>{{ $item->customer_name?? 'Not Available' }}</td>
                                        <td>{{ $item->customer_phone?? 'Not Available' }}</td>
                                        <td>{{ $item->drive?$item->drive->brand->name.", ".$item->drive->category.", ".$item->drive->plate_number:'Not Available' }}</td>
                                        <td>AED {{ number_format($item->total, 2) }}</td>
                                        <td>{{ getPaymentMode($item->payment_mode) }}</td>
                                        <td><a href="{{ route('download.receipt', $item->order_id) }}" class="badge  mb-2"><img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" alt="Print"  style="width: 20px; cursor: pointer;"></a></td>

                                    </tr>
                                @endforeach
                                 @else
                                 <tr><td colspan="12" align="center" class="pt-2 p-0">

                            <div class="alert alert-warning">
                                <p>No Details found</p>
                            </div>
                        </td>
                    </tr>
                        @endif
                            </tbody>

                    </table>
                </div>


                    <div class="col-sm-12 col-md-12 pull-right">
                        <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                            {!! $list->links('admin.template.pagination') !!}
                        </div>
                    </div>


            </div>
        </div>
    </div>
@stop

@section('script')
    <script src="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.js"></script>
     <script>
     $(document).ready(function() { $('#example').DataTable( { dom: 'Bfrtip', buttons: [ 'copy', 'csv', 'excel', 'pdf', 'print' ] } ); } );
 </script>
@stop
