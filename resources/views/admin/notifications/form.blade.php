@extends("admin.template.layout")
@section('header')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@stop
@section("content")

<div class="card mb-5">
   <div class="card-body">

    <div class="row layout-spacing ">
        @if ( session('error'))
            <div class="alert alert-danger alert-dismissable custom-danger-box" style="margin: 15px;">
                <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                <strong> {{ session('error') }} </strong>
            </div>
        @endif

        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
            <div class="">
                
                <div class="">
                    <form method="post" action="{{route('admin.notifications.save')}}" id="admin-form" enctype="multipart/form-data" data-parsley-validate="true">
                        @csrf
                        <div class="row  d-flex justify-content-between align-items-center">
                            <div class="col-md-6 form-group">
                                <label>User Type<b class="text-danger">*</b></label>
                                <select multiple class="form-control jqv-input select2" name="user_type_ids[]" id="user_type_ids" required
                                    data-parsley-required-message="Select User Type" data-role="fetch-users">
                                    <option value="">Select User Type</option>
                                    @foreach ($account_types as $sel)
                                        <option value="{{$sel->id }}">{{ $sel->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>Users</label>
                                <select multiple class="form-control jqv-input select22" name="user_ids[]" id="user_ids"
                                aria-placeholder="All Users">
                                </select>
                            </div>
                            
                            <div class="col-md-12 form-group">
                                <label>Title *</label>
                                <input type="text" name="title" class="form-control" 
                                    value="" placeholder="Title" required  data-parsley-required-message="Enter title">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>Description *</label>
                                <textarea type="text" name="description" class="form-control " 
                                    value="" placeholder="Description" required data-parsley-required-message="Enter description"></textarea>
                            </div>
                            
                            <div class="col-md-12 form-group">
                                <label>Image</label>
                                    <input type="file" class="form-control " name="image"
                                       id="product-image" accept=".jpg, .jpeg, .png">
                                  
                            </div>
                           
                            <div class="col-md-12 text-center mt-3">
                                <button type="submit" class="mt-4 btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
    </div>

</div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    App.init();
     $(document).ready(function() {
        $(".select2").select2();
        $('.select22').select2({
            placeholder: "All Users",
            allowClear: true
        })

        $('body').on('change', '[data-role="fetch-users"]', function() {
            var user_type_ids = $(this).val();
            var url = "{{route('admin.notifications.fetch-users')}}";
            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    user_type_ids: user_type_ids,
                    _token: "{{ csrf_token() }}"
                },
                success: function(data) {
                    if (data.status == true) {
                        var html = '';
                        $.each(data.data, function(index, value) {
                            html += '<option value="' + value.id + '">' + value.name + '</option>';
                        });
                        $('#user_ids').html(html);
                    }else{
                        App.alert(data.message, 'Warning');
                    }
                }
            });
        });
     });
</script>

@endsection