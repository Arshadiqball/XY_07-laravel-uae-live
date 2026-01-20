@extends('vendor.template.layout')
@section('content')
    <div class="mb-5">
        <div class="">
            <form id="table-form" method="post" action="{{ restaurant_table_store_route() }}" enctype="multipart/form-data" data-parsley-validate="true"  @if(!empty($id)) class="edit-form" @endif>
                <input type="hidden" name="id" value="{{ $id }}">
                @csrf
                <div class="card mb-2">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-12">
                                <div class="form-group">
                                    <label>Table Name<b class="text-danger">*</b></label>
                                    <input type="text" name="name" required class="form-control jqv-input" data-parsley-required="true" data-parsley-required-message="Enter Name" value="{{ $name }}">
                                </div>
                            </div>
                            {{--<div class="col-lg-6 col-md-6 col-12">
                                <label>Status<b class="text-danger">*</b></label>
                                <select class="form-control jqv-input select2 slrs" required name="status" data-jqv-required="true">
                                    <option value="">Select Status</option>
                                    <option value="1" {{ $status ==1 ? 'selected':'' }}>Active</option>
                                    <option value="0" {{ $status ==0 ? 'selected':'' }}>Inactive</option>
                                </select>
                            </div>--}}
                        </div>
                        <div class="col-md-12 text-center mt-3">
                            <button type="submit" class="btn btn-primary">Create Table</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript" language="JavaScript">
        jQuery.noConflict();
        (function($) {
            $(document).ready(function () {
                $('#table-form').on('submit', function (e) {
                    e.preventDefault(); // Prevent the default form submission
                    var actionUrl = $(this).attr('action');
                    var formData  = $(this).serialize();
                    $.ajax({
                        url: actionUrl, // The URL where the data should be sent
                        type: 'POST', // HTTP method
                        data: formData, // Data to be sent
                        success: function (response) {
                            if(response.status =="success") {
                                App.alert(response.message, 'Success!');
                                $("body").on("click", ".btn-primary", function () {
                                    window.location.href = "{{ route("vendor.restaurant.tables") }}";
                                })
                            } else {
                                App.alert(response.message, 'Error!');
                            }

                        },
                        error: function (xhr) {
                            App.alert("Something went wrong.", 'Error!');
                        }
                    });
                });
            });
        })(jQuery);
    </script>
@endsection