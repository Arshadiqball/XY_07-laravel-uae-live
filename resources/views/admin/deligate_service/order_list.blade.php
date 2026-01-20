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
                    <div class="row  ">
                        <div class="col-md-4 form-group">
                            <label>Date From</label>
                            <input type="text" name="from" class="form-control flatpickr-input" autocomplete="off" value="{{ $from??'' }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Date To</label>
                            <input type="text" name="to" class="form-control flatpickr-input" autocomplete="off" value="{{ $to??'' }}">
                        </div>
                        <div class="col-md-4 form-group">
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
                            <a href="{{url('admin/deligate-service-orders')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                        </div>
                    </div>
                </form>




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

                            <th>Customer </th>
                            <th>Driver</th>
                            <th>Grand Total</th>
                            <th>From Location</th>
                            <th>TO Location</th>
                            <th>Status</th>
{{--                            <th>Store</th>--}}
{{--                            <th>Store Review</th>--}}
{{--                            <th>Store Rating</th>--}}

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
                                    <td> {{$item->service_invoice_id}}</td>
                                    <td>{{$item->user->name }}</td>
                                    <td>{{$item->driver->name??'NA' }}</td>
                                    <td>{{ $item->grand_total }}</td>
                                    <td>{{ $item->pickup_location }}</td>
                                    <td>{{ $item->dropoff_location }}</td>
                                    <td>{{get_deligate_service_status_text($item->service_status)}}</td>
                                    <td class="text-center">
                                        <a href="{{ url('admin/deligate_service_order/' . $item->id) }}" class="btn btn-info btn-sm"></i> Details</a>
                                    </td>


                                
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
