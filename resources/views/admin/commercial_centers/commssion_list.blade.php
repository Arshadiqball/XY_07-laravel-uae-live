@extends("admin.template.layout")

@section("header")
    <link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section("content")

<style>
    #example2_info{
        display: none
    }
</style>
<div class="card mb-5">

    <div class="card-header">
        @if(get_user_permission('commercial_shop_users','c'))
            <a href="{{url('admin/commercial_centers/'.$id.'/commisssion_create/')}}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create  </a>
        @endif
    </div>

    <div class="card-body">
        
        <div class="table-responsive">
        <table class="table table-condensed table-striped" id="example2">
            <thead>
                <tr>
                <th>#</th>
                <th>Amount From</th>
                <th>Amount To</th>
                <th>Customer Commission Type</th>
                <th>Customer Value</th>
                <th>Admin Commission Type</th>
                <th>Admin Value</th>
                <th>Gateway Commission Percentage</th>
                <th>Created</th>
                <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                @foreach($list as $datarow)
                    <?php $i++ ?>
                    <tr>
                        <td>{{$i}}</td>
                        <td>{{$datarow->amount_from}}</td>
                        <td>{{$datarow->amount_to}}</td>
                        <td>@if($datarow->commission_type==1) Pecercentage @else Fixed @endif</td>
                        <td>{{$datarow->commission_value}}</td>
                        <td>@if($datarow->restorent_commission_type==1) Pecercentage @else Fixed @endif</td>
                        <td>{{$datarow->restorent_commission_value}}</td>
                        <td>{{$datarow->gateway_commission_percentage}}</td>
                        <td>{{web_date_in_timezone($datarow->created_at,'d-M-Y h:i A')}}</td>
                       
                        <td class="text-center">
                            <div class="dropdown custom-dropdown">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                    @if(get_user_permission('commercial_shop_users','u'))
                                    <a class="dropdown-item" href="{{url('admin/commercial_centers/'.$datarow->vendor_id.'/commisssion_create/'.$datarow->id)}}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    @endif

                                    @if(get_user_permission('commercial_shop_users','d'))
                                    <a class="dropdown-item" data-role="unlink"
                                    data-message="Do you want to remove this Item?"
                                    href="{{ url('admin/commercial_centers/delete_commission/' . $datarow->id) }}"><i
                                        class="flaticon-delete-1"></i> Delete</a>
                                    @endif
                                    
                                </div>
                            </div>
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="col-sm-12 col-md-12 pull-right">
            <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                {!! $list->appends(request()->all())->links('admin.template.pagination') !!}
            </div>
        </div>
        </div>
    </div>
</div>

@stop

@section("script")
<script src="{{asset('')}}admin-assets/plugins/table/datatable/datatables.js"></script>
<script>

    </script>
@stop
