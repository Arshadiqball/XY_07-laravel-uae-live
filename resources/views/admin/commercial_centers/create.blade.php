@extends('admin.template.layout')

@section('content')
@if(!empty($datamain->vendordatils))
@php
// $vendor = $datamain->vendordatils;
$bankdata = $datamain->bankdetails;
@endphp
@endif
<div class="mb-5">
    <style>
    #parsley-id-15,
    #parsley-id-23 {
        bottom: auto;
    }

    #parsley-id-33 {
        bottom: -10px
    }

    .parsley-errors-list>.parsley-pattern {
        margin-top: 10px;
    }

    .form-group.d-flex.align-items-center>div {
        flex: 1;
    }
    </style>
    <form method="post" id="admin-form" action="{{ url('admin/commercial_centers') }}" enctype="multipart/form-data" data-parsley-validate="true" @if(!empty($id)) class="edit-formc" @endif>
        <input type="hidden" name="id" value="{{ $id }}">
        @csrf()
        <div class="">
            <div class="card mb-2">
                <div class="card-body">
                    <h5 class="card-title">Fill Your Basic Info</h5>
                    <div class="row">
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group">
                            <label>Activity Type<b class="text-danger">*</b></label>
                            <div class="input-group">
                                <div class="input-group-prepend w-100">
                                    <select class="form-control " name="activity_type_id" required 
                                        data-parsley-required-message="">
                                        <option value="">Activity Type</option>
                                        @foreach ($activityTypes as $activityType)
                                        <option @if($id) @if($datamain->activity_type_id==$activityType->id) selected
                                            @endif @endif value="{{ $activityType->id }}"> {{ $activityType->name }}
                                        </option>
                                        @endforeach;
                                    </select>
                                </div>
                            </div>
                            <span id="mob_err"></span>
                        </div>
                    </div>
                    <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Supplier Code </label>
                                <input readonly type="text" class="form-control" data-jqv-maxlength="100" name="teller_id"
                                    value="{{empty($datamain->teller_id) ? '': $datamain->teller_id}}" >
                            </div>
                        </div>
                        <div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                            <img id="store-logo-preview" class="img-thumbnail w-50"
                                style="margin-left: 5px; height:75px; width:75px !important;" 
                                onerror="this.src='{{ asset('images/placeholder.png') }}'"
                                src="@if(isset($datamain)){{$datamain->user_image}}@endif">
                            </div>
                            <div class="form-group">
                                <label>Store Logo </label>
                                <input type="file" name="store_logo" data-role="file-image"  onchange="validateImageDimensions(this, 300, 300, 'store-logo-preview')" class="form-control jqv-input" @if($id == '') data-jqv-required="true" @endif>
                                <small class="text-danger" id="store-logo-error"></small>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xs-12">
                            <div class="form-group">
                            <img id="store-banner-preview" class="img-thumbnail w-50"
                                style="margin-left: 5px; height:75px; width:75px !important;" 
                                onerror="this.src='{{ asset('images/placeholder.png') }}'"
                                src="@if(isset($datamain)){{$datamain->banner_image}}@endif">
                            </div>
                            <div class="form-group">
                                <label>Banner Image</label>
                                <input type="file" name="banner_image"  data-role="file-image"  onchange="validateImageDimensions(this, 540, 220, 'store-banner-preview')" class="form-control jqv-input" @if($id == '') data-jqv-required="true" @endif>
                                <small class="text-danger" id="store-banner-error"></small>
                            </div>
                        </div>
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Store Name <span style="color:red;">*<span></span></span></label>
                                <input type="text" class="form-control" data-jqv-maxlength="100" name="name"
                                    value="{{empty($datamain->name) ? '': $datamain->name}}" required
                                    data-parsley-required-message="Enter Full Name">
                            </div>
                        </div>
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Email <span style="color:red;">*<span></span></span></label>
                                <input type="email" class="form-control" name="email" data-jqv-maxlength="50"
                                    value="{{empty($datamain->email) ? '': $datamain->email}}" required
                                    data-parsley-required-message="Enter Email" autocomplete="off"
                                    autocomplete="new-password">

                            </div>
                        </div>
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Mobile<b class="text-danger">*</b></label>
                                <div class="input-group">
                                    <div class="input-group-prepend" style="width: 20%;">
                                        <select class="form-control select2" name="dial_code" required
                                            data-parsley-required-message="">
                                            <option value="">code</option>
                                            @foreach ($countries as $cnt)
                                            <option @if($id) @if($datamain->dial_code==$cnt->dial_code) selected @endif
                                                @endif value="{{ $cnt->dial_code }}">+{{ $cnt->dial_code }}</option>
                                            @endforeach;
                                        </select>
                                    </div>
                                    <input type="number" class="form-control" name="phone"
                                        value="{{empty($datamain->phone) ? '': $datamain->phone}}"
                                        data-jqv-required="true" required
                                        data-parsley-required-message="Enter Phone number" data-parsley-type="digits"
                                        data-parsley-minlength="5" data-parsley-maxlength="12"
                                        data-parsley-trigger="keyup">
                                </div>
                                <span id="mob_err"></span>
                            </div>
                        </div>
                        
                        <div class="col-sm-12 col-xs-12">
                            <div class="form-group">
                                <label>About Store</label>
                                <textarea name="about_me" class="form-control jqv-input" data-jqv-required="true">{{$datamain->about_me??''}}</textarea>
                            </div>
                        </div>
                        {{--<div class="col-sm-12 col-xs-12">
                            <div class="form-group">
                                <input type="checkbox" @if($id) {{$datamain->is_admin == 1 ? 'checked' : "" }} @endif name="is_admin"> <label>Is admin?</label>
                            </div>
                        </div>--}}
                    </div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Password <b class="text-danger">*</b></label>
                                <div class="input-group mb-3">
                                    <input type="password" class="form-control" id="password" name="password"
                                        data-jqv-maxlength="50" value="" @if(!$id) required @endif data-parsley-minlength="8" autocomplete="off"
                                        data-parsley-errors-container="#p1_err" autocomplete="new-password">
                                    <div class="input-group-append" style="cursor: pointer">
                                        <span class="input-group-text" onclick="password_show_hide();">
                                            <i class="fas fa-eye d-none" id="show_eye"></i>
                                            <i class="fas fa-eye-slash" id="hide_eye"></i>
                                        </span>
                                    </div>
                                </div>
                                <span id="p1_err"></span>
                            </div>
                        </div>

                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Confirm Password </label>
                                <div class="input-group mb-3">
                                    <input type="password" class="form-control" name="confirm_password"
                                        data-jqv-maxlength="50" value="" data-parsley-minlength="8"
                                        data-parsley-equalto="#password" autocomplete="off"
                                        data-parsley-required-message="Please re-enter your new password."
                                        data-parsley-required-if="#password" id="password2"
                                        data-parsley-errors-container="#p2_err" autocomplete="new-password">
                                    <div class="input-group-append" style="cursor: pointer">
                                        <span class="input-group-text" onclick="password_show_hide2();">
                                            <i class="fas fa-eye d-none" id="show_eye2"></i>
                                            <i class="fas fa-eye-slash" id="hide_eye2"></i>
                                        </span>
                                    </div>
                                </div>
                                <span id="p2_err"></span>
                            </div>
                        </div>
                        {{--<div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Admin Commission %</label>
                                <div class="input-group mb-3">
                                    <input type="text" data-parsley-type="number" class="form-control" id="admin_commission_perc" name="admin_commission_perc" required data-parsley-required-message="Enter Commission" min="0" max="100" value="{{empty($datamain->admin_commission_perc) ? 0: $datamain->admin_commission_perc}}">
                                </div>
                            </div>
                        </div>--}}
                    </div>
                </div>
            </div>


            {{--<div class="card mb-2">
                <div class="card-body">
                    <h5 class="card-title">Commission</h5>
                    <div class="row">
                        <div id="commissions-container">
                            @if($id)
                                @foreach($datamain->commissions as $index => $commission)
                                    <div class="commission-row row">
                                        <div class="col-sm-3 col-xs-12">
                                            <div class="form-group">
                                        <label>Amount From:</label>
                                        <input type="number" name="commissions[{{ $commission->id }}][commission_from]"
                                               value="{{ $commission->amount_from }}" required class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-3 col-xs-12">
                                            <div class="form-group">
                                        <label>Amount To:</label>
                                        <input type="number" name="commissions[{{ $commission->id }}][commission_to]"
                                               value="{{ $commission->amount_to }}" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-sm-2 col-xs-12">
                                            <div class="form-group">
                                        <label>Commission Type:</label>
                                        <select name="commissions[{{ $commission->id }}][commission_type]" required class="form-control select2">
                                            <option value="1" {{ $commission->commission_type == 1 ? 'selected' : '' }}>Percentage</option>
                                            <option value="2" {{ $commission->commission_type == 2 ? 'selected' : '' }}>Fixed</option>
                                        </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-2 col-xs-12">
                                            <div class="form-group">
                                                <label>Commission Value:</label>
                                                <input type="number" name="commissions[{{ $commission->id }}][commission_value]"
                                                       value="{{ $commission->commission_value }}" required class="form-control">

                                            </div>
                                        </div>
                                        <div class="col-sm-2 col-xs-12">
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                <button type="button" class="remove-row btn btn-danger form-control">Remove</button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="commission-row row">
                                    <div class="col-sm-3 col-xs-12">
                                        <div class="form-group">
                                            <label>Amount From:</label>
                                            <input type="number" name="commissions[0][commission_from]" required class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-xs-12">
                                        <div class="form-group">
                                            <label>Amount To:</label>
                                            <input type="number" name="commissions[0][commission_to]" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-sm-2 col-xs-12">
                                        <div class="form-group">
                                            <label>Commission Type:</label>
                                            <select name="commissions[0][commission_type]" required class="form-control select2">
                                                <option value="1">Percentage</option>
                                                <option value="2">Fixed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-2 col-xs-12">
                                        <div class="form-group">
                                            <label>Commission Value:</label>
                                            <input type="number" name="commissions[0][commission_value]" required class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-sm-2 col-xs-12">
                                        <div class="form-group">
                                            <label></label>
                                            <button type="button" class="remove-row btn btn-danger form-control">Remove</button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                        </div>
                        <button type="button" id="add-row" class="btn btn-primary">Add Commission</button>
                    </div>
                </div>
            </div>--}}



            <div class="card mb-2">
                <div class="card-body">
                    <h5 class="card-title">Bank Account Details</h5>
                    <div class="row">
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Account No <span style="color:red;"><span></span></span></label>
                                <input type="text" class="form-control" data-jqv-maxlength="100" name="account_no"
                                    value="{{empty($datamain->bankdetails->account_no) ? '': $datamain->bankdetails->account_no}}"
                                     data-parsley-required-message="Enter Account No">
                            </div>
                        </div>
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>Bank Name <span style="color:red;"><span></span></span></label>
                                <input type="text" class="form-control" data-jqv-maxlength="100" name="bank_name"
                                    value="{{empty($datamain->bankdetails->bank_name) ? '': $datamain->bankdetails->bank_name}}"
                                     data-parsley-required-message="Enter Bank Name">
                            </div>
                        </div>
                        <div class="col-sm-4 col-xs-12">
                            <div class="form-group">
                                <label>IBAN Code <span style="color:red;"><span></span></span></label>
                                <input type="text" class="form-control" data-jqv-maxlength="100" name="iban_code"
                                    value="{{empty($datamain->bankdetails->iban_code) ? '': $datamain->bankdetails->iban_code}}"  data-parsley-iban 
                                     data-parsley-trigger="keyup" 
                                     data-parsley-required-message="Enter IBAN Code"  data-parsley-type-message="Only numbers allowed">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mb-2">
                <div class="card-body">
                    <h5 class="card-title">Restaurant Timings</h5>
                    <div class="row">
                        @php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                        @endphp
                        @foreach($days as $day)
                            <div class="col-sm-6 col-xs-12">
                                <div class="form-group">
                                    <label>{{ $day }} Opening Time <span style="color:red;"></span></label>
                                    <input type="time" class="form-control" name="{{ strtolower($day) }}_open"
                                        value="{{ !empty($datamain->timings->{strtolower($day).'_open'}) ? $datamain->timings->{strtolower($day).'_open'} : '' }}"
                                        >
                                </div>
                            </div>
                            <div class="col-sm-6 col-xs-12">
                                <div class="form-group">
                                    <label>{{ $day }} Closing Time <span style="color:red;"></span></label>
                                    <input type="time" class="form-control" name="{{ strtolower($day) }}_close"
                                        value="{{ !empty($datamain->timings->{strtolower($day).'_close'}) ? $datamain->timings->{strtolower($day).'_close'} : '' }}"
                                        >
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>


            <div class="card mb-2">
                <h5 class="card-body card-title">Commercial Registration Details</h5>
                <div class="row card-body">
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Upload Trade license ( share holder page ) (pdf, jpg, jpeg, png) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->commercial_license))
                            <a href="{{get_uploaded_image_url($datamain->commercial_license,'company')}}" target="blank"> View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="commercial_license"
                                    data-role="file-image" data-preview="commercial_license-preview" value="" accept=".pdf,.jpg,.jpeg,.png" data-parsley-fileextension="pdf,jpg,jpeg,png"
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                            </div>

                            <img id="commercial_license-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->commercial_license) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->commercial_license,'company') }}">
                        </div>
                        
                    </div>

                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Upload Iban certificate (pdf, jpg, jpeg, png) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->iban_certificate))
                            <a href="{{get_uploaded_image_url($datamain->iban_certificate,'company')}}" target="blank"> View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="iban_certificate"
                                    data-role="file-image" data-preview="iban_certificate-preview" value="" accept=".pdf,.jpg,.jpeg,.png" data-parsley-fileextension="pdf,jpg,jpeg,png"
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                            </div>

                            <img id="iban_certificate-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->iban_certificate) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->iban_certificate,'company') }}">
                        </div>
                        
                    </div>


                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Upload Passport  (pdf, jpg, jpeg, png) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->passport))
                            <a href="{{get_uploaded_image_url($datamain->passport,'company')}}" target="blank"> View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="passport"
                                    data-role="file-image" data-preview="passport-preview" value="" accept=".pdf,.jpg,.jpeg,.png" data-parsley-fileextension="pdf,jpg,jpeg,png"
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                            </div>

                            <img id="passport-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->passport) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->passport,'company') }}">
                        </div>
                        
                    </div>
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Proof of business: screenshot of Instagram page / website  (pdf, jpg, jpeg, png) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->proff_of_business))
                            <a href="{{get_uploaded_image_url($datamain->proff_of_business,'company')}}" target="blank"> View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="proff_of_business"
                                    data-role="file-image" data-preview="proff_of_business-preview" value="" accept=".pdf,.jpg,.jpeg,.png" data-parsley-fileextension="pdf,jpg,jpeg,png"
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                            </div>

                            <img id="proff_of_business-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->proff_of_business) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->proff_of_business,'company') }}">
                        </div>
                        
                    </div>
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Upload Emirates ID  (pdf, jpg, jpeg, png) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->emirates_id))
                            <a href="{{get_uploaded_image_url($datamain->emirates_id,'company')}}" target="blank"> View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="emirates_id"
                                    data-role="file-image" data-preview="emirates_id-preview" value="" accept=".pdf,.jpg,.jpeg,.png" data-parsley-fileextension="pdf,jpg,jpeg,png"
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                            </div>

                            <img id="emirates_id-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->emirates_id) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->emirates_id,'company') }}">
                        </div>
                        
                    </div>
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group">
                            <label>Commercial Registration No <span style="color:red;">*<span></span></span></label>
                            <input type="text" class="form-control" data-jqv-maxlength="100" name="commercial_reg_no"
                                value="{{empty($datamain->commercial_reg_no) ? '': $datamain->commercial_reg_no}}"
                                required data-parsley-required-message="Commercial Registration No">
                        </div>
                        <span id="mob_err"></span>
                    </div>
                    {{--<div class="col-sm-6 col-xs-12">
                        <div class="form-group d-flex align-items-center">
                            <div>
                                <label>Upload Associated License (gif,jpg,png,jpeg) <span
                                        style="color:red;">*<span></span></span>@if(!empty($datamain->associated_license))
                            <a href="{{get_uploaded_image_url($datamain->associated_license,'company')}}" target="blank">View</a>
                            @endif</label>
                                <input type="file" class="form-control jqv-input" name="associated_license"
                                    data-role="file-image" data-preview="associated_license-preview" value=""
                                    @if(empty($id)) required data-parsley-required-message="image is required" @endif
                                    data-parsley-trigger="change">
                                <p class="text-muted mt-2">Allowed Dim 200x200(px)</p>
                            </div>
                            <img id="associated_license-preview" class="img-thumbnail w-50 d-none"
                                style="margin-left: 5px; height:75px; width:75px !important;"
                                src="{{empty($datamain->associated_license) ? asset('admin-assets/assets/img/placeholder.jpg'): get_uploaded_image_url($datamain->associated_license,'company')}}">
                        </div>
                    </div>--}}
                    <div class="col-lg-6 col-md-6 col-12 mb-0">
                        <label>Country <span style="color:red;">*<span></span></span></label>
                        <select class="form-control select2" name="country_id" id="country" required
                                data-parsley-required-message="Enter Country" data-parsley-errors-container="#c1_err">
                            @foreach($countries as $item)
                                <option @if(!empty($datamain) && $datamain->country_id == $item->id)
                                                selected
                                            @elseif(empty($datamain->country_id) && $item->name == 'United Arab Emirates')
                                                selected
                                            @endif value="{{$item->id}}">
                                    {{$item->name}}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span id="c1_err"></span>
                    <div class="col-lg-6 col-md-6 col-12 mb-4 d-none">
                        <label>State <span style="color:red;">*<span></span></span></label>
                        <select class="form-control select2" id="state_id" name="state_id" 
                                data-parsley-required-message="Enter State" data-parsley-errors-container="#s1_err">
                            @foreach($states as $item)
                                <option @if($id) @if($datamain->state_id==$item->id) selected
                                        @endif @endif value="{{$item->id}}">
                                    {{$item->name}}
                                </option>
                            @endforeach
                        </select>
                        <span id="s1_err"></span>
                    </div>
                    <div class="col-lg-6 col-md-6 col-12 mb-0 d-none">
                        <label>City <span style="color:red;">*<span></span></span></label>
                        <select class="form-control select2" id="city_id" name="city_id" 
                                data-parsley-required-message="Enter City" data-parsley-errors-container="#ci1_err">
                            @foreach($cities as $item)
                                <option @if($id) @if($datamain->city_id==$item->id) selected
                                        @endif @endif value="{{$item->id}}">
                                    {{$item->name}}
                                </option>
                            @endforeach
                        </select>
                        <span id="ci1_err"></span>
                    </div>

                   
                    <div class="col-sm-6 col-xs-12">
                        <div class="form-group">
                            <label>Instagram Link</label>
                            <div class="input-group">
                                <div class="input-group-prepend w-100">
                                    <input type="url" class="form-control" name="instagram_link" placeholder="Enter Instagram link" value="{{ $datamain->instagram_link ?? '' }}">
                                </div>
                            </div>
                            <span id="insta_err"></span>
                        </div>
                    </div>
                    {{--<div class="col-sm-6 col-xs-12">
                        <div class="form-group">
                            <label>Business Type<b class="text-danger">*</b></label>
                            <div class="input-group">
                                <div class="input-group-prepend w-100">
                                    <select {{ ($edit_profile ?? false) ? 'disabled' : '' }} class="form-control " name="business_type_id"
                                        data-parsley-required-message="" {{ $id ? 'disabled' : '' }}>
                                        <option  @if($id) @if($datamain->business_type_id==1) selected
                                            @endif @endif value="1">Company</option>
                                        <option @if($id) @if($datamain->business_type_id==2) selected
                                            @endif @endif value="2">Individual</option>
                                    </select>
                                </div>
                            </div>
                            <span id="mob_err"></span>
                        </div>
                    </div>--}}

                    <div class="form-group col-md-12">
                        <label class="control-label">Enter the location or Drag the marker<b
                                class="text-danger">*</b></label>
                        <input type="text" name="txt_location" id="txt_location" class="form-control autocomplete"
                            placeholder="Location" required data-parsley-required-message="Enter Location" @if(isset($location->location_name))
                            value="{{$location->location_name}}" @endif>
                        <input type="hidden" id="location" name="location">
                    </div>
                    <div class="form-group col-md-12">
                        <div id="map_canvas" style="height: 200px;width:100%;"></div>
                    </div>

                </div>

                <div class="row ">
                    <div class="col-sm-4 col-xs-12 other_docs m-3" id="certificate_product_registration_div">
                        <div class="form-group">
                            <button type="submit" id="submitBtn" class="btn btn-primary">Submit</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
