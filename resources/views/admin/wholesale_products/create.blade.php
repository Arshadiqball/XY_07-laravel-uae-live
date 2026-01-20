@extends('admin.template.layout')
@section('header')
   
@stop
@section('content')
    <div class="card mb-5">
        <div class="card-body">
            <div class="col-xs-12">
                <form method="post" id="admin-form" action="{{ url('admin/save_wholesale_products') }}" enctype="multipart/form-data"
                    data-parsley-validate="true">
                    <input type="hidden" name="id" id="cid" value="{{ $id }}">
                    @csrf()
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Store</label>
                                <select name="store_id" class="form-control" required>
                                <option value="">Select</option>
                                    @foreach($store_list as $store)
                                        <option {{($store->id==$store_id)?'selected':''}} value="{{$store->id}}">{{$store->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                        <div class="form-group">
                            <label>Product Name<b class="text-danger">*</b></label>
                            <input type="text" name="name" class="form-control" required
                                data-parsley-required-message="Enter product Name" value="{{ $name }}">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Minimum Quantity</label>
                            <input type="number" name="min_quanitity" value="{{$min_quantity}}" class="form-control" required >
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>WholeSale Price</label>
                            <input type="text" name="price" value="{{$price}}" class="form-control" required >
                        </div>
                    </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="active" class="form-control">
                                    <option <?= $active == 1 ? 'selected' : '' ?> value="1">Active</option>
                                    <option <?= $active == 0 ? 'selected' : '' ?> value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control">{{$description}}</textarea>
                            </div>
                        </div>
                        
                        <div class="col-lg-12">
                            <div class="upload-product-img">
                                <label for="" class="">Upload Images (Maximum 5 images)</label>
                                <div class="upload-img-product-items" >
                                    
                                    @if($mode == 'edit')
                                        @foreach($product_images as $images)
                                            <div class="uploaded-prev-imd">
                                                <img src="{{$images->image}}" alt="" width="100" height="100" />
                                                <div class="del-product-img" data-role="product-img-trash"  data-image-file="{{$images->id}}" ><i class="far fa-trash-alt"></i> Delete</div>
                                            </div>
                                        @endforeach
                                    @endif
                                        
                                    <input type="hidden" name="image_counter" id="image_counter" value="0">
                                    <div class="uploaded-prev-imd">
                                        <div class="image_wrap">
                                            <label class="Pic_upload">
                                                <input type="file" counter="" name="product_var_temp_image[]" class="upload_pro" data-role="product-img-upload" multiple />
                                                <i class="ti-plus"></i>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <small class="text-info">
                                Maximum size should be 2MB. Maximum dimension allowed is 2000 x 2000. <br>Allowed types are image/jpg, image/jpeg, image/png and image/gif.
                            </small>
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
        let form_uploaded_images = {};
        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            $(".invalid-feedback").remove();

            $.each(form_uploaded_images, function (k, v) { 
                    
                        formData.delete('product_simple_image[]');
                        i = 0;
                        $.each(v, function (k1, v1) {
                            formData.append('product_simple_image_'+i, v1);
                            i++;
                        });
                    
                });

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
                    } else {
                        App.alert(res['message'], 'Success!');
                                setTimeout(function(){
                                    window.location.href = App.siteUrl('/admin/wholesale_products');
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

        var config = {
        'list_page_url': 'vendor_products',
        'rateYo': {
            // rating: 4.5,
            readOnly: true,
            starWidth: "20px",
            normalFill: "#e0e0e0",
            ratedFill: "#d2a07a"
        },
        'max_image_uploads': 5,
        'image_allowed_types': [
            'image/gif',
            'image/png',
            'image/jpg',
            'image/jpeg',
            'image/svg+xml'
        ],
    }
    var file_upload_index = 1;
         // Preview of uploaded image
        $('body').off('change', '[data-role="product-img-upload"]');
        $('body').on('change', '[data-role="product-img-upload"]', function (e) {
            e.preventDefault();            
            var _URL = window.URL || window.webkitURL;
            
            var $parent = $(this).closest('div.uploaded-prev-imd');            
            var $imgBox = $('<div class="uploaded-prev-imd"><img /><a href="javascript:void(0)" class="del-product-img" data-role="product-img-trash" data-image-file=""><i class="flaticon-delete"></i> Delete</a></div>');
            var image_key = App.makeSafeName($(this).attr('name'), '-');
            var countval = $(this).attr('counter');
            var counter = $parent.siblings('div.uploaded-prev-imd').length;
            var vval = 0;
            for (var i = 0; i < (this.files).length; i++) {
                if ( counter >= config.max_image_uploads ) {
                    return false;
                }
                counter++;
                (function(file) { 
                    var img = new Image();
                    img.src = _URL.createObjectURL(file);
                    img.onload = function() { 
                    var maxwidth = '<?php echo  config('global.product_image_width')?>';
                    var maxheight = '<?php echo config('global.product_image_height')?>';  
                       
                        if(this.width > maxwidth || this.height > maxheight){
                            App.alert("Maximum Image upload size issue","Opss");

                            return;
                        }else{
                            if( $.inArray(file['type'], config.image_allowed_types) == -1 ) {
                                swal('Oops!', 'Please upload image files (gif, png or jpg)', 'warning');
                                return false;
                            }
                            var reader  = new FileReader();
                            reader.onloadend = function () { 
                                var $clone = $imgBox.clone();
                                $clone.append('<img src="'+reader.result+'" width="100" height="100">');
                                $clone.data('file-uid', file_upload_index);
                                //$clone.find('img').attr('src', reader.result);
                                $clone.insertBefore($parent);
                                if ( $parent.siblings('div.uploaded-prev-imd').length == config.max_image_uploads ) {
                                    $parent.hide();
                                }
                                if ( typeof(form_uploaded_images[image_key]) === 'undefined' ) {
                                    form_uploaded_images[image_key] = {};
                                }
                                vval = $('#image_counter_'+countval).val();
                                vval++;
                                $('#image_counter_'+countval).val(vval);
                                form_uploaded_images[image_key][file_upload_index] = file;
                                $('#image_counter').val(file_upload_index);
                                file_upload_index++;

                            };
                            reader.readAsDataURL(file);
                        }
                    };
                            
                })(this.files[i]);
            }
        });

        
    
    $(document).on('click','.del-product-img',function(){ 
        var image = $(this).attr('data-image-file');
        var $imgList = $(this).closest('div.upload-img-product-items');
        var $target = $(this).closest('div.uploaded-prev-imd');
        var product_id = $('[name="id"]').val();
        var product_type = $('[name="product_type"]').val();
        var variant_id = $imgList.data('variant-id');  
        if(image!="") { 
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                enctype: 'multipart/form-data',
                url: '{{ url("admin/wholesale_products/removeProductImage")}}',
                data: { 'image': image, 'product_type': product_type,'product_id':product_id,'variant_id':variant_id,'_token':'{{csrf_token()}}' },
                dataType: 'json',
                success: function(data) {
                    if ( data['status'] == 0 ) {
                            var msg = data['message']||'Unable to remove attribute. Please try again later.';
                            App.alert([msg, 'warning']);
                        } else {
                            App.alert(['Done! Image removed successfully.']);
                            if(product_type==1){
                                location.reload();
                            }
                            $(this).parent().find('.uploaded-prev-imd').remove();
                            $target.remove();
                            
                        }
                }
            }) 
        }else { 
           
            $target.remove();
            $(this).parent().find('.uploaded-prev-imd').remove();
        }  
    })
   
    </script>
@stop
