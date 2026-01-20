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
            <a href="{{url('admin/commercial_centers/create')}}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create Dining type </a>
        @endif
    </div>

    <div class="card-body">
        @include('admin.components.vendor_filters', ['activity_types' => $activity_types, 'url'=>url('admin/commercial_centers')])
        <div class="table-responsive">
        <table class="table table-condensed table-striped" id="example2">
            <thead>
                <tr>
                <th>#</th>
                <th>Dining Type Details</th>
                <th>Activity Type</th>
                <th>Active</th>
                <th>Created</th>
                {{--<th>Is Admin</th>--}}
                <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = $datamain->perPage() * ($datamain->currentPage() - 1); ?>
                @foreach($datamain as $datarow)
                    <?php $i++ ?>
                    <tr>
                        <td>{{$i}}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$datarow->name}}</a>
                                    <div>{{$datarow->email}}</div>
                                    <div>{{'+'.str_replace("+","",$datarow->dial_code.' '.$datarow->phone)}}</div>
                                </span>
                            </div>
                        </td>
                        <td>
                        {{$datarow->activityType->name}}
                        </td>
                        <td>
                            <label class="switch s-icons s-outline  s-outline-warning  mb-4 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $datarow->id }}"
                                       data-url="{{ url('admin/commercial_centers/change_status') }}"
                                       @if ($datarow->active) checked @endif @if($datarow->verified == 0) disabled @endif>
                                <span class="slider round" @if($datarow->verified == 0) data-toggle="modal" data-target="#verify_first" @endif></span>
                            </label>
                        </td>
                        <td>{{web_date_in_timezone($datarow->created_at,'d-M-Y h:i A')}}</td>
                       {{-- <td>
                            <label class="switch s-icons s-outline  s-outline-warning  mb-4 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $datarow->id }}"
                                       data-url="{{ url('admin/users/is_admin') }}"
                                       @if ($datarow->is_admin) checked @endif @if($datarow->verified == 0) disabled @endif>
                                <span class="slider round" @if($datarow->verified == 0) data-toggle="modal" data-target="#verify_first" @endif></span>
                            </label>
                        </td>--}}
                        <td class="text-center">
                            <div class="dropdown custom-dropdown">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                    @if(get_user_permission('commercial_shop_users','u'))
                                    <a class="dropdown-item" href="{{url('admin/commercial_centers/'.$datarow->id.'/edit')}}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    @endif

                                    @if(get_user_permission('commercial_shop_users','u'))
                                    <a class="dropdown-item" userid="{{$datarow->id}}" data-role="change_password" ><i class="flaticon-plus"></i> Change Password</a>
                                    @endif
                                    {{-- @if(check_permission('videos','View'))
                                    <a class="dropdown-item" href="{{url('/admin/videos?vendor='.$datarow->id)}}">
                                        <i class="flaticon-plus"></i> View Videos</a>
                                    @endif

                                     @if(check_permission('pictures','View'))
                                    <a class="dropdown-item" href="{{url('/admin/pictures?vendor='.$datarow->id)}}">
                                        <i class="flaticon-plus"></i> View Pictures</a>
                                    @endif --}}
                                    @if(get_user_permission('commercial_shop_users','d'))
                                    <a class="dropdown-item" data-role="unlink"
                                    data-message="Do you want to remove this Vendor?"
                                    href="{{ url('admin/commercial_centers/' . $datarow->id) }}"><i
                                        class="flaticon-delete-1"></i> Delete</a>
                                    @endif
                                    <a class="dropdown-item" href="{{ route('admin.earnings') . '?store_id=' . $datarow->id }}" ><i class="flaticon-currency"></i> Earnings</a>
                                    @if (get_user_permission('products','r') && !is_food_vendor($datarow->id))
                                        <a class="dropdown-item" href="{{ url('admin/product/create') . '?store_id=' . $datarow->id .'&activity_id=' . $datarow->activityType->id ?? ''}}" ><i class="flaticon-plus"></i> Add Product</a>
                                        <a class="dropdown-item" href="{{ url('admin/products/') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> View Products</a>
                                    @endif
                                    @if (get_user_permission('food_products','r') && is_food_vendor($datarow->id))
                                        <a class="dropdown-item" href="{{ route('admin.food_products.create',['store_id' => $datarow->id]) }}" ><i class="flaticon-plus"></i> Add Food Product</a>
                                        <a class="dropdown-item" href="{{ route('admin.food_products',['store_id' => $datarow->id]) }}" ><i class="flaticon-view"></i> View Food Products</a>
                                    @endif
                                    {{--<a class="dropdown-item" href="{{url('admin/user/wallet_history/'.$datarow->id)}}"><i class="flaticon-credit-card"></i> Wallet History</a>--}}

                                        <a class="dropdown-item" href="{{ route('admin.restaurant.tables.create') . '?store_id=' . $datarow->id }}" ><i class="flaticon-plus"></i> Add a Table</a>
                                        <button class="dropdown-item create-bulk-table" onclick="addBulkTables({{$datarow->id}})"><i class="flaticon-plus"></i> Add Bulk Tables</button>
                                        <a class="dropdown-item" href="{{ route('admin.restaurant.tables') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> View Tables</a>

                                        <a class="dropdown-item" href="{{ url('admin/orders') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> Table Orders</a>
                                        <a class="dropdown-item" href="{{ url('admin/orders/drive-through') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> Drive Through Orders</a>
                                        <a class="dropdown-item" href="{{ url('admin/table_bookings') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> Table Bookings</a>
                                        <a class="dropdown-item" href="{{ url('admin/orders/walk-in') . '?store_id=' . $datarow->id }}" ><i class="flaticon-view"></i> Walk-in Orders</a>

                                        <a class="dropdown-item" href="{{ route('admin.restaurant.tables.download.all.qr.pdf', ['id'=>$datarow->id])  }}" ><i class="flaticon-download"></i> Download All QR Codes</a>

                                        <a class="dropdown-item" href="{{ route("admin.qr.download.booking", ["id"=>$datarow->id]) }}"><i class="flaticon-download"></i> Download Table Booking QR</a>

                                        <a class="dropdown-item" href="{{ route("admin.qr.download.drive.through", ["id"=>$datarow->id])}}"><i class="flaticon-download"></i> Download Drive Through QR</a>

                                        <a class="dropdown-item" href="{{ route("admin.qr.download.walk-in", ["id"=>$datarow->id]) }}"><i class="flaticon-download"></i> Download Walk-in QR</a>
                                        <a class="dropdown-item" href="{{url('admin/commercial_centers/commisssion_list/'.$datarow->id)}}"><i class="flaticon-pencil-1"></i> Commission Master</a>
                                </div>
                            </div>
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="col-sm-12 col-md-12 pull-right">
            <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                {!! $datamain->appends(request()->all())->links('admin.template.pagination') !!}
            </div>
        </div>
        </div>
    </div>
