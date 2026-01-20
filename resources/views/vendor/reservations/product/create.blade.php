@extends($extends ?? "admin.template.layout")

@section('header')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.6/cropper.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.6/cropper.css" />
    <link type="text/css" rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link href="{{ asset('') }}admin-assets/plugins/image-uploader/image-uploader.css" rel="stylesheet" type="text/css" />
@stop


@section('content')

            <style>
            .text-muted {
                color: #181722 !important;
                font-size: 12px;
            }
            .uploaded-prev-imd{
                    display: flex;
                    flex-direction: row-reverse;
                    justify-content: flex-end;
                    align-items: center;
                    margin: 10px 0px;
            }
            .del-product-img{
                margin-left: 5px;
                    color: #007bff;
                    font-size: 14px;
                    font-weight: 600;
            }
            .del-product-img:hover{
                color: #ff3743;
            }
            .select2-container .select2-selection--multiple{
                min-height: 44px;
            }
            #product-single-variant legend{
                font-size: 15px;
                color: #000;
                font-weight: 600;
                margin-bottom: 5px;
            }
            #product-single-variant hr{
                display: none;
            }
            .select-category-form-group .parsley-required{
                position: absolute;
                bottom: -20px
            }

            .default_attribute_id{
                width: auto;
                margin-right: 5px;
            }

        </style>
    <div class="mb-5">
      <meta name="csrf-token" content="{{ csrf_token() }}" />
        <div class="">
            <form method="post" action="{{ reservation_products_store_route() }}" id="admin-form" enctype="multipart/form-data" data-parsley-validate="true">
                @csrf
                <input type="hidden" name="account_type" value="{{$account_id}}">
                <div class="card mb-2">
                    <div class="card-body">
                        <div class="row justify-content-between align-items-center">

                            <div class="col-md-6 form-group {{ ($vendor_permission ?? false) ? 'd-none' : '' }}">
                                <label>Account Type<b class="text-danger">*</b></label>
                                <select class="form-control jqv-input select2" name="account_type"
                                    data-parsley-required-message="Select Account Type" id="account-id" disabled>
                                    <option value="">Select Account Type</option>
                                    @foreach ($account_types as $account)
                                        <option value="{{ $account->id }}" @if ($account->id == $account_id) {{'selected'}} @endif>{{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group {{ ($vendor_permission ?? false) ? 'd-none' : '' }}">
                                <label>Select Vendor<b class="text-danger">*</b></label>
                                <select class="form-control jqv-input select2" name="vendor"
                                    data-parsley-required-message="Select Vendor" id="vendor-id">
                                    <option value="">Select Vendor</option>
                                    @foreach ($vendors as $vendor)
                                        <option activity_type_id="{{$vendor->activity_type_id }}" value="{{$vendor->id }}" @if ($vendor->id == $vendor_id) {{'selected'}} @endif>{{ $vendor->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group {{ ($vendor_permission ?? false) ? 'd-none' : '' }}">
                                <label>Activity Type<b class="text-danger">*</b></label>
                                <select name="activity_type" class="form-control jqv-input select2"
                                data-parsley-required-message="Select Activity Type" id="activity-id"  @if($vendor_activity_type != '') readonly @endif>
                                    <option value="">Select Activity Type</option>
                                    @foreach ($activity_types as $activity_type)
                                        <option
                                        {{ (isset($vendor_activity_type) && $vendor_activity_type == $activity_type->id) ? 'selected' : ''  }}
                                        value="{{ $activity_type->id }}" >{{ $activity_type->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                        </div>

                        <div class="row justify-content-between align-items-center">

                            <div class="col-md-6 form-group">
                                <label>{{get_products_title()}} Name<b class="text-danger">*</b></label>
                                <input type="text" name = "name" class="form-control jqv-input"  required
                                    data-parsley-required-message="Enter {{get_products_title()}} Name">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>Price Type<b class="text-danger">*</b></label>
                                <select class="form-control jqv-input select2" name="price_type" required
                                    data-parsley-required-message="Select Price Type" id="price-type">
                                    <option value="">Select Price Type</option>
                                    @foreach (get_price_type() as $key => $type)
                                        <option value="{{$key }}"  >{{ $type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 " id="activity-fields">

                            </div>



                            <div class="col-md-6 form-group">
                                <label>{{get_products_title()}} Price<b class="text-danger">*</b></label>
                                <input type="text" name = "price" class="form-control jqv-input numberonly" data-jqv-number="true"  required
                                    data-parsley-required-message="Enter Product Price">
                            </div>

                            <div class="col-md-6 form-group" style="display:none;">
                                <label>{{get_products_title()}}  Service Charges<b class="text-danger">*</b></label>
                                <input type="number" name = "service_charges" class="form-control jqv-input"  required
                                    data-parsley-required-message="Enter Product Service Charges" value = "15">
                            </div>

{{--                            <div class="col-md-6 form-group">--}}
{{--                                <label>Product Tax Charges<b class="text-danger">*</b></label>--}}
{{--                                <input type="number" name = "tax_charges" class="form-control jqv-input"  required--}}
{{--                                    data-parsley-required-message="Enter Product Tax Charges" value = "">--}}
{{--                            </div>--}}

                            <div class="col-md-6 form-group">
                                <label>Select Facilities</label>
                                <select class="form-control jqv-input select2" name="facilities[]" data-placeholder = "Select Facilities"
                                    data-parsley-required-message="Select Facilities" id="facilities" multiple>

                                    @foreach ($facilities as $key => $facility)
                                        <option value="{{$facility->id}}"  >{{ $facility->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12 form-group">
                                <label>Description<b class="text-danger">*</b></label>
                                <textarea class="form-control jqv-input"  required
                                    data-parsley-required-message="Enter Description" name = "description"></textarea>
                            </div>

                            <div class="col-sm-6 col-xs-12">
                                <div class="form-group d-flex align-items-center">
                                    <div>
                                        <label>Primary Image <span
                                                style="color:red;">*<span></span></span></label>
                                        <input type="file" class="form-control jqv-input" name="primary_image"
                                            data-role="file-image" data-preview="primary_image-preview" value=""
                                            required data-parsley-required-message="image is required"
                                            data-parsley-trigger="change">
                                    </div>
                                    <img id="primary_image-preview" class="img-thumbnail w-50"
                                        style="margin-left: 5px; height:75px; width:75px !important;"
                                        src="{{ asset('admin-assets/assets/img/placeholder.jpg')}}">
                                </div>
                            </div>

                            <div class="col-sm-6 col-xs-12">
                                <div class="form-group d-flex align-items-center">
                                    <div>
                                        <label>Cover Image <span
                                                style="color:red;">*<span></span></span></label>
                                        <input type="file" class="form-control jqv-input" name="cover_image"
                                            data-role="file-image" data-preview="cover_image-preview" value=""
                                            required data-parsley-required-message="image is required"
                                            data-parsley-trigger="change">
                                    </div>
                                    <img id="cover_image-preview" class="img-thumbnail w-50"
                                        style="margin-left: 5px; height:75px; width:75px !important;"
                                        src="{{ asset('admin-assets/assets/img/placeholder.jpg')}}">
                                </div>
                            </div>


                            <div class="col-md-12 form-group">
                                <label>Upload Other Image or Videos<b class="text-danger">*</b></label>
                                <div class="input-images-1" style="padding-top: .5rem;"></div>
                            </div>

                            <div class="form-group col-md-12 d-none">
                                <label class="control-label">Enter the location or Drag the marker<b
                                        class="text-danger">*</b></label>
                                <input type="text" name="txt_location" id="txt_location" class="form-control autocomplete"
                                    placeholder="Location"  data-parsley-required-message="Enter Location" @if(isset($location->location_name))
                                    value="{{$location->location_name}}" @endif>
                                <input type="hidden" id="location" name="location">
                            </div>
                            <div class="form-group col-md-12 d-none">
                                <div id="map_canvas" style="height: 200px;width:100%;"></div>
                            </div>

                            <div class="col-md-12 text-center mt-3">
                                <button type="submit" class="btn btn-primary">Submit</button>
                            </div>

                        </div>
                    </div>
                </div>


                <div class="card mb-2" style="display:none;">
                    <div class="card-body">
                        <div class="row  d-flex justify-content-between align-items-center">
                            <div class="col-md-6 form-group">
                                <label>Meta Title<b class="text-danger"></b></label>
                                <input type="text" name="meta_title" class="form-control jqv-input" data-jqv-required="true"
                                    value="">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Meta Keyword<b class="text-danger"></b></label>
                                <input type="text" name="meta_keyword" class="form-control jqv-input" data-jqv-required="true"
                                    value="">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Meta Description<b class="text-danger"></b></label>
                                <input type="text" name="meta_description" class="form-control jqv-input" data-jqv-required="true"
                                    value="">
                            </div>
                            <div class="col-md-6 form-group">
                            </div>
                        </div>
                    </div>
                </div>


                <div class="row  d-flex justify-content-between align-items-center d-none">

                </div>
            </form>
        </div>
    </div>
@stop


@section('script')
    <script type="text/javascript"
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB8QkOt74HuPCD8N6m1OfwSzyb0NWnjorg&v=weekly&libraries=places">
</script>
<script>

$('#vendor-id').change(function(){
    var option = $('option:selected', this).attr('activity_type_id');
    $('#activity-id').val(option);
    $('#activity-id').trigger('change');
})
    var currentLat = <?php echo isset($location->lattitude) ? $location->lattitude : 25.204819 ?>;
    var currentLong = <?php echo isset($location->longitude) ? $location->longitude : 55.270931 ?>;
    $("#location").val(currentLat + "," + currentLong);
    currentlocation = {
    "lat": currentLat,
    "lng": currentLong,
};
initMap();
initAutocomplete();

function initMap() {
    map2 = new google.maps.Map(document.getElementById('map_canvas'), {
        center: {
            lat: currentlocation.lat,
            lng: currentlocation.lng
        },
        zoom: 14,
        gestureHandling: 'greedy',
        mapTypeControl: false,
        mapTypeControlOptions: {
            style: google.maps.MapTypeControlStyle.DROPDOWN_MENU
        },
        streetViewControlOptions: {
            position: google.maps.ControlPosition.LEFT_BOTTOM
        },
    });

    geocoder = new google.maps.Geocoder();

    // geocoder2 = new google.maps.Geocoder;
    usermarker = new google.maps.Marker({
        position: {
            lat: currentlocation.lat,
            lng: currentlocation.lng
        },
        map: map2,
        draggable: true,

        animation: google.maps.Animation.BOUNCE
    });


    //map click
    google.maps.event.addListener(map2, 'click', function(event) {
        updatepostition(event.latLng, "movemarker");
        //drag end event
        usermarker.addListener('dragend', function(event) {
            // alert();
            updatepostition(event.latLng, "movemarker");

        });
    });

    //drag end event
    usermarker.addListener('dragend', function(event) {
        // alert();
        updatepostition(event.latLng);

    });
}
updatepostition = function(position, movemarker) {
    geocodePosition(position);
    usermarker.setPosition(position);
    map2.panTo(position);
    map2.setZoom(15);
    let createLatLong = position.lat() + "," + position.lng();
    console.log("Address Lat/long=" + createLatLong);
    $("#location").val(createLatLong);
}

function geocodePosition(pos) {
    geocoder.geocode({
        latLng: pos
    }, function(responses) {
        if (responses && responses.length > 0) {
            usermarker.formatted_address = responses[0].formatted_address;
        } else {
            usermarker.formatted_address = 'Cannot determine address at this location.';
        }
        $('#txt_location').val(usermarker.formatted_address);
    });
}

function initAutocomplete() {
    // Create the search box and link it to the UI element.
    var input2 = document.getElementById('txt_location');
    var searchBox2 = new google.maps.places.SearchBox(input2);

    map2.addListener('bounds_changed', function() {
        searchBox2.setBounds(map2.getBounds());
    });

    searchBox2.addListener('places_changed', function() {
        var places2 = searchBox2.getPlaces();

        if (places2.length == 0) {
            return;
        }
        $('#txt_location').val(input2.value)

        var bounds2 = new google.maps.LatLngBounds();
        places2.forEach(function(place) {
            if (!place.geometry) {
                console.log("Returned place contains no geometry");
                return;
            }

            updatepostition(place.geometry.location);

            if (place.geometry.viewport) {
                // Only geocodes have viewport.
                bounds2.union(place.geometry.viewport);
            } else {
                bounds2.extend(place.geometry.location);
            }
        });
        map2.fitBounds(bounds2);
    });
}
updatepostition = function(position, movemarker) {
    console.log(position);
    geocodePosition(position);
    usermarker.setPosition(position);
    map2.panTo(position);
    map2.setZoom(15);
    let createLatLong = position.lat() + "," + position.lng();
    // console.log("Address Lat/long="+createLatLong);
    $("#location").val(createLatLong);
}
</script>


    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="{{ asset('') }}admin-assets/plugins/image-uploader/image-uploader.js"></script>
    <script>
    $('.form-control').on("click", function (e) {
        $(this).closest('div.form-group').find(".invalid-feedback").html("");
        $(this).closest('div.form-group').find(".invalid-feedback").remove('invalid-feedback');
        $(this).closest('div.form-group').find(".is-invalid").removeClass("is-invalid");

    });
    $('.form-control').on("change", function (e) {
        $(this).closest('div.form-group').find(".invalid-feedback").html("");
        $(this).closest('div.form-group').find(".invalid-feedback").remove('invalid-feedback');
        $(this).closest('div.form-group').find(".is-invalid").removeClass("is-invalid");

    });
var validNumber = new RegExp(/^\d*\.?\d*$/);
var lastValid = 0;
function validateNumber(elem) {
  if (validNumber.test(elem.value)) {
    lastValid = elem.value;
  } else {
    elem.value = lastValid;
  }
}
</script>
    <script>
        App.initFormView();


        $(document).ready(function() {

            $('.input-images-1').imageUploader();

            $(document).on('change','#account-id',function(){
                let account_id = $(this).val();
                $.ajax({
                    url:"{{ reservation_products_get_activities_route() }}",
                    type:'POST',
                    data:{'_token':"{{ csrf_token() }}",account_id:account_id},
                    success:function(res){
                        $('#activity-id').html(res.html)
                    }

                })
            })

            $(document).on('change','#activity-id',function(){
                let activity_id = $(this).val();
                $.ajax({
                    url:"{{ reservation_products_get_activity_fields_route() }}",
                    type:'POST',
                    data:{'_token':"{{ csrf_token() }}",activity_id:activity_id},
                    success:function(res){
                        $('#activity-fields').html(res)
                    }
                })
            })

            $('#activity-id').trigger('change');

            $('.select2').select2();
            $('.ret_applicable').change(function(){
                if($(this).val()==1){
                    $('.ret_within_div').removeClass('d-none');
                    $('.ret_within_inp').attr('required','');
                }else{
                    $('.ret_within_div').addClass('d-none');
                    $('.ret_within_inp').removeAttr('required');
                }
            });

        });
        $('body').on("click", '[data-role="remove-spec"]', function() {
            $(this).parent().parent().remove();
        });
        var form_uploaded_images = {};
        $('[data-role="add-spec"]').click(function() {
            let counter = $("#spec_counter").val();
            counter++;
            var html = '<div class="row">' +
                '<div class="col-md-5 form-group">' +
                '<input type="text" name="spec[' + counter +
                '][title]" placeholder="Title" class="form-control jqv-input" data-jqv-required="true">' +
                '</div>' +
                '<div class="col-md-5 form-group">' +
                '<textarea name="spec[' + counter +
                '][description]" placeholder="Description" class="form-control jqv-input" data-jqv-required="true"></textarea>' +
                '</div>' +
                '<div class="col-md-2">' +
                '<button type="button" class="btn btn-danger" data-role="remove-spec"><i class="flaticon-minus-2"></i></button>' +
                '</div>' +
                '</div>'
            $("#spec_counter").val(counter);
            $('#spec-holder').append(html);
        });
        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            var i = 0;
            $(".invalid-feedback").remove();

            $.each(form_uploaded_images, function (k, v) {
                    if ( k == 'product-simple-image' ) {
                        formData.delete('product_simple_image[]');
                        i = 0;
                        $.each(v, function (k1, v1) {
                            formData.append('product_simple_image_'+i, v1);
                            i++;
                        });
                    } else {
                        var k_idx = k.split(/\s*\-\s*/g);
                        k_idx = k_idx[k_idx.length-1];
                        formData.delete('product_variant_image_'+k_idx+'[]');
                        i = 0;
                        $.each(v, function (k1, v1) {
                            formData.append('product_variant_image_'+k_idx+'_'+i, v1);
                             i++;
                        });
                    }
                });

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
                            window.location.href = res['redirectUrl'];//App.siteUrl('/admin/products');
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
        $(".product_cat").change(function(){
            $(".slrs").attr('disabled','');
            _cat = $(this).val();
            html = '<option value="">Select Seller</option>';
            $(".slrs").html(html);
            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $(this).data('url'),
                data: {
                    "id" :$(this).data('id'),
                    'cat': _cat,
                    "_token": "{{ csrf_token() }}"
                },
                dataType: 'json',
                success: function(res) {
                    for (var i=0; i < res['data'].length; i++) {
                        html += '<option value="'+ res['data'][i]['id'] +'">'+ res['data'][i]['business_name'] +'</option>';
                    }
                    $(".slrs").html(html);
                    $(".slrs").removeAttr('disabled');
                    $(".slrs").change();
                },
                error: function(e) {
                    App.alert(e.responseText, 'Oops!');
                }
            });
        })

        $('[data-role="add_more_button"]').click(function(){
    var html = '';
    let counter = $("#button_counter").val();
    counter++;
    html=html+'<div class="row">'
                +'<div class="col-md-5">'
                    +'<div class="form-group">'
                      +'<input type="text" class="form-control jqv-input" data-jqv-required="true" name="spec_doc_title_'+counter+'" placeholder="Enter title">'
                    +'</div>'
                  +'</div>'
                  +'<div class="col-md-5">'
                    +'<div class="form-group">'
                    +'<div class="custom-file">'
                        +'<input type="file" class="custom-file-input jqv-input" data-jqv-required="true" name="spec_doc_image_'+counter+'" id="trade_licenece">'
                        +'<label class="custom-file-label" for="customFile">Choose file</label>'
                    +'</div>'
                    +'</div>'
                  +'</div>'
                    +'<div class="col-md-2 d-flex justify-content-end align-items-start">'
                      +'<button class="btn btn-danger" type="button" data-role="remover"><i class="flaticon-minus-2"></i></button>'
                    +'</div>'

              +'</div>';
    $('[data-role="doc-holder"]').append(html);
    $("#button_counter").val(counter);
  });
  $("body").on("click",'[data-role="remover"]',function(){
    $(this).parent().parent().remove();
  });

  var $modal = $('#crop_modal');
      var image = document.getElementById('image_crop_section');
      var cropper;
      $("body").on("change", ".crop_image", function (e) {
         var files = e.target.files;

            var  fileType = files[0]['type'];
            var validImageTypes = ['image/gif', 'image/jpeg', 'image/png'];
            if (!validImageTypes.includes(fileType)) {
                return false;
            }

         var done = function (url) {
            image.src = url;
            $modal.modal('show');
         };
         var reader;
         var file;
         var url;
         if (files && files.length > 0) {
            file = files[0];


            if (URL) {
               done(URL.createObjectURL(file));
            } else if (FileReader) {
               reader = new FileReader();
               reader.onload = function (e) {
                  done(reader.result);
               };
               reader.readAsDataURL(file);
            }
         }
      });
      $modal.on('shown.bs.modal', function () {
        // var finalCropWidth = 320;
        // var finalCropHeight = 200;
        // var finalAspectRatio = finalCropWidth / finalCropHeight;
        //  cropper = new Cropper(image, {
        //     // aspectRatio: finalAspectRatio,
        //     aspectRatio: 1,
        //     viewMode: 3,
        //     preview: '.crop_image_preview_section',
        //  });


        // $('#crop_image').cropper('destroy')
  cropper = new Cropper(image, {
    aspectRatio: 1,
    autoCropArea: 0.7,
    viewMode: 1,
    center: true,
    dragMode: 'move',
    movable: true,
    scalable: true,
    guides: true,
    zoomOnWheel: true,
    cropBoxMovable: true,
    wheelZoomRatio: 0.1,
    ready: function () {
      //Should set crop box data first here
      cropper.setCropBoxData(cropBoxData).setCanvasData(canvasData);
    }
  })


      }).on('hidden.bs.modal', function () {
         cropper.destroy();
         cropper = null;
      });
      $("#crop").click(function () {
         canvas = cropper.getCroppedCanvas({
            // width: 900,
            // height: 'auto',
         });
         canvas.toBlob(function (blob) {
            url = URL.createObjectURL(blob);
            var reader = new FileReader();
            reader.readAsDataURL(blob);
            reader.onloadend = function () {
               var base64data = reader.result;
               $("#cropped_upload_image").val(base64data);
               $("#image-preview").attr('src',base64data);
               $modal.modal('hide');
            }
         });
      })
 $('body').off('change', '[name="product_type"]');
        $('body').on('change', '[name="product_type"]', function () {
            var $t = $(this);
            var action = $t.closest('form').data('action');
             $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                enctype: 'multipart/form-data',
                url: '{{ url("admin/products/loadProductAttribute")}}',
                data: {
                    'product_type': $t.val(),
                    'action' : $('#mode').val()
                },
                dataType: 'json',
                success: function(res) {
                    if ( res.html != '' ) {
                    $('#product-attribute-wrapper').show();
                    $('#product-single-variant').hide();
                    $('#product-attribute-box').html(res.html);
                    $('#product-attribute-box').find('select.select2').select2();
                } else {
                    $('#product-attribute-wrapper').hide();
                    $('#product-single-variant').show();
                    $('#product-attribute-box').html('');
                    $('#product-multi-variant')
                        .html('')
                        .hide();
                }
                }
            })

        });

        // Add attribute
        $('body').off('click', '[data-role="add-attribute"]');
        $('body').on('click', '[data-role="add-attribute"]', function(e) {
            e.preventDefault();
            var attr_id = $('[name="select_attribute"]').val();
            if ( attr_id != '' ) {
                $('[data-attribute-id="'+ attr_id +'"]').show();
                $('[data-attribute-id="'+ attr_id +'"]').find('select.select2').select2();
                $('[name="select_attribute"]').val('').trigger('change');
            }
        });

        // Remove attribute
        $('body').off('click', '[data-role="remove-attribute"]');
        $('body').on('click', '[data-role="remove-attribute"]', function(e) {
            e.preventDefault();
            var $box = $(this).closest('.form-group');
            $box.find('.select2').val(null).trigger('change');
            $box.closest('[data-role="attribute-col"]').hide();
        });

         $('body').off('change', '[data-role="attribute-select"]');
        $('body').on('change', '[data-role="attribute-select"]', function (e) {
            var $t = $(this);
            var action = $('#mode').val();

            if ( action == 'Create' ) {
                var formData = $('[name^="product_attribute"]').serializeArray();
                $('#variant-ajax-loading').show();
                $.ajax({
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    enctype: 'multipart/form-data',
                    url: "{{ url('admin/products/loadProductVariations')}}",
                    data: formData,
                    dataType: 'json',
                    success: function(data) {
                        $('#product-multi-variant')
                            .show()
                            .html(data['html']);
                    }
                })
               /* $.post(App.siteUrl('admin/products/loadProductVariantAttributes'), formData, function (data) {
                    $('#variant-ajax-loading').hide();
                    if ( typeof data['html'] !== 'undefined' ) {
                        $('#product-multi-variant')
                            .show()
                            .html(data['html']);
                            $('textarea[data-editor="ck"]').each(function(){  console.log( $(this).attr('id') );
                                CKEDITOR.replace( $(this).attr('id') );

                             });
                    }
                    if ( data['total_variants'] > 0 ) {
                        $('#product-variant-alert')
                            .text('')
                            .hide();
                    } else {
                        $('#product-variant-alert')
                            .text('You must create at least one product variant')
                            .show();
                        setTimeout(function() {
                            $('#product-variant-alert').fadeOut(500);
                        }, 3000);
                    }
                });*/
            }
        });


        // Selecting a new attribute
        $('body').on('select2:select', '[data-role="attribute-select"]', function (e) {
            var $t = $(this);
            var action = $('#mode').val();

            if ( action == 'edit' ) {
                var attr_val_id = e.params.data.id;
                var variant_count = $('#product-multi-variant-accordion').data('variant-count');
                var formData = $t.closest('[data-role="attribute-col"]').siblings().find('[name^="product_attribute"]').serializeArray();
                formData.push({name: 'product_id', 'value': $('[name="id"]').val()});
                formData.push({name: 'attr_val_id', value: attr_val_id});
                formData.push({name: 'start_index', value: variant_count});



                $.ajax({
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    enctype: 'multipart/form-data',
                    url: '{{ url("admin/products/linkNewAttrForProduct")}}',
                    data: formData,
                    dataType: 'json',
                    success: function(data) {
                        if ( data['status'] == 0 ) {
                            var msg = data['message']||'Unable to add new attribute. Please try again later.';
                            App.Growl([msg, 'warning']);
                            $t.find('option[value="'+ attr_val_id +'"]').prop("selected", false);
                            $t.select2('destroy');
                            $t.select2();
                            return false;
                        } else if ( data['status'] == 1 ) {
                            $('#product-multi-variant-accordion').data('variant-count', data['total_variants']);
                           console.log(data['html']);
                            if ( typeof data['html'] !== 'undefined' ) { console.log('fff');
                                $('#product-multi-variant').append(data['html']);
                            }

                        }

                        let total_variants = data['total_variants'];
                        let num = total_variants - 1;

                    }
                })


            }
        });

        // Removing an attribute
        $('body').on('select2:unselect', '[data-role="attribute-select"]', function (e) {
            var $t = $(this);
            var action = $t.closest('form').data('action');

            if ( action == 'edit' ) {
                var attr_val_id = e.params.data.id;
                App.confirm({
                    title: 'Confirm Action',
                    body: 'Are you sure that you want to remove this attribute? This action can\'t be undone.',
                    onConfirm: function() {
                        $.blockUI();
                        var $def = $.Deferred();
                        var product_id = $('[name="id"]').val();
                        $.post(App.siteUrl('admin/products/unlinkAttrFromProduct'), { 'product_id': product_id, 'attr_val_id': attr_val_id }, function (data) {
                            $def.resolve(data);
                        });
                        $def.done(function (data) {
                            $.unblockUI();
                            if ( data['status'] == 0 ) {
                                var msg = data['message']||'Unable to remove attribute. Please try again later.';
                                App.alert([msg, 'warning']);
                            } else {
                                App.alert(['Done! attribute removed successfully.', 'success']);
                                location.reload();
                            }
                        });
                    }
                });

                $t.find('option[value="'+ attr_val_id +'"]').prop("selected", true);
                $t.select2('destroy');
                $t.select2();
                return false;
            }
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

        // Removing an attribute
        $('body').on('select2:unselect', '[data-role="attribute-select"]', function (e) {
            var $t = $(this);
            var action = $('#mode').val();

            if ( action == 'edit' ) {
                var attr_val_id = e.params.data.id;
                App.confirm({
                    title: 'Confirm Action',
                    body: 'Are you sure that you want to remove this attribute? This action can\'t be undone.',
                    onConfirm: function() {

                    var $def = $.Deferred();
                    var product_id = $('[name="id"]').val();
                    $.ajax({
                        type: "POST",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        enctype: 'multipart/form-data',
                        url: '{{ url("admin/products/unlinkAttrFromProduct")}}',
                        data: { 'product_id': product_id, 'attr_val_id': attr_val_id },
                        dataType: 'json',
                        success: function(data) {
                            if ( data['status'] == 0 ) {
                                    var msg = data['message']||'Unable to remove attribute. Please try again later.';
                                    App.alert([msg, 'warning']);
                                } else {
                                    App.alert(['Done! attribute removed successfully.', 'success']);
                                    location.reload();
                                }
                        }
                    })
                       /* $.post(App.siteUrl('/admin/products/unlinkAttrFromProduct'), { 'product_id': product_id, 'attr_val_id': attr_val_id }, function (data) {
                            $def.resolve(data);
                        });
                        $def.done(function (data) {

                            if ( data['status'] == 0 ) {
                                var msg = data['message']||'Unable to remove attribute. Please try again later.';
                                App.alert([msg, 'warning']);
                            } else {
                                App.alert(['Done! attribute removed successfully.', 'success']);
                                location.reload();
                            }
                        });*/
                    }
                });

                $t.find('option[value="'+ attr_val_id +'"]').prop("selected", true);
                $t.select2('destroy');
                $t.select2();
                return false;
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
                url: '{{ url("admin/products/removeProductImage")}}',
                data: { 'image': image, 'product_type': product_type,'product_id':product_id,'variant_id':variant_id },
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
            if(product_type==1){
                location.reload();
            }
            $target.remove();
            $(this).parent().find('.uploaded-prev-imd').remove();
        }
    })
    $(document).on('click','.default_attribute_id',function(){
        var sel = $(this).val();
        $('.default_attribute_id').attr('checked',false);
        $(this).attr('checked',true);

    })

    $('body').off('change', '[data-role="moda-category-change"]');
        $('body').on('change', '[data-role="moda-category-change"]', function() {
            var $t = $(this);
            var id   = $t.val();
            $sub_cat = $("#moda-sub-cat");
            var html = '<option value="">Select</option>';
            $sub_cat.html(html);
            if ( id != '' ) {
                $.ajax({
                    type: "POST",
                    enctype: 'multipart/form-data',
                    url: "{{url('admin/moda_sub_category_by_category')}}",
                    data: {
                        "id": id,
                        "_token": "{{ csrf_token() }}"
                    },
                    timeout: 600000,
                    dataType: 'json',
                    success: function(res) {
                        for (var i=0; i < res['list'].length; i++) {
                            html += '<option value="'+ res['list'][i]['id'] +'">'+ res['list'][i]['name'] +'</option>';
                            if ( i == res['list'].length-1 ) {
                                $sub_cat.html(html);
                            }
                        }
                    }
                });
            }
        });

        $(document).on('click','.add-slot-btn',function(){
            const slot = $('.slot-div').html();
            $('.slot-row').append(slot);
        });

        $(".numberonly").keypress(function (e) {
            //if the letter is not digit then display error and don't type anything
            if (e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {
                
                return false;
            }
        });

    </script>

@stop