</div>

</div>
@stop

@section('script')

    <script>
    
        $(document).ready(function () {
            $('input[type="file"]').on('change', function () {
                if ($(this).val() !== '') {
                    
                    const submitButton = document.getElementById('submitBtn');
                    $('#submitBtn').prop('disabled', false).removeAttr('disabled');
                }
            });
            let index = 1;

            // Add new commission row
            $('#add-row').click(function () {
                const newRow = `
                    <div class="commission-row row">
                        <div class="col-sm-3 col-xs-12">
                             <div class="form-group">
                                <label>Amount From:</label>
                                <input type="number" name="commissions[${index}][commission_from]" required class="form-control">
                             </div>
                        </div>
                        <div class="col-sm-3 col-xs-12">
                              <div class="form-group">
                                    <label>Amount To:</label>
                                    <input type="number" name="commissions[${index}][commission_to]" class="form-control">
                              </div>
                        </div>
                        <div class="col-sm-2 col-xs-12">
                              <div class="form-group">
                                    <label>Commission Type:</label>
                                    <select name="commissions[${index}][commission_type]" required class="form-control select2">
                                        <option value="1">Percentage</option>
                                        <option value="2">Fixed</option>
                                    </select>
                                </div>
                        </div>
                        <div class="col-sm-2 col-xs-12">
                              <div class="form-group">
                                    <label>Commission Value:</label>
                                    <input type="number" name="commissions[${index}][commission_value]" required class="form-control">
                                </div>
                        </div>
                        <div class="col-sm-2 col-xs-12">
                              <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" class="remove-row btn btn-danger form-control">Remove</button>
                             </div>
                        </div>
                    </div>`;
                $('#commissions-container').append(newRow);
                index++;
            });

            // Remove a commission row
            $(document).on('click', '.remove-row', function () {
                if($('.commission-row').length>1) {
                    $(this).closest('.commission-row').remove();
                }


            });
        });

        $('#country').on('change', function () {
            var country_id = $(this).val();
            $.ajax({
                url:"{{ url('get-states-by-country') }}",
                type:'POST',
                data:{'_token':"{{ csrf_token() }}",country_id:country_id},
                success:function(res){
                    $('#state_id').html(res.html);
                    var state_id = $('#state_id option:selected').val();
                    $.ajax({
                        url:"{{ url('get-cities-by-state') }}",
                        type:'POST',
                        data:{'_token':"{{ csrf_token() }}",state_id:state_id},
                        success:function(res){
                            $('#city_id').html(res.html)
                        }

                    })
                }

            })

        });
    </script>
    <script>
        $('#state_id').on('change', function () {
            var state_id = $(this).val();
            $.ajax({
                url:"{{ url('get-cities-by-state') }}",
                type:'POST',
                data:{'_token':"{{ csrf_token() }}",state_id:state_id},
                success:function(res){
                    $('#city_id').html(res.html)
                }

            })

        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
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
    </script>


<script type="text/javascript"
    src="https://maps.googleapis.com/maps/api/js?key={{config('global.google_map_api_key')}}&v=weekly&libraries=places">
</script>
<script>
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


<script>
App.initFormView();

window.Parsley.addValidator('iban', {
    validateString: function(value) {
        value = value.replace(/\s+/g, '').toUpperCase(); // Remove spaces & convert to uppercase
        
        // IBAN format check (only alphanumeric, starts with country code)
        if (!/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/.test(value)) {
            return false;
        }

        // IBAN length check (partial validation)
        let ibanLengths = {
            'DE': 22, 'FR': 27, 'GB': 22, 'NL': 18, 'ES': 24, 'IT': 27, 'BE': 16,'AE': 23
            // Add more country codes if needed
        };
        let countryCode = value.substring(0, 2);
        
        return ibanLengths[countryCode] ? value.length === ibanLengths[countryCode] : false;
    },
    messages: {
        en: 'Invalid IBAN format.',
    }
});


$('body').off('submit', '#admin-form');
$('body').on('submit', '#admin-form', function(e) {
    e.preventDefault();
    $(".invalid-feedback").remove();
    var $form = $(this);
    var formData = new FormData(this);
    // var valid = true;
    // var days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    // days.forEach(function(day) {
    //     var openTime = $('[name="' + day + '_open"]').val();
    //     var closeTime = $('[name="' + day + '_close"]').val();

    //     if (openTime && closeTime && openTime >= closeTime) {
    //         valid = false;
    //         var errorMsg = "Closing time must be later than opening time.";
            
    //         $('[name="' + day + '_close"]').addClass("is-invalid")
    //             .after('<div class="invalid-feedback">' + errorMsg + '</div>');
    //     }
    // });

    // if (!valid) {
    //     return false; 
    // }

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
                if (res['status'] == 7 || res['status'] == 0){
                    App.alert(res['message']);
                }else{
                    App.alert(res['message']);
                    setTimeout(function() {
                        window.location.href = App.siteUrl('/admin/commercial_centers');
                    }, 1500);
                }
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

function password_show_hide() {
    var x = document.getElementById("password");
    var show_eye = document.getElementById("show_eye");
    var hide_eye = document.getElementById("hide_eye");
    show_eye.classList.remove("d-none");
    if (x.type === "password") {
        x.type = "text";
        hide_eye.style.display = "none";
        show_eye.style.display = "block";
    } else {
        x.type = "password";
        hide_eye.style.display = "block";
        show_eye.style.display = "none";
    }
}

function password_show_hide2() {
    var x2 = document.getElementById("password2");
    var show_eye2 = document.getElementById("show_eye2");
    var hide_eye2 = document.getElementById("hide_eye2");
    show_eye2.classList.remove("d-none");
    if (x2.type === "password") {
        x2.type = "text";
        hide_eye2.style.display = "none";
        show_eye2.style.display = "block";
    } else {
        x2.type = "password";
        hide_eye2.style.display = "block";
        show_eye2.style.display = "none";
    }
}

$(document).ready(function() {
    var days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    days.forEach(function(day) {
        $('body').on('change', '[name="' + day + '_open"], [name="' + day + '_close"]', function() {
            validateTime(day);
        });
    });

    function validateTime(day) {
        var openTime = $('[name="' + day + '_open"]').val();
        var closeTime = $('[name="' + day + '_close"]').val();

        // Remove old error messages
        $('[name="' + day + '_close"]').removeClass("is-invalid").next(".invalid-feedback").remove();

        if (openTime && closeTime && openTime >= closeTime) {
            var errorMsg = "Closing time must be later than opening time.";
            
            $('[name="' + day + '_close"]').addClass("is-invalid")
                .after('<div class="invalid-feedback">' + errorMsg + '</div>');
        }
    }
});

   function validateImageDimensions(input, expectedWidth, expectedHeight, previewId) {
        const file = input.files[0];
        const errorId = input.name === 'store_logo' ? 'store-logo-error' : 'store-banner-error';
        const errorElement = document.getElementById(errorId);
        errorElement.innerText = "";
        const submitButton = document.getElementById('submitBtn');

        if (file) {
            const img = new Image();
            const objectUrl = URL.createObjectURL(file);

            img.onload = function () {
                if(previewId != 'store-banner-preview'){
                    if (img.width !== expectedWidth || img.height !== expectedHeight) {
                        errorElement.innerText = `Image must be exactly ${expectedWidth}x${expectedHeight} pixels.`;
                        input.value = ''; // Clear the file input
                        document.getElementById(previewId).src = '{{ asset('images/placeholder.png') }}';
                    } else {
                        document.getElementById(previewId).src = objectUrl;
                        submitButton.disabled = false;
                    }
                }else{
                    document.getElementById(previewId).src = objectUrl;
                    submitButton.disabled = false;
                }
                URL.revokeObjectURL(objectUrl);
            };

            img.onerror = function () {
                errorElement.innerText = "Invalid image file.";
                input.value = '';
                document.getElementById(previewId).src = '{{ asset('images/placeholder.png') }}';
            };

            img.src = objectUrl;
        }
    }

</script>

@stop
