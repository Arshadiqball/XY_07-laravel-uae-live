@extends($extends ?? "admin.template.layout")

@section('header')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.2.2/jquery.form.js"></script>
     <style>
        .progress {
            position: relative;
            width: 100%;
        }

        .bar {
            background-color: #00ff00;
            width: 0%;
            height: 20px;
        }

        .percent {
            position: absolute;
            display: inline-block;
            left: 50%;
            color: #040608;
        }

    </style>
@stop


@section('content')
    <div class="card mb-5">
         @if($message = Session::get('success'))
   <div class="alert alert-success alert-block">
    <button type="button" class="close" data-dismiss="alert">×</button>
           <strong>{{ $message }}</strong>
   </div>
   @endif
   @if($message = Session::get('error'))
   <div class="alert alert-danger alert-block">
    <button type="button" class="close" data-dismiss="alert">×</button>
           <strong>{{ $message }}</strong>
   </div>
   @endif
   @if(get_user_permission('reservation_products','c') || get_user_permission('reservation_product_import_export','r') || ($vendor_permission ?? false))
        <div class="card-header">
                   <form action="{{route('admin.product.export')}}" method="get" class="justify-content-end">
            <div class="status d-flex justify-content-end ">
                @if(get_user_permission('reservation_products','c') || ($vendor_permission ?? false))
                @if($vendor_id != null)
                    <a href="{{ reservation_products_create_route($vendor_id) }}"
                    class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create {{get_products_title()}}</a>
                @else
                    <a href="{{ reservation_products_create_route() }}"
                    class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Create {{get_products_title()}}</a>
                @endif

                @endif
                @if(get_user_permission('reservation_product_import_export','r') || ($vendor_permission ?? false))
                {{--
                <a href="{{ url('admin/import_export') }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-download"></i> Import</a>
                --}}
                @endif
                <!--  <a href="javascript:void(0);" class="btn btn-info mr-2 btn-rounded"  data-toggle="modal" data-target="#exampleModal" > Import</a> -->
                <input type="hidden" name="from" value="{{$from}}"> 
                 <!-- <button type="submit" class="btn btn-danger mr-2 btn-rounded">Export</button>  -->
            </div>
        </form>
                </div>
                
                 <div class="modal" tabindex="-1"  id="exampleModal" role="dialog">
            <div class="modal-dialog" role="document">
               
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Import Products & Upload Images</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                
                <div class="modal-body">
                    <!-- <form id="fileUploadForm1" method="POST" class="form-inline" enctype="multipart/form-data" action="{{ url('admin/product/import') }}">
                        {{ csrf_field() }}
                    <label>Import File (.xls, .xslx) </label>
                    <input type="file" name="select_file" class="form-control" />
                    <button type="submit" class="btn btn-primary">Import</button>
                </form> -->
                <form method="POST" id="fileUploadForm2" class="mt-2 form-inline" enctype="multipart/form-data" action="{{ url('admin/product/image_upload') }}">
                    {{ csrf_field() }}
                <label>Upload Image (.zip) </label>
                <input type="file" name="zip_file" class="form-control" />
                <button type="submit" class="btn btn-primary">Upload</button>
                
            </form><br>
                                <div class="progress">
                                    <div class="bar"></div>
                                    <div class="percent"></div>
                                </div>
                </div>
                <div class="modal-footer">
                    <a href="{{ route('admin.product.download_format')}}"  class="btn btn-success" style="float: left;">Download Format</a>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                  
                </div>
              </div>
           
            </div>
          </div>
          @endif
        <style>
            .form-control {
                height: 38px;
            }
            .btn-secondary:hover, .btn-secondary:focus {
                color: #fff !important;
                background-color: #714cbd;
                box-shadow: none;
                border-color: #714cbd;
            }
        </style>
      
        <div class="card-body">
            <div class="">
                <div class="dataTables_wrapper container-fluid dt-bootstrap4 table-responsive">
                    @include('vendor/reservations/product/search_form')                   

                        <div class="row mt-1">
                            <div class="col-sm-12 col-md-6">
                                <div class="dataTables_length" id="column-filter_length">
                                </div>
                            </div>

                            
                        </div>
                        <table class="table table-condensed table-striped ">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="20%">{{get_products_title()}} Name</th>
                                    <th class="{{ ($vendor_permission ?? false) ? 'd-none' : '' }}" width="15%">Seller</th>
                                    <th width="15%">Type</th>
                                    <th width="15%">Is Active</th>
                                    <th width="15%">Created Date</th>
                                    <th width="15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($products->total() > 0)
                                <?php $i = 0; ?>
                                @foreach ($products as $item)
                                    <?php $i++; ?>
                                    <tr>
                                        <td>{{ $i }}</td>
                                        <td>{{ $item->name }}</td>
                                        <td class="{{ ($vendor_permission ?? false) ? 'd-none' : '' }}">{{ $item->vendor->name }}</td>
                                        <td>{{$item->activity_type->name}}</td> 
                                        <td>
                                            <label class="switch s-icons s-outline  s-outline-warning  mb-2 mt-2 mr-2">
                                                <input type="checkbox" class="change_status" data-id="{{$item->id}}"
                                                    data-url="{{ reservation_products_status_route() }}"
                                                    @if ($item->status) checked @endif>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                        <td>{{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}</td>
                                        <td class="text-center">
                                            <div class="dropdown custom-dropdown">
                                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                                    <i class="flaticon-dot-three"></i>
                                                </a>

                                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">
                                                    @if((get_user_permission('reservation_products','u') || ($vendor_permission ?? false)) && $isPlayground)
                                                    <a class="dropdown-item"
                                                        href="#" data-toggle="modal" data-target="#slotsModal" data-id="{{ $item->id }}">
                                                        <i class="flaticon-pencil-1"></i> Edit Slots
                                                    </a>
                                                    @endif
                                                    @if(get_user_permission('reservation_products','u')  || ($vendor_permission ?? false))
                                                    <a class="dropdown-item"
                                                        href="{{ reservation_products_edit_route($item->id) }}"><i
                                                            class="flaticon-pencil-1"></i> Edit</a>
                                                            @endif
                                                    @if(get_user_permission('reservation_products','d') || ($vendor_permission ?? false))
                                                            <a class="dropdown-item" data-role="unlink"
                                                        data-message="Do you want to remove this product?"
                                                        href="{{ reservation_products_delete_route($item->id)  }}"><i
                                                            class="flaticon-delete-1"></i> Delete</a>
                                                            @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                        
                            @else
                            <tr><td colspan="7" align="center">No products found</td></tr>
                            @endif
                            </tbody>
                        </table>


                        <div class="col-sm-12 col-md-12 pull-right">
                            <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                                {!! $products->links('admin.template.pagination') !!}
                            </div>
                        </div>

                    
                        
                    
                </div>
            </div>
        </div>
    </div>

    @include('admin/reservations/product/slots_modal')
@stop
@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.3.0/jquery.form.min.js"></script>
<script>
    $(document).ready(function() {
        $('#slotsModal').on('shown.bs.modal', function(e) {
            var dataId = $(e.relatedTarget).data('id');
            $('#product_id').val(dataId);
        });

        $('#slotsModal').on('hidden.bs.modal', function() {
            $('#product_id').val('');
        });

        $('#fetchSlots').on('click', function() {
            var date = $('input[name="date"]').val();
            var product_id = $('input[name="product_id"]').val();
            var url = "{{ reservation_products_slots_route() }}";
            const data = {
                date: date,
                product_id: product_id
            };
            $.ajax({
                url: url,
                type: 'GET',
                data: data,
                beforeSend: function() {
                    $('#slotsTable').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x fa-fw"></i></div>');
                },
                success: function(response) {
                    $('#slotsTable').html(response);
                }
            });
        });

        $('#updateSlotsBtn').on('click', function(e){
            e.preventDefault();
            var url = "{{ reservation_products_update_slots_route() }}";
            var data = $('#slotsForm').serialize();
            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                },
                beforeSend: function() {
                    $('#updateSlotsBtn').html('<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i>');
                },
                success: function(response) {
                    $('#updateSlotsBtn').html('Save changes');
                    if (response.status == 0) {
                        App.alert([response.message, ' error']);
                    } else {
                        App.alert([response.message, ' success']);
                        // $('#slotsModal').modal('hide');
                    }

                    $('#fetchSlots').trigger('click');
                }
            });
        });
    });