</div>
<div class="modal" tabindex="-1" role="dialog" id="verify_first">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Oops</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Please Verify the account first</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="modal-dismiss" data-dismiss="modal">Close</button>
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
      "ordering": false,
      "info": false,
      "autoWidth": true,
      "responsive": true,
    });
    </script>
    <script>
        App.initFormView();
        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            $(".invalid-feedback").remove();

            App.loading(true);
            $form.find('button[type="submit"]')
                .text('Saving')
                .attr('disabled', true);

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $form.attr('action'),
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                dataType: 'json',
                timeout: 600000,
                success: function(res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        if (typeof res['errors'] !== 'undefined') {
                            var error_def = $.Deferred();
                            var error_index = 0;
                            jQuery.each(res['errors'], function(e_field, e_message) {
                                if (e_message != '') {
                                    $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                    $('<div class="invalid-feedback">' + e_message + '</div>')
                                        .insertAfter($('[name="' + e_field + '"]').eq(0));
                                    if (error_index == 0) {
                                        error_def.resolve();
                                    }
                                    error_index++;
                                }
                            });
                            error_def.done(function() {
                                var error = $form.find('.is-invalid').eq(0);
                                $('html, body').animate({
                                    scrollTop: (error.offset().top - 100),
                                }, 500);
                            });
                        } else {
                            var m = res['message'];
                            App.alert(m, 'Oops!');
                        }
                    } else {
                        App.alert(res['message']);
                        setTimeout(function() {
                            window.location.href = App.siteUrl('/admin/commercial_centers');
                        }, 1500);
                    }

                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                },
                error: function(e) {
                    App.loading(false);
                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });
        function addBulkTables(id){
            var options = {
                title: 'Create Tables',
                body: "Enter the number of tables you want to create",
                buttonText: 'Create',
            };

            var $modal = $(
                '<div class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">' +
                '<div class="modal-dialog" role="document">' +
                '<div class="modal-content">' +
                '<div class="modal-header">' +
                '<h5 class="modal-title">' + options['title'] + '</h5>' +
                '<button type="button" class="close" data-dismiss="modal" aria-label="Close">' +
                '<span aria-hidden="true">&times;</span>' +
                '</button>' +
                '</div>' +
                '<div class="modal-body">' +
                '<p>' + options['body'] + '</p>' +
                '<input type="text" name="table_count" id="table_count" class="form-control number-only" placeholder="Enter Table Count">' +
                '<div id="error-message" class="text-danger mt-2"></div>' +
                '</div>' +
                '<div class="modal-footer">' +
                '<button type="button" class="btn btn-primary">' + options['buttonText'] + '</button>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '</div>'
            );

            $modal.modal('show');

            // Remove any existing event listeners
            $modal.off('click', '.btn-primary');

            // Add a new event listener for the "Ok" button
            $modal.on('click', '.btn-primary', function() {
                var inputValue = $modal.find('#table_count').val();// Get the value of the input box
                $.ajax({
                    url: "{{ route('admin.restaurant.tables.bulk') }}", // The URL where the data should be sent
                    type: 'POST', // HTTP method
                    dataType:"json",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        table_count: inputValue,
                        store_id: id,
                    }, // Data to be sent
                    success: function (response) {
                        if(response.status =="success") {
                            $modal.modal('hide');
                            App.alert(response.message, 'Success!');
                            /*$("body").on("click", ".btn-primary", function () {
                                window.location.reload();
                            });*/
                        } else {
                            App.alert(response.message, 'Error!');
                        }

                    },
                    error: function (xhr) {
                        if (xhr.status === 422) {
                            // Validation error
                            var errors = xhr.responseJSON.errors; // Get validation errors
                            var errorMessage = '';

                            // Iterate through errors and append to the error message
                            $.each(errors, function (key, messages) {
                                errorMessage += messages.join('<br>') + '<br>';
                            });

                            // Display the error messages in the modal
                            $modal.find('#error-message').html(errorMessage);
                        } else {
                            // Other errors
                            App.alert("Something went wrong.", 'Error!');
                        }
                    }
                });

            });
        }

    </script>
@stop
