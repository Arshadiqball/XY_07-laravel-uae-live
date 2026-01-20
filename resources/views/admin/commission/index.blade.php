@extends('admin.template.layout')
@section('content')
    <div class="card mb-5">
        <div class="card-header">
            <div class="status d-flex justify-content-end ">
                <a href="{{ route("admin.commissions.create") }}"
                   class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create New Commission</a>
            </div>
        </div>
        <div class="card-body ">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">

                <div class="table-responsive">
                    <table class="table table-condensed table-striped">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount From</th>
                            <th>Amount To</th>
                            <th>Commission (%)</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @if ($commissions->total() > 0)
                                <?php $i = 0; ?>
                            @foreach ($commissions as $commission)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $commission->amount_from }}</td>
                                    <td>{{ $commission->amount_to ?? 'Unlimited' }}</td>
                                    {{--<td>{{ ucfirst($commission->commission_type_label) }}</td>--}}
                                    <td>{{ $commission->commission_value }}</td>
                                    <td>
                                        <div class="dropdown custom-dropdown">
                                            <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                               data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                                <i class="flaticon-dot-three"></i>
                                            </a>

                                            <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                                <a href="{{ route('admin.commissions.edit', $commission->id) }}" class="dropdown-item"><i
                                                            class="flaticon-pencil-1"></i> Edit</a>

                                                <a class="dropdown-item" data-role="unlink" data-message="Do you want to remove this Commission?" href="{{ route('admin.commissions.destroy',["id"=>$commission->id]) }}"><i class="flaticon-delete-1"></i> Delete</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                            @endforeach

                        @else
                            <tr><td colspan="7" align="center">No Commission found</td></tr>
                        @endif
                        </tbody>
                    </table>
                </div>


                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $commissions->links('vendor.template.pagination') !!}
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection