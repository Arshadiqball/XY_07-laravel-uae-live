@extends("admin.template.layout")

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('') }}admin_assets/plugins/table/datatable/custom_dt_customer.css">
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
                        <a href="{{url('admin/table_bookings')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                    </div>
                    </div>
                </form>


                <div class="filter-buttons">
                    <a href="{{ route('admin.table_bookings', ['filter' => 'today', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Today</a>
                    <a href="{{ route('admin.table_bookings', ['filter' => 'last7days', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 7 Days</a>
                    <a href="{{ route('admin.table_bookings', ['filter' => 'last30days', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 30 Days</a>
                    <a href="{{ route('admin.table_bookings', ['filter' => 'last6months', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 6 Months</a>
                    <a href="{{ route('admin.table_bookings', ['filter' => 'lastyear', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last Year</a>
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
                                <th>Store</th>
                                <th>Slot</th>
                                <th>Status</th>
                                <th>Order Date</th>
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
                                    <td> {{$item->invoice_id}}</td>
                                    <td>{{ $item->customer_name??'Not Available' }}</td>
                                    <td>{{ $item->customer_phone??'Not Available' }}</td>
                                    <td>{{ $item->customer_email?? 'Not Available' }}</td>
                                    <td>{{$item->table_possition->position_name??'Not Available'}}</td>
                                    <td>{{$item->store->name??'' }}</td>
                                    <td>
                                        {{web_date_in_timezone($item->booking_date,'d M Y')}}, {{date('h:i a',strtotime($item->booking_from))}} - {{date('h:i a',strtotime($item->booking_to))}}
                                    </td>
                                    <td>{{ get_table_booking_status_text($item->booking_status) }}</td>

                                    <td>
                                        {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                                    </td>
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


@stop

@section('script')
    <script src="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.js"></script>
    <script>

    </script>
@stop
