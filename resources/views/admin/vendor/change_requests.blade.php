@extends("admin.template.layout")

@section("header")
<link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section("content")

<div class="card mb-5">
    <div class="card-body">
        <form action="" method="get">
            <div class="row">
                <div class="col-md-3 form-group">
                     <label>Name</label>
                      <input type="search" name="name" class="form-control form-control-sm"
                                                placeholder="" aria-controls="column-filter" value="{{ request()->get('name') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label>Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="0" {{ request()->get('status') === '0' ? 'selected' : '' }}>Pending</option>
                        <option value="1" {{ request()->get('status') === '1' ? 'selected' : '' }}>Approved</option>
                        <option value="2" {{ request()->get('status') === '2' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3 mt-4">
                    
                    @if(isset($_GET['name']) || isset($_GET['status']) || isset($_GET['verified']))
                    <a type="button" href="{{ url('admin/vendor/change-requests') }}" class="btn btn-primary float-right ml-2">Reset</a>
                    @else
                    <button type="reset" class="btn btn-primary float-right ml-2">Reset</button>
                    @endif
                    <button type="submit" class="btn btn-primary float-right">Filter</button>
                </div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vendor Info</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = $data->perPage() * ($data->currentPage() - 1); ?>
                    @foreach($data as $item)
                    <?php $i++ ?>
                    <tr>
                        <td>{{$i}}</td>
                        <td>
                            <div class="d-flex align-items-center">
{{--                                <span>--}}
{{--                                    <img src="{{asset($item->vendor->user_image)}}"--}}
{{--                                        style="width:60px;height:60px;object-fit:cover;" class="rounded-circle"--}}
{{--                                        alt="User">--}}
{{--                                </span>--}}
                                @if($item->vendor)
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$item->vendor->name}}</a>
                                    <div class="">
                                        {{$item->vendor->email}} <br>
                                        +{{$item->vendor->dial_code}} {{$item->vendor->phone}}
                                    </div>
                                </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            {{ $item->getStatusText() }}
                        </td>
                        <td>{{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}</td>
                        <td class="text-center">
                            <div class="dropdown custom-dropdown">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                    data-toggle="dropdown" aria-haspopup="false" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                    <a class="dropdown-item"
                                        href="{{ url('admin/vendor/change-requests/view') . '?id=' . $item->id }}">
                                        <i class="flaticon-pencil-1"></i> View Changes</a>
                                </div>
                            </div>
                        </td>

                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="col-sm-12 col-md-12 pull-right">
                <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                    {!! $data->appends(request()->all())->links('admin.template.pagination') !!}
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section("script")
<script src="{{asset('')}}admin-assets/plugins/table/datatable/datatables.js"></script>
<script>
    $('#example2').DataTable({
      "paging": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": true,
      "responsive": true,
      "bInfo" : false
    });
</script>
@stop