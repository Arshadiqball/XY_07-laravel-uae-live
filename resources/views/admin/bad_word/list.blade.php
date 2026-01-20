@extends('admin.template.layout')

@section('header')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.2.2/jquery.form.js"></script>
    <style>
        .progress {
            position: relative;
            width: 100%;
        }

        .bar {
            background-color: #00ff00;
            width: 0%;
            height: 20px;
        }

        .percent {
            position: absolute;
            display: inline-block;
            left: 50%;
            color: #040608;
        }
    </style>
@stop


@section('content')
    <div class="card mb-5">


        <style>
            .form-control {
                height: 38px;
            }

            .btn-secondary:hover,
            .btn-secondary:focus {
                color: #fff !important;
                background-color: #714cbd;
                box-shadow: none;
                border-color: #714cbd;
            }
        </style>

        <div class="card-body">
            <div class="">
                <div class="dataTables_wrapper container-fluid dt-bootstrap4 table-responsive">

                    <div class="card-header">

                        <div class="status d-flex justify-content-end ">

                            <a href="{{ url('admin/bad_words/import') }}" class="btn-custom btn mr-2 mt-2 mb-2"><i
                                    class="fa-solid fa-file"></i> Import </a>

                            <a href="{{ url('admin/bad_words/create') }}" class="btn-custom btn mr-2 mt-2 mb-2"><i
                                    class="fa-solid fa-plus"></i> Create </a>


                        </div>
                    </div>



                    <div class="row mt-1">
                        <div class="col-sm-12 col-md-6">
                            <div class="dataTables_length" id="column-filter_length">
                            </div>
                        </div>


                    </div>
                    <form action="" method="get">
                        <div class="row">




                            <div class="col-md-3 form-group">
                                <label>Name</label>
                                <input type="search" name="search_key" class="form-control form-control-sm" placeholder=""
                                    aria-controls="column-filter" value="{{ $search_key }}">
                            </div>
                            <div class="col-md-3 mt-4">

                                @if (isset($_GET['search_key']))
                                    <a type="button" href="{{ url('admin/bad_words/list') }}"
                                        class="btn btn-primary float-right ml-2">Reset</a>
                                @else
                                    <button type="reset" class="btn btn-primary float-right ml-2">Reset</button>
                                @endif
                                <button type="submit" class="btn btn-primary float-right">Filter</button>
                            </div>
                        </div>
                    </form>
                    <table class="table table-condensed table-striped ">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="20%">Word</th>
                                <th width="15%">Created Date</th>
                                <th width="15%">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($list->total() > 0)
                                <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                                @foreach ($list as $item)
                                    <?php $i++; ?>
                                    <tr>
                                        <td>{{ $i }}</td>
                                        <td>{{ $item->word }}</td>
                                        <td>{{ web_date_in_timezone($item->created_at, 'd-M-Y h:i A') }}</td>
                                        <td class="text-center">
                                            <div class="dropdown custom-dropdown">
                                                <a class="dropdown-toggle" href="#" role="button"
                                                    id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true"
                                                    aria-expanded="true">
                                                    <i class="flaticon-dot-three"></i>
                                                </a>

                                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                                    <a class="dropdown-item"
                                                        href="{{ url('admin/bad_words/create/' . $item->id) }}"><i
                                                            class="flaticon-edit"></i> Edit</a>
                                                    <a class="dropdown-item" data-role="unlink"
                                                        data-message="Do you want to remove this word?"
                                                        href="{{ url('admin/bad_words/delete/' . $item->id) }}"><i
                                                            class="flaticon-delete-1"></i> Delete</a>

                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="7" align="center">No words found</td>
                                </tr>
                            @endif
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
    </div>
@stop
@section('script')

@stop
