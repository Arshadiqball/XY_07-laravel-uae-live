@extends('admin.template.layout')
@section('content')
    <div class="mb-5">
        <form method="post" id="commissionForm" action="{{ route('admin.commissions.store') }}" enctype="multipart/form-data"  data-parsley-validate="true">
            <input type="hidden" name="id" value="{{ $id }}">
            @csrf()
            <div class="">
                <div class="card mb-2">
                    <h5 class="card-body card-title">Commission Details</h5>
                    <div class="row card-body">

                        <div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                                <label>Amount From <span style="color:red;">*<span></span></span></label>
                                <input type="number" step="0.01" class="form-control decimal-only" id="amount_from" name="amount_from" required data-parsley-type="number" data-parsley-min="0" data-parsley-errors-container="#amount_from_error" data-parsley-required-message="The amount from field is required." value="{{ $amount_from }}">
                                <div id="amount_from_error"></div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                                <label for="amount_to" class="form-label">Amount To (optional)</label>
                                <input type="number" step="0.01" class="form-control decimal-only" id="amount_to" name="amount_to" value="{{ $amount_to }}">
                            </div>
                        </div>

                        {{--<div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                                <label for="commission_type" class="form-label">Commission Type <span style="color:red;">*<span></span></span></label>
                                <select class="form-control" id="commission_type" name="commission_type" required data-parsley-errors-container="#commission_type_error" data-parsley-required-message="The commission type field is required.">
                                    <option value="" disabled>Select Commission Type</option>
                                    <option value="2" {{ $commission_type==2?'selected':'' }}>Amount</option>
                                    <option value="1" {{ $commission_type==1?'selected':'' }}>Percentage</option>
                                </select>
                                <div id="commission_type_error"></div>
                            </div>
                        </div>
--}}
                        <div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                                <label for="commission_value" class="form-label">Commission (%) <span style="color:red;">*<span></span></span></label>
                                <input type="number" step="0.01" class="form-control" id="commission_value" name="commission_value" required data-parsley-errors-container="#commission_value_error" data-parsley-required-message="The commission value field is required." value="{{ $commission_value }}">
                                <div id="commission_value_error"></div>
                            </div>
                        </div>
                        <div class="row card-body">
                            <button type="submit" class="btn btn-primary"> {{ $id?'Update Commission':'Create Commission' }}</button>
                        </div>



                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
@section('script')
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <script language="javascript" type="text/javascript">
        $(document).ready(function() {
            // Initialize Parsley validation
            /*$('#discountForm').parsley();*/

            // Handle form submission
            $("#commissionForm").on("input change", ".is-invalid", function () {
                // Remove the error class and error message
                $(this).removeClass("is-invalid");
                $(this).next(".invalid-feedback").remove();
            });
            $("#commissionForm").validate({
                rules: {
                    amount_from: {
                        required: true,
                        number: true,
                        min: 0
                    },
                    amount_to: {
                        number: true,
                        greaterThan: "#amount_from"
                    },
                    commission_value: {
                        required: true,
                        number: true,
                        min: 0
                    }
                },
                messages: {
                    amount_from: {
                        required: "Amount From is required.",
                        number: "Please enter a valid number.",
                        min: "Amount must be at least 0."
                    },
                    amount_to: {
                        number: "Please enter a valid number.",
                        greaterThan: "Amount To must be greater than Amount From."
                    },
                    commission_value: {
                        required: "Commission Value is required.",
                        number: "Please enter a valid number.",
                        min: "Value must be at least 0."
                    }
                },
                submitHandler: function (form) {
                    // AJAX Submission
                    $.ajax({
                        url: "{{ route('admin.commissions.store') }}",
                        method: "POST",
                        data: $(form).serialize(),
                        success: function (response) {
                            if(response.status == 'success'){
                                App.alert(response.message, 'Success');
                                $("body").on("click", ".btn-primary", function () {
                                    window.location.href = "{{ route('admin.commissions.index') }}";
                                });

                            } else {
                                App.alert(response.message, 'Error!');
                            }
                        },
                        error: function (xhr) {
                            // Handle server errors
                            if (xhr.status === 422) {
                                // Clear previous errors
                                $("#commissionForm").find(".is-invalid").removeClass("is-invalid");
                                $("#commissionForm").find(".invalid-feedback").remove();

                                // Loop through server-side errors
                                const errors = xhr.responseJSON.errors;
                                for (const field in errors) {
                                    const input = $(`[name="${field}"]`); // Find the input by name
                                    input.addClass("is-invalid"); // Add Bootstrap error class
                                    input.after(`<div class="invalid-feedback">${errors[field][0]}</div>`); // Add error message
                                }
                            } else {
                                // Handle other errors
                                $("#error-message").text("An unexpected error occurred.");
                            }
                        }
                    });
                }
            });

            // Custom validation method for "greater than"
            $.validator.addMethod("greaterThan", function (value, element, param) {
                const fromValue = $(param).val();
                return this.optional(element) || parseFloat(value) > parseFloat(fromValue);
            }, "Amount To must be greater than Amount From.");
        });

    </script>
@endsection