</script>
    <script>
           var bar = $('.bar');
        var percent = $('.percent');
        $('#fileUploadForm1').ajaxForm({
            beforeSend: function() {
                var percentVal = '0%';
                bar.width(percentVal)
                percent.html(percentVal);
            },
            uploadProgress: function(event, position, total, percentComplete) {
                var percentValue = percentComplete + '%';
                $(".bar").animate({
                        width: '' + percentValue + ''
                    }, {
                        duration: 5000,
                        easing: "linear",
                        step: function (x) {
                        percentText = Math.round(x * 100 / percentComplete);
                            $(".percent").text(percentText + "%");
                        
                        }
                    });
                var percentVal = percentComplete + '%';
                bar.width(percentVal)
                percent.html(percentVal);
            },
            success: function(response) {
                bar.css('background-color','#00ff00');
                if (response.success == 0) {
                     App.alert([response.message, 'error']);
                    bar.css('background-color','red');
                    bar.width('100%');
                    percent.html('');
                  //  window.location.reload();
                } else {
                     App.alert([response.message, 'success']);
                }
                bar.width('0%');
                percent.html('');
            },
            complete: function(xhr) {
                $('#fileUploadForm1').trigger('reset');
                
            },error: function(xhr, status, error) {
                bar.width('0%')
                percent.html('error occured, try again');
}
        });
        $('#fileUploadForm2').ajaxForm({
            beforeSend: function() {
                $('.percent').html('0%');
                var percentVal = '0%';
                bar.width(percentVal)
                percent.html(percentVal);
            },
            uploadProgress: function(event, position, total, percentComplete) {
                var percentValue = percentComplete + '%';
                $(".bar").animate({
                        width: '' + percentValue + ''
                    }, {
                        duration: 5000,
                        easing: "linear",
                        step: function (x) {
                        percentText = Math.round(x * 100 / percentComplete);
                            $(".percent").text(percentText + "%");
                        
                        }
                    });
                var percentVal = percentComplete + '%';
                bar.width(percentVal)
                percent.html(percentVal);
            },
            success: function(response) {
                bar.css('background-color','#00ff00');
                if (response.success == 0) {
                    App.alert([response.message, 'error']);
                    bar.css('background-color','red');
                    bar.width('100%');
                    percent.html('');
                    
                } else {
                     App.alert([response.message, 'success']);
                   
                    
                }
                bar.width('0%');
                percent.html('');
                  $('#fileUploadForm2').trigger('reset');
                  setTimeout("window.location=''",3000);
            },
            error: function(xhr, status, error) {
                bar.width('0%')
                percent.html('error occured, try again');
}
        });
    </script>
@stop