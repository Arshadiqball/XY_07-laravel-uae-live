@extends("admin.template.layout")

@section("header")
    <link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
          href="{{asset('')}}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section("content")

    <style>
        #example2_info {
            display: none
        }
    </style>
    <div class="card mb-5">

        <div class="card-body">
        @include('admin.components.vendor_filters', ['activity_types' => $activity_types, 'url'=>url('admin/all'), 'account_types'=>$account_types,'col'=>'col-md-12'])
            <div class="table-responsive">
                <table class="table table-condensed table-striped" id="example2">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th>Cover Image</th>
                        <th>User Details</th>
                        <th>Account Type</th>
                        <th>Activity Type</th>
                        <th>Business Type</th>
                        <th>Active</th>
                        <th>Created</th>
                        <th class="d-none">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $i = $datamain->perPage() * ($datamain->currentPage() - 1); ?>
                    @foreach($datamain as $datarow)

                        <?php $i++ ?>
                        <tr>
                            <td>{{$i}}</td>
                            <td>
                                <img src="{{$datarow->user_image}}" width="50" height="50"  onerror="this.onerror=null;this.src='https://soouqlive.com/paqwepoty/public/admin-assets/assets/img/logo.svg';">
                            </td>
                            <td>
                                <img src="{{$datarow->banner_image}}" width="50" height="50"  onerror="this.onerror=null;this.src='https://soouqlive.com/paqwepoty/public/admin-assets/assets/img/logo.svg';">
                            </td>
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
                                {{$datarow->account_name ?? '-'}}
                            </td>
                            <td>
                                {{$datarow->activityType->name ?? '-'}}
                            </td>
                            <td>
                                @if(isset($datarow->business_type_id))
                                    @if($datarow->business_type_id == 1)
                                        Company
                                    @else
                                        Individual
                                    @endif
                                @else
                                    
                                @endif
                            </td>
                            <td>
                                <label class="switch s-icons s-outline  s-outline-warning  mb-4 mr-2">
                                    <input type="checkbox" class="change_status" data-id="{{ $datarow->id }}"
                                           data-url="{{ url('admin/vendors/change_status') }}"
                                           @if ($datarow->active) checked @endif @if($datarow->verified == 0) disabled @endif>
                                    <span class="slider round" @if($datarow->verified == 0) data-toggle="modal" data-target="#verify_first" @endif></span>
                                </label>
                            </td>
                            <td> {{web_date_in_timezone($datarow->user_created_at,'d-M-Y h:i A')}}</td>
                            <td class="text-center d-none">
                                <div class="dropdown custom-dropdown">
                                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7"
                                       data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                        <i class="flaticon-dot-three"></i>
                                    </a>

                                    <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">

                                        {{-- @if(get_user_permission('videos','View'))
                                            <a class="dropdown-item"
                                               href="{{url('/admin/videos?vendor='.$datarow->id)}}">
                                                <i class="flaticon-plus"></i> View Videos</a>
                                        @endif

                                        @if(get_user_permission('pictures','View'))
                                            <a class="dropdown-item"
                                               href="{{url('/admin/pictures?vendor='.$datarow->id)}}">
                                                <i class="flaticon-plus"></i> View Pictures</a>

                                        @endif
                                        @if(get_user_permission('videos','View'))
                                            <a class="dropdown-item"
                                               href="{{url('/admin/menu?vendor='.$datarow->id)}}">
                                                <i class="flaticon-menu-list"></i> View Menu</a>
                                        @endif --}}
                                        @if (get_user_permission('products','r'))
                                            <a class="dropdown-item" href="{{ route('admin.store.products',['store_id' => $datarow->id]) }}" ><i class="flaticon-view"></i> View Products</a>
                                        @endif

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
        $('body').on('submit', '#admin-form', function (e) {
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
                success: function (res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        if (typeof res['errors'] !== 'undefined') {
                            var error_def = $.Deferred();
                            var error_index = 0;
                            jQuery.each(res['errors'], function (e_field, e_message) {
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
                            error_def.done(function () {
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
                        setTimeout(function () {
                            window.location.href = App.siteUrl('/admin/wholeSellers');
                        }, 1500);
                    }

                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                },
                error: function (e) {
                    App.loading(false);
                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });


    </script>
    <script>
        $('#account_id').on('change', function () {
            var activity_id = $(this).val();
            $.ajax({
                url:"{{ url('admin/get-user-activity-list') }}",
                type:'POST',
                data:{'_token':"{{ csrf_token() }}",account_id:activity_id},
                success:function(res){
                    $('#activity_id').html(res.html)
                }

            })

        });
    </script>
@stop
