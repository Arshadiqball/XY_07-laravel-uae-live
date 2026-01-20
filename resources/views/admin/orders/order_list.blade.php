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
                        <div class="col-md-3 form-group d-none">
                            <label>Status</label>
                            <select class="form-control" name="status">
                            <option selected value="">Select Status</option>
                            <option {{ request()->has('status') && (string) request()->get('status') === '2' ? 'selected' : '' }} value="2">Payment Completed</option>
                            <option {{ request()->has('status') && (string) request()->get('status') === '6' ? 'selected' : '' }} value="6">Food Served</option>
                            <option {{ request()->has('status') && (string) request()->get('status') === '0' ? 'selected' : '' }} value="0">Request Sent to Kitchen</option>

                                
                            </select>
                            {{-- <input type="text" name="order_id" class="form-control" autocomplete="off" value="{{ $order_id }}">--}}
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
                        <a href="{{url('admin/orders')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                    </div>
                    </div>
                </form>

                <div class="filter-buttons">
                    <a href="{{ route('admin.orders', ['filter' => 'today', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Today</a>
                    <a href="{{ route('admin.orders', ['filter' => 'last7days', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 7 Days</a>
                    <a href="{{ route('admin.orders', ['filter' => 'last30days', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 30 Days</a>
                    <a href="{{ route('admin.orders', ['filter' => 'last6months', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last 6 Months</a>
                    <a href="{{ route('admin.orders', ['filter' => 'lastyear', 'store_id'=>$vendor_id]) }}" class="btn btn-primary">Last Year</a>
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
                                <th>Invoice ID</th>
                                <th>Restaurant Name</th>
                                <th>Table Name </th>
                                <th>Customer Name </th>
                                <th>Customer Phone </th>
                                <th>Total</th>
                                {{--<th>Tax Charges</th>--}}

                                <!-- <th>Grand Total</th> -->
                                <!-- <th>Status</th> -->
                                <th>Payment Status</th>
                                <th>Order Date</th>
                                @if(get_user_permission('order_details','r') || get_user_permission('food_order_details','r'))
                                <th>Action</th>
                                @endif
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
                                    <td> {{ $item->store->name }}</td>
                                    <td>{{$item->restaurantTable->name }}</td>
                                    <td>{{ $item->customer_name }}</td>
                                    <td>{{ $item->customer_phone }}</td>
                                    <td>{{ $item->total }}</td>
                                    {{--<td>{{ number_format($item->vat,2) }}</td>--}}

                                    <!-- <td>{{ $item->grand_total }}</td> -->
                                    <!-- <td>{{ order_status($item->status) }}</td> -->
                                    <td>{{ $item->transaction_ref?'Paid':'Pending' }}</td>
                                    <td>
                                        {{ web_date_in_timezone($item->created_at,'d-M-Y h:i A') }}
                                    </td>
                                    @if(get_user_permission('order_details','r') || get_user_permission('food_order_details','r'))
                                    <td class="text-center">
                                        @if ($item->type == $type_food)
                                            <a href="{{ url('admin/food/order_details/' . $item->order_id) }}" class="btn btn-info btn-sm"></i> Details</a>
                                            <a href="{{ route('download.receipt', $item->order_id) }}" class="badge  mb-2"><img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" alt="Print"  style="width: 20px; cursor: pointer;"></a>
                                        @else
                                            <a href="{{ url('admin/order_details/' . $item->order_id) }}" class="btn btn-info btn-sm"></i> Details</a>
                                            <a href="{{ route('download.receipt', $item->order_id) }}" class="badge  mb-2"><img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" alt="Print"  style="width: 20px; cursor: pointer;"></a>
                                        @endif
                                    </td>
                                    @endif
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
