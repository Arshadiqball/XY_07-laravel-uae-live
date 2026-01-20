@extends("vendor.template.layout")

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
                            <input type="text" name="booking_id" class="form-control" autocomplete="off" value="{{ $booking_id }}">
                        </div>
                        @if (request()->get('statusType') == 'pending')
                            <input type="hidden" name="statusType" value="pending">
                        @endif
                        <div class="col-md-5 form-group mt-4">
                        <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                        <!-- <input type="submit" name="excel" value="Export" class="btn btn-warning mb-4 ml-2 btn-rounded"> -->
                        <a href="{{url('vendor/reservation/orders') . (request()->get('statusType') ? '?statusType='.request()->get('statusType') : '') }}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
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
                                <th>{{get_products_title()}}</th>
                                <th>Grand Total</th>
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
                                    <td> {{$item->booking_id}}</td>
                                    <td>{{$item->user->name }}</td>
                                    <td>{{ $item->reservation_products->name ?? '-' }}</td>
                                    <td>{{ $item->total_amount }}</td>
                                    
                                    <td>{{ seller_reservation_status($item->status) }}</td>
                                    <td>
                                        {{ \Carbon\Carbon::parse($item->start_date_time)->format('d-M-Y') }}
                                    </td>
                                    
                                    <td class="text-center">
                                        <a href="{{ url('vendor/reservation/order_details/' . $item->id) }}" class="btn btn-info btn-sm"></i> Details</a>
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