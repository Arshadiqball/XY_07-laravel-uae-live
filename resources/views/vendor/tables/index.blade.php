@extends('vendor.template.layout')
@section('content')
    <div class="card mb-5">
        <div class="card-header">

            <div class="status d-flex justify-content-end">
                @if ($tables->total() > 0)
                 <a href="{{ route("vendor.restaurant.tables.download.all.qr.pdf") }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-download"></i> Download All QR Codes</a>
                @endif
                
                <button class="btn-custom btn mr-2 mt-2 mb-2" id="createBulkTable"><i class="fa-solid fa-plus"></i> Create bulk Tables</button>

                <a href="{{ route("vendor.restaurant.tables.create") }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create a new Table</a>
            </div>

        </div>

        <div class="card-body ">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">


                <div class="row mt-3">
                    <div class="col-sm-12 col-md-6">
                        <div class="dataTables_length" id="column-filter_length">
                        </div>
                    </div>
                </div>
                <table class="table table-condensed table-striped">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Table Name</th>
                        <th>QR Code </th>
                        <th>Created On</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if ($tables->total() > 0)
                            <?php $i = 0; ?>
                        @foreach ($tables as $item)
                                <?php $i++; ?>
                            <tr>
                                <td>{{ $i }}</td>
                                <td>{{ $item->name }}</td>
                                <td><img src="{{ !empty($item->qr_code)?getQRCodeForTable($item->qr_code, config('global.upload_bucket')):'' }}" alt="QR Code" width="50"></td>
                                <td> {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}</td>
                                <td class="text-center">
                                    <div class="dropdown custom-dropdown">
                                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                           data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                            <i class="flaticon-dot-three"></i>
                                        </a>

                                        <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                            <a class="dropdown-item"
                                               href="{{ route('vendor.restaurant.tables.edit', ['id'=>$item->id]) }}"><i
                                                        class="flaticon-pencil-1"></i> Edit</a>
                                            <a class="dropdown-item" data-role="unlink" data-message="Do you want to remove this Restaurant Table?" href="{{ route('vendor.restaurant.tables.destroy',["id"=>$item->id]) }}"><i class="flaticon-delete-1"></i> Delete</a>

                                            <a href="{{ route('vendor.restaurant.tables.download.qr.pdf', $item->id) }}" class="dropdown-item"><i
                                                        class="flaticon-download-1"></i> Download QR Code</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                    @else
                        <tr><td colspan="7" align="center">No Tables found</td></tr>
                    @endif
                    </tbody>
                </table>


                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $tables->links('vendor.template.pagination') !!}
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        jQuery.noConflict();
        (function($) {
            $(document).ready(function () {

                $("body").on("click", "#createBulkTable", function () {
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
                            url: "{{ route('vendor.restaurant.tables.bulk') }}", // The URL where the data should be sent
                            type: 'POST', // HTTP method
                            dataType:"json",
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            data: {
                                table_count: inputValue,
                            }, // Data to be sent
                            success: function (response) {
                                if(response.status =="success") {
                                    $modal.modal('hide');
                                    App.alert(response.message, 'Success!');
                                    $("body").on("click", ".btn-primary", function () {
                                        window.location.reload();
                                    });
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

                });
            });
        })(jQuery);

    </script>
@endsection