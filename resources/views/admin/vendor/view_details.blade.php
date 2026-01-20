@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')
<div class="card mb-5">

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-condensed table-stripped">
              
                <tr>
                    <td>Name</td>
                    <td>{{$data->name}}</td>
                    <td>Image</td>
                    <td><img src="{{$data->user_image}}" height="100px"></td>
                </tr>
                <tr>
                    <td>Phone</td>
                    <td>+{{$data->dial_code}} {{$data->phone}}</td>
                    <td>Email</td>
                    <td>{{$data->email}}</td>
                </tr>
               
                @if($data->commercial_reg_no != '')
                <tr>
                    <td>Register Number</td>
                    <td>{{$data->commercial_reg_no}}</td>
                    <td>Activity Type</td>
                    <td>
                        @php
                        $e=[];
                        foreach($data->active_accounts as $acc){
                        if(isset($acc->activity_type->name)){
                        if(!in_array($acc->activity_type->name,$e)){
                        $e[]=$acc->activity_type->name;
                        }
                        }
                        }
                        echo implode(",",$e);
                        @endphp
                    </td>
                </tr>
                <tr>
                   
                    <td>Commercial Licence</td>
                    @php
                        $fileName = basename($data->commercial_license);
                    @endphp
                    <td><a href="{{get_uploaded_image_url($fileName,'company')}}" target="_blank">View</a></td>
                </tr>
                @endif
                @if(isset($data->bank_details) && !empty($data->bank_details) && !empty($data->bank_details->bank_name) && !empty($data->bank_details->account_no) && !empty($data->bank_details->iban_code))
                <tr>
                    <td>Bank Name</td>
                    <td>{{$data->bank_details->bank_name}}</td>
                    <td>Account Number</td>
                    <td>{{$data->bank_details->account_no}}</td>
                </tr>
                <tr>
                    <td>IBAN Code</td>
                    <td>{{$data->bank_details->iban_code}}</td>
                    <td></td>
                    <td></td>
                </tr>
                @endif

                @if(isset($data->location_data) && !empty($data->location_data))
                <tr>
                    <td>Location Name</td>
                    <td>{{$data->location_data->location_name}}</td>
                    <td></td>
                    <td></td>
                </tr>
                @endif
                @if(isset($data->vehicle_data) && !empty($data->vehicle_data))
                <tr>
                    <td>Vehicle Type</td>
                    <td>{{ $data->vehicle_data->vehicle_deligate->deligate_name ?? '' }}</td>
                    <td>Driving Licence</td>
                    <td><a href="{{$data->vehicle_data->driving_license}}" target="_blank">View</a></td>
                </tr>
                <tr>
                    <td>Vehicle Frond</td>
                    <td><a href="{{$data->vehicle_data->vehicle_front}}" target="_blank">View</a></td>
                    <td>Vehicle Back</td>
                    <td><a href="{{$data->vehicle_data->vehicle_back}}" target="_blank">View</a></td>
                </tr>
                <tr>
                    <td>Registration</td>
                    <td><a href="{{$data->vehicle_data->vehicle_registration}}" target="_blank">View</a></td>
                    <td></td>
                    <td></td>
                </tr>
                @endif
            </table>

        </div>

    </div>
</div>
@stop

@section('script')

@stop
