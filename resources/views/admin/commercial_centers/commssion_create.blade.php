@extends('admin.template.layout')
@section('header')
   
@stop
@section('content')
    <div class="card mb-5">
        <div class="card-body">
            <div class="col-xs-12">
                <form method="post" id="admin-form" action="{{ url('admin/commercial_centers/store_commission') }}" enctype="multipart/form-data"
                    data-parsley-validate="true" @if(!empty($id)) class="edit-form" @endif>
                    <input type="hidden" name="id" id="cid" value="{{ $id }}">
                    <input type="hidden" name="vendor_id" id="vendor_id" value="{{ $store_id }}">
                    @csrf()
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Amount From<b class="text-danger">*</b></label>
                                <input type="text" name="amount_from" class="form-control numberonly" required
                                    data-parsley-required-message="Enter Amount From" value="{{ $amount_from }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Amount To<b class="text-danger">*</b></label>
                                <input type="text" name="amount_to" class="form-control numberonly" required
                                    data-parsley-required-message="Enter Amount To" value="{{ $amount_to }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Customer Commission Type<b class="text-danger">*</b></label>
                                <select name="commission_type" class="form-control">
                                    <option @if($commission_type==1) selected @endif value="1">Percentage</option>
                                    <option @if($commission_type==0) selected @endif value="0">Fixed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Customer Commission Value<b class="text-danger">*</b></label>
                                <input type="text" name="commission_value" class="form-control numberonly" required
                                    data-parsley-required-message="Enter value" value="{{ $commission_value }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Admin Commission Type<b class="text-danger">*</b></label>
                                <select name="restorent_commission_type" class="form-control">
                                    <option @if($restorent_commission_type==1) selected @endif value="1">Percentage</option>
                                    <option @if($restorent_commission_type==0) selected @endif value="0">Fixed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Admin Commission Value<b class="text-danger">*</b></label>
                                <input type="text" name="restorent_commission_value" class="form-control numberonly" required
                                    data-parsley-required-message="Enter value" value="{{ $restorent_commission_value }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gateway Commission Type<b class="text-danger">*</b></label>
                                <select name="gateway_commission_type" class="form-control">
                                    <option @if($gateway_commission_type==1) selected @endif value="1">Percentage</option>
                                    <option @if($gateway_commission_type==0) selected @endif value="0">Fixed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gateway Commission Value<b class="text-danger">*</b></label>
                                <input type="text" name="gateway_commission_percentage" class="form-control numberonly" required
                                    data-parsley-required-message="Enter value" value="{{ $gateway_commission_percentage }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gateway Commission Extra Amount<b class="text-danger">*</b></label>
                                <input type="text" name="gateway_extra_amount" class="form-control numberonly" required
                                    data-parsley-required-message="Enter value" value="{{ $gateway_extra_amount }}">
                            </div>
                        </div>
                    
                    
                        <div class="col-md-12 mt-2">
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-xs-12 col-sm-6">
            </div>
        </div>
    </div>
@stop
@section('script')
    <script>
        App.initFormView();

         $('.numberonly').keypress(function(event) {
  
            if ((event.which != 46 || $(this).val().indexOf('.') != -1) && (event.which < 48 || event.which > 57)) {
                //display error message
                    
                event.preventDefault();
            }
            });

        // $(document).ready(function() {
        //     if (!$("#cid").val()) {
        //         $(".b_img_div").removeClass("d-none");
        //     }
        // });
        // $(".parent_cat").change(function() {
        //     if (!$(this).val()) {
        //         $(".b_img_div").removeClass("d-none");
        //     } else {
        //         $(".b_img_div").addClass("d-none");
        //     }
        // });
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

            var parent_tree = $('option:selected', "#parent_id").attr('data-tree');
            formData.append("parent_tree", parent_tree);

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $form.attr('action'),
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                timeout: 600000,
                dataType: 'json',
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
                            var m = res['message'] ||
                            'Unable to save category. Please try again later.';
                            App.alert(m, 'Oops!');
                        }
                    } else if (res['status'] == 3) {
                        App.alert(res['message'], 'Oops!');
                    } else {
                        App.alert(res['message'], 'Success!');
                                setTimeout(function(){
                                    window.location.href = res['redirect'];
                                },1500);
                       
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
    </script>
@stop
