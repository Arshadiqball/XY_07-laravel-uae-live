@extends("admin.template.layout")

@section("header")
<link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{asset('')}}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop


@section("content")

<div class="card mb-5">
    <div class="card-body">
        <div class="table-responsive">
            <h4 class="h4">Request Info</h4>
            <hr>
            <div class="">
                <table class="table table-condensed table-striped">
                    <thead>
                        <tr>
                            <th>Request By</th>
                            <th>Request Date</th>
                            <th>Request Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{$data->vendor->name}}</td>
                            <td>{{web_date_in_timezone($data->u_created_at,'d-M-Y h:i A')}}</td>
                            <td>{!! $data->getStatusBadge() !!}</td>
                        </tr>
                </table>
            </div>

            @if(count($VendorModel['new']))
            <h5 class="h5 mt-3">Vendor Details</h5>
            <hr>
            <div class="">
                <table class="table table-striped table-bordered zero-configuration">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                Old
                                Value</th>
                            <th>New Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($VendorModel['old'] as $key => $value)
                        <tr>
                            <td>{{ snakeToTitle($key) }}</td>
                            @if ($key == 'activity_type_id')
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                {{ \App\Models\ActivityType::find($VendorModel['old'][$key])->name ?? ''}}
                            </td>
                            <td>{{ \App\Models\ActivityType::find($VendorModel['new'][$key])->name ?? ''}}</td>
                            @elseif($key == 'user_image' || $key=='banner_image')
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                <img class="img-thumbnail w-50"
                                    style="margin-left: 5px; height:75px; width:75px !important;"
                                    src="{{empty($VendorModel['old'][$key]) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($VendorModel['old'][$key],'user_image_upload_dir') }}">
                            </td>
                            <td>
                                <img class="img-thumbnail w-50"
                                    style="margin-left: 5px; height:75px; width:75px !important;"
                                    src="{{empty($VendorModel['new'][$key]) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($VendorModel['new'][$key],'user_image_upload_dir') }}">
                            </td>
                            @elseif ($key == 'commercial_license' || $key == 'associated_license')
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                <img class="img-thumbnail w-50"
                                    style="margin-left: 5px; height:75px; width:75px !important;"
                                    src="{{empty($VendorModel['old'][$key]) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($VendorModel['old'][$key],'company') }}">
                            </td>
                            <td>
                                <img class="img-thumbnail w-50"
                                    style="margin-left: 5px; height:75px; width:75px !important;"
                                    src="{{empty($VendorModel['new'][$key]) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($VendorModel['new'][$key],'company') }}">
                            </td>
                            @else
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                {{ $VendorModel['old'][$key] }}
                            </td>
                            <td>{{ $VendorModel['new'][$key] }}</td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
            @endif

            @if(count($BankdataModel['new']))
            <h5 class="h5 mt-3">Bank Details</h5>
            <hr>
            <div class="">
                <table class="table table-striped table-bordered zero-configuration">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                Old
                                Value</th>
                            <th>New Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($BankdataModel['old'] as $key => $value)
                        <tr>
                            <td>{{ snakeToTitle($key) }}</td>
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                {{ $BankdataModel['old'][$key] }}
                            </td>
                            <td>{{ $BankdataModel['new'][$key] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
            @endif

            @if(count($UserLocations['new']))
            <h5 class="h5 mt-3">Location Details</h5>
            <hr>
            <div class="">
                <table class="table table-striped table-bordered zero-configuration">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                Old
                                Value</th>
                            <th>New Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($UserLocations['old'] as $key => $value)
                        <tr>
                            <td>{{ snakeToTitle($key) }}</td>
                            <td
                                class="{{ $data->status != \App\Models\TempVendorUpdateData::APPROVED ? '' : 'd-nonee' }}">
                                {{ $UserLocations['old'][$key] }}
                            </td>
                            <td>{{ $UserLocations['new'][$key] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
            @endif
        </div>

        @if ($data->status == \App\Models\TempVendorUpdateData::PENDING)
        @if (get_user_permission('profile_change_requests','u'))
        <div class="row">
            <div class="col-12 text-center">
                <button type="button" data-status="{{ \App\Models\TempVendorUpdateData::APPROVED }}"
                    class="btn btn-primary change-status-btn">Approve</button>
                <button type="button" data-status="{{ \App\Models\TempVendorUpdateData::REJECTED }}"
                    class="btn btn-danger change-status-btn">Reject</button>
            </div>
        </div>
        @else
        <div class="row">
            <div class="col-12 text-center">
                <button type="button" disabled class="btn btn-primary">Pending</button>
            </div>
        </div>
        @endif
        @elseif ($data->status == \App\Models\TempVendorUpdateData::APPROVED)
        <div class="row">
            <div class="col-12 text-center">
                <button type="button" disabled class="btn btn-primary">Approved</button>
            </div>
        </div>
        @elseif ($data->status == \App\Models\TempVendorUpdateData::REJECTED)
        <div class="row">
            <div class="col-12 text-center">
                <button type="button" disabled class="btn btn-danger">Rejected</button>
            </div>
        </div>
        @elseif ($data->status == \App\Models\TempVendorUpdateData::WITHDRAWN)
        <div class="row">
            <div class="col-12 text-center">
                <button type="button" disabled class="btn btn-danger">Withdrawn</button>
            </div>
        </div>
        @endif
    </div>
</div>
@stop

@section("script")
<script>
    App.initFormView();

    $(document).ready(function() {
        $('.change-status-btn').on('click', function() {
            App.loading(true);
            const btn = $(this);
            btn.attr('disabled', true);
            var status = $(this).data('status');
            var id = '{{$data->id}}';
            var url = "{{ route('admin.vendor.change_request_status') }}";
            var data = {
                id: id,
                status: status
            };
            var headers = {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            };
            $.ajax({
                url: url,
                type: 'POST',
                headers: headers,
                data: data,
                success: function(response) {
                    if (response.status == 1) {
                        window.location.reload();
                    } else {
                        btn.attr('disabled', false);
                        App.alert(response?.message, 'Oops!');
                    }
                }
            });
        });
    });
</script>
@stop