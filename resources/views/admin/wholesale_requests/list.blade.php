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
						<div class="col-md-3 form-group">
                            <label>Status</label>
                            <select class="form-control" name="status">
                                <option {{request()->get('status') == null ? 'selected' : ''}} value="">Select Status</option>
                                <option value="0">Waiting For Confirmation</option>
                                <option {{request()->get('status') == 1 ? 'selected' : ''}} value="1">Request Confirmed</option>
                                <option {{request()->get('status') == 2 ? 'selected' : ''}} value="2">Offer Accepted</option>
                                <option {{request()->get('status') == 3 ? 'selected' : ''}} value="3">Payment Completed</option>
                                <option {{request()->get('status') == 5 ? 'selected' : ''}} value="4">Ready for delivery</option>
                                <option {{request()->get('status') == 5 ? 'selected' : ''}} value="5">Order Completed</option>
                                <option {{request()->get('status') == 10 ? 'selected' : ''}} value="10">Offer Rejected</option>
                                <option {{request()->get('status') == 12 ? 'selected' : ''}} value="11">Request Rejected</option>
                            </select>
{{--                            <input type="text" name="order_id" class="form-control" autocomplete="off" value="{{ $order_id }}">--}}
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
                        <a href="{{url('admin/service_requests')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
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
                                <th>Provider</th>
                                
                                <th>Grand Total</th>
                                <th>Status</th>  
                                <th>Order Date</th>
                                @if(get_user_permission('wholesale_request_details', 'r'))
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
                                    <td>{{$item->user->name }}</td>
                                    <td>{{$item->store->name }}</td>
                                    <td>{{ $item->total_amount }}</td>
                                    
                                    <td>{{ wholesale_status($item->request_status) }}</td>
                                    <td>
                                        {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                                    </td>
                                    @if(get_user_permission('wholesale_request_details', 'r'))
                                    <td class="text-center">
                                        <a href="{{ url('admin/wholesale_details/' . $item->id) }}" class="btn btn-info btn-sm"></i> Details</a>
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