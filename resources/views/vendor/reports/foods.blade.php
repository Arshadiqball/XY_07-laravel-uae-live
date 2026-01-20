@extends('vendor.template.layout')
@section('header')
@stop
@section('content')
    <div class="card mb-5">
        <div class="card-body">
            <div class="row">
                <form method="get" action='' class="col-sm-12 col-md-12">
                    <div id="column-filter_filter" class="dataTables_filter">
                        <div class="row align-items-end">
                            {{--<div class="col-lg-4">
                                <label>Category</label>
                                <select class="form-control jqv-input product_cat" data-jqv-required="true" name="category"
                                        data-role="select2" data-placeholder="Select Categories" data-allow-clear="true">
                                    <option value="">All</option>
                                    @if(isset($category_list) && count($category_list) > 0)

                                            <?php
                                            $id = ''; ?>
                                        @foreach($category_list as $parent_cat_id => $parent_cat_name)

                                            @if ( isset($sub_category_list[$parent_cat_id]) && !empty($sub_category_list[$parent_cat_id]) )
                                                <optgroup label="<?php echo $parent_cat_name; ?>"
                                                        <?php echo in_array($parent_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                                    @foreach ($sub_category_list[$parent_cat_id] as $sub_cat_id => $sub_cat_name)
                                                        @if ($id > 0 && $id == $sub_cat_id)
                                                            continue;
                                            @endif
                                            @if ( isset($sub_category_list[$sub_cat_id]) && !empty($sub_category_list[$sub_cat_id]) )
                                                <optgroup label="<?php echo str_repeat('&nbsp;', 4) . $sub_cat_name; ?>"
                                                        <?php echo in_array($sub_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                                @foreach ($sub_category_list[$sub_cat_id] as $sub_cat_id2 => $sub_cat_name2)
                                                    @if ($id > 0 && $id == $sub_cat_id2)
                                                            <?php  continue; ?>
                                                    @endif
                                                    @if ( isset($sub_category_list[$sub_cat_id2]) && !empty($sub_category_list[$sub_cat_id2]) )
                                                        <optgroup label="<?php echo str_repeat('&nbsp;', 6) . $sub_cat_name2; ?>"
                                                                <?php echo in_array($sub_cat_id2, $category_ids) ? 'selected' : ''; ?>>
                                                            @foreach ($sub_category_list[$sub_cat_id2] as $sub_cat_id3 => $sub_cat_name3)
                                                                @if ($id > 0 && $id == $sub_cat_id3)
                                                                    continue;
                                                                @endif
                                                                @if ( isset($sub_category_list[$sub_cat_id3]) && !empty($sub_category_list[$sub_cat_id3]) )
                                                                    @foreach ($sub_category_list[$sub_cat_id3] as $sub_cat_id4 => $sub_cat_name4)
                                                                        @if ($id > 0 && $id == $sub_cat_id4) {
                                                                            <?php  continue; ?>
                                                                        @endif
                                                                        <option data-style="background-color: #ff0000;" value="<?php echo $sub_cat_id4; ?>"
                                                                                <?php echo in_array($sub_cat_id4, $category_ids) ? 'selected' : ''; ?>>
                                                                                <?php echo str_repeat('&nbsp;', 10) . $sub_cat_name4; ?>
                                                                        </option>
                                                                    @endforeach
                                                                @else
                                                                    <option data-style="background-color: #ff0000;" value="<?php echo $sub_cat_id3; ?>"
                                                                            <?php echo in_array($sub_cat_id3, $category_ids) ? 'selected' : ''; ?>>
                                                                            <?php echo str_repeat('&nbsp;', 8) . $sub_cat_name3; ?>
                                                                    </option>
                                                                @endif
                                                            @endforeach
                                                        </optgroup>
                                                    @else
                                                        <option value="<?php echo $sub_cat_id2; ?>"
                                                                <?php echo in_array($sub_cat_id2, $category_ids) ? 'selected' : ''; ?>>
                                                                <?php echo str_repeat('&nbsp;', 6) . $sub_cat_name2; ?>
                                                        </option>
                                                        @endif
                                                        @endforeach
                                                        </optgroup>
                                                        @else
                                                            <option value="<?php echo $sub_cat_id; ?>"
                                                                    <?php echo in_array($sub_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                                                    <?php echo str_repeat('&nbsp;', 4) . $sub_cat_name; ?>
                                                            </option>
                                                            @endif
                                                            @endforeach
                                                            </optgroup>
                                                            @else
                                                                <option value="<?php echo $parent_cat_id; ?>"
                                                                        <?php echo in_array($parent_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                                                    {{$parent_cat_name}}
                                                                </option>
                                                            @endif


                                                            @endforeach
                                                        @endif
                                </select>
                            </div>--}}
                            {{--<div class="col-lg-4">
                                    <label>Restaurants & Cafes</label>
                                    <select name="selected_store" class="form-control jqv-input product_cat select2 store_id" data-jqv-required="true"
                                            name="category" data-role="select2" data-placeholder="Select Seller"
                                            data-allow-clear="true">
                                        <option value=""> Select Store </option>
                                        @foreach($stores as $item)
                                            <option {{ Request::get('selected_store') == $item->id ? 'selected' : ''}} value="{{$item->id}}">
                                                {{$item->name ?? $item->store_name}}
                                            </option>
                                        @endforeach
                                    </select>

                            </div>--}}
                            <div class="col-lg-4">
                                <div class=" mb-1">
                                    {{--<button type="submit" class="btn btn-primary">Submit</button>--}}
                                    <input type="submit" name="excel" value="Export" class="btn btn-primary">
                                    {{--<a href="{{ url('admin/report/foods') }}" class="btn btn-primary">Clear</a>--}}
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-condensed table-striped">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Food Name</th>
                        <th>Categories </th>
                        <th>Restaurant Name</th>
                        <th>Created</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                    @foreach ($list as $datarow)
                            <?php $i++;  ?>
                        <tr>
                            <td>{{ $i }}</td>
                            <td>{{ $datarow->product_name }}</td>
                            <td>@foreach($datarow->foodCategories as $cat) <span class="yellow-color">{{ $cat->name }} </span><br>@endforeach</td>
                            <td>{{ $datarow->store->name }}</td>
                            <td>{{web_date_in_timezone($datarow->created_at,'d-M-Y h:i A')}}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <span>Total {{ $list->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $list->appends(request()->input())->links('admin.template.pagination') !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
@section('script')
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: "All",
                allowClear: true
            });
        });
    </script>
@stop
