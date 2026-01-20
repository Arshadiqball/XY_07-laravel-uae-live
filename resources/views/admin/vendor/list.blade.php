@extends("admin.template.layout")

@section("header")
    <link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section("content")

<style>
    #example2_info{
        display: none
    }
</style>
<div class="card mb-5">
    <div class="card-body">

        <form action="" method="get">
            <div class="row">
                <div class="col-md-3 form-group">
                     <label>Name</label>
                      <input type="search" name="name" class="form-control form-control-sm"
                                                placeholder="" aria-controls="column-filter" value="{{ request()->get('name') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label>Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('status') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request()->get('status') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Is Verified</label>
                    <select name="verified" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('verified') === '1' ? 'selected' : '' }}>Verified</option>
                        <option value="0" {{ request()->get('verified') === '0' ? 'selected' : '' }}>Un-Verified</option>
                    </select>
                </div>
                <div class="col-md-3 mt-4">

                    @if(isset($_GET['name']) || isset($_GET['status']) || isset($_GET['verified']))
                    <a type="button" href="{{ url('admin/pending/registrations') }}" class="btn btn-primary float-right ml-2">Reset</a>
                    @else
                    <button type="reset" class="btn btn-primary float-right ml-2">Clear</button>
                    @endif
                    <button type="submit" class="btn btn-primary float-right">Search</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
        <table class="table table-condensed table-striped" id="example2">
            <thead>
                <tr>
                <th>#</th>
                <th>Vendor Info</th>
                <!-- <th>Image</th>
                <th>Name</th>
                <th>Industry Type</th> -->
                <!-- <th>Commission Type</th>
                <th>Commission Preference</th>
                <th>Ownership</th>
                <th>Drived status</th>

                <th>Region</th> -->
                <!-- <th>Business Type</th> -->
                <th>Is verified</th>
                <th>Active</th>
                <th>Created</th>
                <th>Action</th>
                <th class="{{ ($hide_actions ?? false) ? 'd-none' : '' }}">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = $datamain->perPage() * ($datamain->currentPage() - 1); ?>
                @foreach($datamain as $datarow)
                    <?php $i++ ?>
                    <tr>
                        <td>{{$i}}</td>
                        <td>
                            <div class="d-flex align-items-center">
{{--                                <span>--}}
{{--                                    <img src="{{asset($datarow->logo)}}" style="width:60px;height:60px;object-fit:cover;" class="rounded-circle" alt="User">--}}
{{--                                </span>--}}
                                <span class="ml-3">
                                        <a href="#" class="yellow-color">{{$datarow->name}}</a>
                                        <div class="">
                                            @if($datarow->industry) {{$datarow->industry}} <br> @endif
                                            {{$datarow->email}} <br>
                                            +{{$datarow->dial_code}} {{$datarow->phone}}
                                        </div>
                                </span>
                            </div>
                        </td>
                        <!-- <td>
                        @if(isset($datarow->business_type_id))
                            @if($datarow->business_type_id == 1)
                                Company
                            @else
                                Individual
                            @endif
                        @else
                            
                        @endif
                        </td> -->
                        <td>
                            <label class="switch s-icons s-outline  s-outline-warning  mb-4 mr-2">
                                        <input type="checkbox" data-atype="{{$datarow->activity_type_id}}" class="change_status2" data-id="{{ $datarow->id }}" id="check_{{$datarow->id}}"
                                            data-url="{{ url('admin/vendors/verify') }}" data-commission="{{ $datarow->admin_commission_perc }}"
                                            @if ($datarow->verified) checked @endif>
                                        <span class="slider round"></span>
                            </label>
                        </td>
                        <td>
                            <label class="switch s-icons s-outline  s-outline-warning  mb-4 mr-2">
                                        <input type="checkbox" class="change_status" data-id="{{ $datarow->id }}"
                                            data-url="{{ url('admin/vendors/change_status') }}"
                                            @if ($datarow->active) checked @endif @if($datarow->verified == 0) disabled @endif>
                                        <span class="slider round" @if($datarow->verified == 0) data-toggle="modal" data-target="#verify_first" @endif></span>
                            </label>
                        </td>
                        <td>{{web_date_in_timezone($datarow->u_created_at,'d-M-Y h:i A')}}</td>
                        <td>
                            <a href="{{url('admin/vendors/view_details/'.$datarow->id)}}" class="btn btn-primary">View Details</a>
                        </td>
                        <td class="text-center {{ ($hide_actions ?? false) ? 'd-none' : '' }}">
                            <div class="dropdown custom-dropdown">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu" aria-labelledby="dropdownMenuLink7">

                                    @if(get_user_permission('vendor','u'))
                                    <a class="dropdown-item" href="{{url('admin/vendors/'.$datarow->id.'/edit')}}">
                                        <i class="flaticon-pencil-1"></i> Edit</a>
                                    @endif

                                    @if(get_user_permission('vendor','u'))
                                    <a class="dropdown-item" userid="{{$datarow->id}}" data-role="change_password" >
                                        <i class="flaticon-plus"></i> Change Password</a>
                                    @endif

                                    {{-- @if(get_user_permission('videos','r'))
                                    <a class="dropdown-item" href="{{url('/admin/videos?vendor='.$datarow->id)}}">
                                        <i class="flaticon-plus"></i> View Videos</a>
                                    @endif

                                     @if(get_user_permission('pictures','r'))
                                    <a class="dropdown-item" href="{{url('/admin/pictures?vendor='.$datarow->id)}}">
                                        <i class="flaticon-plus"></i> View Pictures</a>
                                    @endif --}}

                                    @if(get_user_permission('vendor','d'))

                                    <a class="dropdown-item" data-role="unlink"
                                    data-message="Do you want to remove this Vendor?"
                                    href="{{ url('admin/vendors/' . $datarow->id) }}"><i
                                        class="flaticon-delete-1"></i> Delete</a>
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


