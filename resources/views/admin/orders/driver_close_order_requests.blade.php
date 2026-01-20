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
                        
                        <div class="col-md-5 form-group mt-4">
                        <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                        <a href="{{url('admin/close_requests')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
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
                                <th>Order Type</th>
                                <th>Order ID</th>
                                <th>Status</th>  
                                <th>Request Date</th>
                                <th>Driver</th>
                                <th>Customer</th>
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
                                    @if($item->type==3)
                                    <td>Deligate Service</td>
                                    @endif
                                    @if($item->type==1)
                                    <td>Order</td>
                                    @endif
                                     @if($item->type==2)
                                    <td>Food Order</td>
                                    @endif
                                    @if($item->type==3)
                                    <td>{{ $item->deligate_request->service_invoice_id }}</td>
                                    
                                    @else
                                    <td>{{ $item->order->invoice_id }}</td>
                                    @endif
                                    
                                    <td>@if($item->request_status == 0) Request Placed @else Accepted @endif</td>
                                    <td>
                                        {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                                    </td>
                                    <td>
                                        {{$item->user->name??''}}<br>
                                        +{{$item->user->dial_code??''}}{{$item->user->phone??''}}
                                    </td>
                                    @if($item->type==3)
                                    <td>
                                        {{$item->deligate_request->customer->name??''}}<br>
                                        +{{str_replace("+","",$item->deligate_request->customer->dial_code)}}{{$item->deligate_request->customer->phone??''}}
                                    </td>
                                    @else
                                    <td>
                                        {{$item->order->customer->name??''}}<br>
                                        +{{str_replace("+","",$item->order->customer->dial_code)}}{{$item->order->customer->phone??''}}
                                    </td>
                                    @endif
                                   
                                    <td class="text-center">
                                        @if($item->request_status == 0)
                                        <a href="#" class="btn btn-info btn-sm" data-id="{{$item->id}}" data-role="accept-close-request"></i> Accept</a>
                                        @endif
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
        $('body').off('click','[data-role="accept-close-request"]');
        $('body').on('click','[data-role="accept-close-request"]',function(e){
            e.preventDefault();
            var id = $(this).attr("data-id");
            App.confirm("Accept Request", "are you sure u want to accept this request", function() {
                var ajxReq = $.ajax({
                    url: '{{url("admin/accept_close_request")}}',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "id": id
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Accepted successfully', 'Success!');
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