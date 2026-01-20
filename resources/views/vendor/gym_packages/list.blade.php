@extends($extends ?? "admin.template.layout")

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin_assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css"
    href="{{ asset('') }}admin_assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section('content')
<div class="card">
    <div class="card-header">
        <div class="justify-content-end">
            <div class="status d-flex justify-content-end ">
                @if($vendor_id != null && (!$vendor_permission))
                <a href="{{ reservation_gym_packages_create_route($vendor_id) }}" class="btn-custom btn mr-2 mt-2 mb-2"><i
                        class="fa-solid fa-plus"></i> Create Package</a>
                @else
                <a href="{{ reservation_gym_packages_create_route() }}" class="btn-custom btn mr-2 mt-2 mb-2"><i
                        class="fa-solid fa-plus"></i> Create Package</a>
                @endif
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="dataTables_wrapper container-fluid dt-bootstrap4">
            <form action="" method="get">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Date From</label>
                        <input type="text" name="from" class="form-control flatpickr-input" autocomplete="off"
                            value="{{ $from??'' }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Date To</label>
                        <input type="text" name="to" class="form-control flatpickr-input" autocomplete="off"
                            value="{{ $to??'' }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Search</label>
                        <input type="text" name="search_key" class="form-control" autocomplete="off"
                            value="{{ $search_key }}">
                    </div>
                    <div class="col-md-5 form-group mt-4">
                        <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                        <a href="{{ reservation_gym_packages_index_route() }}"
                            class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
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
                            <th>Package Name</th>
                            <th class ="{{ ($vendor_permission ?? false) ? 'd-none' : '' }}">Provider</th>
                            <th>Price</th>
                            <th>No. of days</th>
                            <th>Service charge</th>
                            <th>Created</th>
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
                            <td>{{$item->package_name }}</td>
                            <td class ="{{ ($vendor_permission ?? false) ? 'd-none' : '' }}">{{$item->store->name }}</td>
                            <td>{{ config('global.default_currency_code') . ' ' . $item->price }}</td>
                            <td>{{ $item->no_of_days }}</td>
                            <td>{{ config('global.default_currency_code') . ' ' . $item->service_charge }}</td>

                            <td>
                                {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}
                            </td>

                            <td class="text-center">
                                <div class="dropdown custom-dropdown">
                                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                        <i class="flaticon-dot-three"></i>
                                    </a>

                                    <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                        @if(auth()->user()->role!='1' || get_user_permission('gym_packages', 'u'))
                                        <a class="dropdown-item"
                                            href="{{reservation_gym_packages_create_route($item->id)}}"><i
                                                class="flaticon-pencil-1"></i> Edit</a>
                                        @endif
                                        @if (auth()->user()->role!='1' || get_user_permission('gym_packages', 'd'))
                                        <a class="dropdown-item" data-role="unlink"
                                            data-message="Do you want to remove this Vendor?"
                                            href="{{ reservation_gym_packages_delete_route($item->id)}}"><i
                                                class="flaticon-delete-1"></i> Delete</a>
                                        @endif
                                    </div>
                                </div>
                            </td>

                        </tr>
                        @endforeach
                        @else
                        <tr>
                            <td colspan="12" align="center" class="pt-2 p-0">

                                <div class="alert alert-warning">
                                    <p>No Packages found</p>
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