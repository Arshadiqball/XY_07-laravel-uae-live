@extends('admin.template.layout')
@section('header')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@stop
@section('content')
    <div class="card mb-5">
        <div class="card-body">
            

                <form method="post" id="admin-form" action="{{ url('admin/coupons') }}" enctype="multipart/form-data" data-parsley-validate="true" @if(!empty($datamain->coupon_id)) class="edit-form" @endif>
                    <div class="row">
                    <input type="hidden" name="id" value="{{empty($datamain->coupon_id) ? '': $datamain->coupon_id}}">
                    @csrf()
                    <div class="col-md-6 form-group">
                        <label>Coupon Code<b class="text-danger">*</b></label>
                        <input type="text" name="coupone_code" class="form-control" required
                            data-parsley-required-message="Enter Coupon Code" value="{{empty($datamain->coupon_code) ? '': $datamain->coupon_code}}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Coupon Amount<b class="text-danger">*</b></label>
                        <input type="number" step="0.01" name="coupone_amount" class="form-control" required
                            data-parsley-required-message="Enter Coupon Amount" maxlength="5" value="{{empty($datamain->coupon_amount) ? '': $datamain->coupon_amount}}">
                    </div>
                     <div class="col-md-2 form-group">
                        <label>Type<b class="text-danger">*</b></label>
                        <select name="amount_type" class="form-control" required
                            data-parsley-required-message="Select Coupon Type">
                            @foreach($amounttype as $data)
                            <option value="{{$data->id}}" @if(!empty($datamain->amount_type)) {{$datamain->amount_type==$data->id ? "selected" : null}} @endif>{{$data->name}}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Applied To</label>
                        <select name="applies_to" class="form-control" id="applies_to">
                            <option value="1" selected="" data-show="#browse_category" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==1 ? "selected" : null}} @endif >Category</option>
                            <option value="2" data-show="#browse_product" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==2 ? "selected" : null}} @endif >Product</option>
                            <option value="3" data-show="#browse_food_category" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==3 ? "selected" : null}} @endif >Food Category</option>
                            <option value="4" data-show="#browse_food_product" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==4 ? "selected" : null}} @endif >Food Products</option>
                            <option value="6" data-show="#browse_chalets" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==6 ? "selected" : null}} @endif >Chalets</option>
                            <option value="7" data-show="#browse_hotel" @if(!empty($datamain->applied_to)) {{$datamain->applied_to==7 ? "selected" : null}} @endif >Hotel</option>
                        </select>
                    </div>

                    <div class="col-md-6 form-group applies_to_select" id="browse_food_category">
                        <label for="">Food Category</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="food_category_ids[]" data-role="select2" data-placeholder="Select Food Categories"
                            data-allow-clear="true" multiple="multiple">
                            @foreach($food_categories as $key => $val)
                            @if ($val->sub->count() > 0)
                            <optgroup label="{{  $val->name }}">
                                @foreach($val->sub as $sub)
                                <option data-style="background-color: #ff0000;" value="{{ $sub->id }}"
                                    {{ in_array($sub->id, $selected_food_category_ids) ? 'selected' : '' }}>
                                    {!! str_repeat('&nbsp;', 4) !!} {{ $sub->name }}
                                </option>
                                @endforeach
                            </optgroup>
                            @else
                            <option  value="{{ $val->id }}"
                                {{ in_array($val->id, $selected_food_category_ids) ? 'selected' : '' }}>
                                {{ $val->name }}
                            </option>                          
                            @endif
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6 form-group applies_to_select" id="browse_food_product">
                        <label for="">Food Products</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="food_product_ids[]" data-role="select2" data-placeholder="Select Food Products"
                            data-allow-clear="true" multiple="multiple">
                            @foreach($food_products as $key => $val)
                            <option  value="{{ $val->id }}"
                                {{ in_array($val->id, $selected_food_product_ids) ? 'selected' : '' }}>
                                {{ $val->product_name }}
                            </option>  
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6 form-group applies_to_select" id="browse_product">
                        <label for="">Products</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="product_ids[]" data-role="select2" data-placeholder="Select Products"
                            data-allow-clear="true" multiple="multiple">
                            @foreach($products as $key => $val)
                            <option  value="{{ $val->id }}"
                                {{ in_array($val->id, $selected_product_ids) ? 'selected' : '' }}>
                                {{ $val->product_name }}
                            </option>  
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-6 form-group applies_to_select" id="browse_chalets">
                        <label for="">Chalets</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="chalet_ids[]" data-role="select2" data-placeholder="Select Chalets"
                            data-allow-clear="true" multiple="multiple">
                            @foreach($chalets as $key => $val)
                            <option  value="{{ $val->id }}"
                                {{ in_array($val->id, $selected_chalet_ids) ? 'selected' : '' }}>
                                {{ $val->name }}
                            </option>  
                            @endforeach
                        </select>
                    </div>

                     <div class="col-md-6 form-group applies_to_select" id="browse_category">
                        <label>Category</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="category_ids[]" data-role="select2" data-placeholder="Select Categories"
                            data-allow-clear="true" multiple="multiple">
                            @if(isset($category_list) && count($category_list) > 0)

                            @foreach($category_list as $parent_cat_id => $parent_cat_name)
                            
                            
                            <?php if ( isset($sub_category_list[$parent_cat_id]) && !empty($sub_category_list[$parent_cat_id]) ) { ?>
                            <optgroup label="<?php echo $parent_cat_name; ?>" <?php echo in_array($parent_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                <?php foreach ($sub_category_list[$parent_cat_id] as $sub_cat_id => $sub_cat_name): ?>
                                <?php if ($id > 0 && $id == $sub_cat_id) {
                                    continue;
                                } ?>
                                <?php if ( isset($sub_category_list[$sub_cat_id]) && !empty($sub_category_list[$sub_cat_id]) ){ ?>
                            <optgroup label="<?php echo str_repeat('&nbsp;', 4) . $sub_cat_name; ?>" <?php echo in_array($sub_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                <?php foreach ($sub_category_list[$sub_cat_id] as $sub_cat_id2 => $sub_cat_name2): ?>
                                <?php if ($id > 0 && $id == $sub_cat_id2) {
                                    continue;
                                } ?>
                                <?php if ( isset($sub_category_list[$sub_cat_id2]) && !empty($sub_category_list[$sub_cat_id2]) ){ ?>
                            <optgroup label="<?php echo str_repeat('&nbsp;', 6) . $sub_cat_name2; ?>" <?php echo in_array($sub_cat_id2, $category_ids) ? 'selected' : ''; ?>>
                                <?php foreach ($sub_category_list[$sub_cat_id2] as $sub_cat_id3 => $sub_cat_name3): ?>
                                <?php if ($id > 0 && $id == $sub_cat_id3) {
                                    continue;
                                } ?>
                                <?php if ( isset($sub_category_list[$sub_cat_id3]) && !empty($sub_category_list[$sub_cat_id3]) ){ ?>
                                <?php foreach ($sub_category_list[$sub_cat_id3] as $sub_cat_id4 => $sub_cat_name4): ?>
                                <?php if ($id > 0 && $id == $sub_cat_id4) {
                                    continue;
                                } ?>
                                <option data-style="background-color: #ff0000;" value="<?php echo $sub_cat_id4; ?>"
                                    <?php echo in_array($sub_cat_id4, $category_ids) ? 'selected' : ''; ?>>
                                    <?php echo str_repeat('&nbsp;', 10) . $sub_cat_name4; ?>
                                </option>
                                <?php endforeach; ?>
                                <?php }else{ ?>
                                <option data-style="background-color: #ff0000;" value="<?php echo $sub_cat_id3; ?>"
                                    <?php echo in_array($sub_cat_id3, $category_ids) ? 'selected' : ''; ?>>
                                    <?php echo str_repeat('&nbsp;', 8) . $sub_cat_name3; ?>
                                </option>
                                <?php } ?>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php }else{ ?>
                            <option value="<?php echo $sub_cat_id2; ?>" <?php echo in_array($sub_cat_id2, $category_ids) ? 'selected' : ''; ?>>
                                <?php echo str_repeat('&nbsp;', 6) . $sub_cat_name2; ?>
                            </option>
                            <?php } ?>
                            <?php endforeach; ?>
                            </optgroup>
                            <?php }else{ ?>
                            <option value="<?php echo $sub_cat_id; ?>" <?php echo in_array($sub_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                <?php echo str_repeat('&nbsp;', 4) . $sub_cat_name; ?>
                            </option>
                            <?php } ?>
                            <?php endforeach; ?>
                            </optgroup>
                            <?php }else{ ?>
                            <option value="<?php echo $parent_cat_id; ?>" <?php echo in_array($parent_cat_id, $category_ids) ? 'selected' : ''; ?>>
                                <?php echo $parent_cat_name; ?>
                            </option>
                            <?php } ?>


                            @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-md-6 form-group applies_to_select" id="browse_hotel">
                        <label for="">Hotels</label>
                        <select  class="form-control jqv-input product_catd select2" data-jqv-required="true"
                            name="hotel_ids[]" data-role="select2" data-placeholder="Select Hotels"
                            data-allow-clear="true" multiple="multiple">
                            @foreach($hotels as $key => $val)
                            <option  value="{{ $val->id }}"
                                {{ in_array($val->id, $selected_hotels_ids) ? 'selected' : '' }}>
                                {{ $val->name }}
                            </option>  
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Title<b class="text-danger">*</b></label>
                        <input type="text" name="title" class="form-control" required
                            data-parsley-required-message="Enter Title"
                            value="{{empty($datamain->coupon_title) ? '': $datamain->coupon_title}}">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Description<b class="text-danger">*</b></label>
                        <input type="text" name="description" class="form-control" required
                            data-parsley-required-message="Enter Description"
                            value="{{empty($datamain->coupon_description) ? '': $datamain->coupon_description}}">
                    </div>

                    <div class="col-md-6 form-group">
                                        
                                            <label>Start date <span style="color:red;">*<span></span></span></label>
                                            <input type="text" class="form-control flatpickr-input" data-date-format="yyyy-mm-dd" name="startdate" value="{{empty($datamain->start_date) ? '': date('Y-m-d', strtotime($datamain->start_date))}}" required
                            data-parsley-required-message="Select Start date">
                                       
                                    </div> 


                    <div class="col-md-6 form-group">
                                        
                                            <label>Expiry date <span style="color:red;">*<span></span></span></label>
                                            <input type="text" class="form-control flatpickr-input" data-date-format="yyyy-mm-dd" name="expirydate" value="{{empty($datamain->coupon_end_date) ? '': date('Y-m-d', strtotime($datamain->coupon_end_date))}}" required
                            data-parsley-required-message="Select Expiry date">
                                       
                                    </div> 


                    <div class="col-md-6 form-group">
                        <label>Minimum Amount</label>
                        <input type="number" step="0.01" name="minimum_amount" class="form-control" maxlength="5" value="{{empty($datamain->minimum_amount) ? '': $datamain->minimum_amount}}">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Usage limit per Coupon</label>
                        <input type="number" name="coupon_usage_percoupon" class="form-control" maxlength="5" value="{{empty($datamain->coupon_usage_percoupon) ? '': $datamain->coupon_usage_percoupon}}">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Usage limit per User</label>
                        <input type="number" name="coupon_usage_peruser" class="form-control" maxlength="5" value="{{empty($datamain->coupon_usage_peruser) ? '': $datamain->coupon_usage_peruser}}">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Status</label>
                        <select name="active" class="form-control">
                            <option @if(!empty($datamain->coupon_status)) {{$datamain->coupon_status==1 ? "selected" : null}} @endif value="1">Active</option>
                            <option @if(!empty($datamain->coupon_status)) {{$datamain->coupon_status==0 ? "selected" : null}} @endif value="0">Inactive</option>
                        </select>
                    </div>

                    

                    </div>
                   <div class="row">
                    

                    <div class="col-md-6 form-group">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                    </div>
                </form>
            
            <div class="col-xs-12 col-sm-6">

            </div>
        </div>
    </div>
@stop

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        App.initFormView();
        $(document).ready(function() {
            $('.select2').select2();

        });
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
                            window.location.href = App.siteUrl('/admin/coupons');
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
        $( ".datepicker" ).datepicker({ minDate: 0});
        $(document).delegate("#applies_to", "change", function() {
        $(".applies_to_select").css("display","none");
        var show = $('option:selected', this).attr('data-show');
        $(show).css("display","block");     
        });

        $('#applies_to').trigger('change');
    </script>
@stop