<div class="modal" tabindex="-1" role="dialog" id="commission_modal">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><span class="c-div">Account Verification</span><span class="m-div" style="display:none">Are you sure?</span></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body c-div" id="c-div">
            <label for="">Do you want to verify this account?</label>
            {{--<input class="form-control" type="number" step="0.01" name="admin_commission_input" id="admin_commission_input" value="">--}}
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="approve-user-btn" data-url="url" data-id="0">Approve</button>
          <button type="button" class="btn btn-secondary" id="modal-dismiss" data-dismiss="modal">Close</button>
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
      "ordering": true,
      "info": true,
      "autoWidth": true,
      "responsive": true,
      "bInfo" : false
    });
    </script>
    <script>
        App.initFormView();
        let lastItem = null;

        $(document).on("change", ".change_status2", function(e) {
            e.preventDefault()
            lastItem = "check_" + $(this).data('id');
            let commission = $(this).data('commission');
            let atype = $(this).data("atype");
            if(atype == 8){
                $(".m-div").show();
                $(".c-div").hide();
            }else{
                $(".c-div").show();
                $(".m-div").hide();
            }

            $('#admin_commission_input').val(commission);
            $('#approve-user-btn').attr('data-id', $(this).data('id'));
            $('#approve-user-btn').attr('data-url', $(this).data('url'));

            $('#commission_modal').modal('show');
            return;
        });

        $('#modal-dismiss').click(function(e) {
            e.preventDefault();
            $('#'+lastItem).prop('checked', false);
        });

        $('#approve-user-btn').click(function(e) {
            e.preventDefault();
            /*const commission = $('#admin_commission_input').val();

            if (commission == undefined || commission == '' || commission == null) {
                App.alert('Please enter admin commission (Minimum : 0)', 'Oops!');
                return;
            }*/

            $('#commission_modal').modal('hide');

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $(this).data('url'),
                data: {
                    "id": $(this).data('id'),
                    'status': 1,
                    /*'commission': commission,*/
                    "_token": "{{ csrf_token() }}"
                },
                timeout: 600000,
                dataType: 'json',
                success: function(res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        var m = res['message']
                        App.alert(m, 'Oops!');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        App.alert(res['message']);
                        $('#'+lastItem).prop('disabled', true);
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    }
                },
                error: function(e) {
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });

    </script>

<script>
    function myFunction() {
        alert("I am an alert box!");
    }
</script>
@stop
