@extends($extends ?? "admin.template.layout")

@section('header')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.6/cropper.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.6/cropper.js"></script>
@stop


@section('content')
<div class="mb-5">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <div class="">
        <form id="admin-form" method="post" action="{{ reservation_gym_packages_store_route() }}"
            enctype="multipart/form-data" data-parsley-validate="true">
            <input type="hidden" name="id" value="{{ $id }}">
            @csrf

            <div class="card mb-2">
                <div class="card-body">

                    <div class="row">

                        <div class="col-lg-4 col-md-6 col-12 {{ ($vendor_permission ?? false) ? 'd-none' : '' }}" id="store-div">
                            <div class="form-group">
                                <label>Stores<b class="text-danger">*</b></label>
                                <select disabled class="form-control jqv-input select2" name="store_id" id="store_id"
                                    data-parsley-required="{{ ($vendor_permission ?? false) ? 'false' : 'true' }}" data-parsley-required-message="Select a Store">
                                    <option value="">Select Stores</option>
                                    @foreach ($stores as $sel)
                                    <option value="{{$sel->id }}" {{ ($sel->id == ($product->store_id)) ? 'selected' : '' }}>
                                        {{ $sel->store_name }}
                                    </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="store_id" value="{{$product->store_id}}">
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="form-group">
                                <label>Package Name<b class="text-danger">*</b></label>
                                <input type="text" name="package_name" class="form-control jqv-input"
                                    data-parsley-required="true" data-parsley-required-message="Enter Product Name"
                                    value="{{ $product->package_name ?? '' }}">
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="form-group">
                                <label>Price<b class="text-danger">*</b></label>
                                <input type="number" step="0.01" name="price"
                                    class="form-control jqv-input select-on-focus" data-parsley-required="true"
                                    data-parsley-required-message="Enter Price" value="{{ $product->price ?? '0.00'}}"
                                    data-parsley-number="true" data-parsley-min="1">
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="form-group">
                                <label>No. of days<b class="text-danger">*</b></label>
                                <input type="number" name="no_of_days" class="form-control jqv-input select-on-focus"
                                    data-parsley-required="true" data-parsley-required-message="Enter Price"
                                    value="{{ $product->no_of_days ?? '0'}}" data-parsley-number="true"
                                    data-parsley-min="1">
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="form-group">
                                <label>Service Charges</label>
                                <input type="number" step="0.01" name="service_charge"
                                    class="form-control jqv-input select-on-focus" data-parsley-required="false"
                                    value="{{ $product->service_charge ?? '0'}}" data-parsley-number="true"
                                    data-parsley-min="0">
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group">
                                <label>Description<b class="text-danger">*</b></label>
                                <textarea name="package_description" class="form-control jqv-input select-on-focus"
                                    data-parsley-required="true" data-parsley-required-message="Product Description"
                                    rows="8">{{ $product->package_description ?? ''}}</textarea>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-12 text-center mt-3">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </div>
        </form>
    </div>
</div>
@stop

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    App.initFormView();
$("body").off("submit", "#admin-form");
$("body").on("submit", "#admin-form", function (e) {
    e.preventDefault();
    var $form = $(this);
    var formData = new FormData(this);
    var i = 0;
    $(".invalid-feedback").remove();

    App.loading(true);
    $form.find('button[type="submit"]').text("Saving").attr("disabled", true);

    $.ajax({
        type: "POST",
        enctype: "multipart/form-data",
        url: $form.attr("action"),
        data: formData,
        processData: false,
        contentType: false,
        cache: false,
        dataType: "json",
        timeout: 600000,
        success: function (res) {
            App.loading(false);

            if (res["status"] == 0) {
                if (typeof res["errors"] !== "undefined") {
                    var error_def = $.Deferred();
                    var error_index = 0;
                    jQuery.each(res["errors"], function (e_field, e_message) {
                        if (e_message != "") {
                            let eq = 0;
                            if (e_field.indexOf(".") !== -1) {
                                var parts = e_field.split(".");
                                eq = parts[1];
                                e_field = parts[0] + "[" + eq + "]";
                            }
                            $('[name="' + e_field + '"]')
                                .eq(0)
                                .addClass("is-invalid");
                            $(
                                '<div class="invalid-feedback">' +
                                    e_message +
                                    "</div>"
                            ).insertAfter($('[name="' + e_field + '"]').eq(0));
                            if (error_index == 0) {
                                error_def.resolve();
                            }
                            error_index++;
                        }
                    });
                    error_def.done(function () {
                        var error = $form.find(".is-invalid").eq(0);
                        if (error.offset()) {
                            $("html, body").animate(
                                {
                                    scrollTop: error.offset().top - 100,
                                },
                                500
                            );
                        }
                    });
                } else {
                    var m = res["message"];
                    App.alert(m, "Oops!");
                }
            } else {
                App.alert(res["message"]);
                setTimeout(function () {
                    window.location.reload();
                    //window.location.href = "{{ reservation_gym_packages_index_route() }}";
                }, 1500);
            }

            $form
                .find('button[type="submit"]')
                .text("Save")
                .attr("disabled", false);
        },
        error: function (e) {
            App.loading(false);
            $form
                .find('button[type="submit"]')
                .text("Save")
                .attr("disabled", false);
            App.alert(e.responseText, "Oops!");
        },
    });
});

</script>
@stop