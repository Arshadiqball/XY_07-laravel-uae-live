<?php

namespace App\Http\Controllers\Admin;

use Hash;
use App\Models\Cities;
use App\Models\States;
use App\Models\BankModel;
use App\Models\StoreType;
use App\Models\VendorModel;
use App\Models\CountryModel;
use Illuminate\Http\Request;
use App\Models\BankCodetypes;
use App\Models\BankdataModel;
use App\Models\IndustryTypes;
use App\Models\ActivityType;
use App\Models\UserAccountTypes;
use App\Models\UserLocations;
use App\Models\VendorDetailsModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\TempVendorUpdateData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class VendorsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (!get_user_permission('vendor', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Vendors";
        $datamain = VendorModel::select('*', 'users.name as name', 'users.created_at as u_created_at', 'industry_types.name as industry', 'users.active as active', 'users.id as id')
            ->where(['role' => '3', 'users.deleted' => '0'])
            //->with('vendordata')
            ->leftjoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
            ->leftjoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
            ->orderBy('users.id', 'desc')->get();


        return view('admin.vendor.list', compact('page_heading', 'datamain'));
    }

    public function pending_registrations(Request $request)
    {
        if (!get_user_permission('pending_registration_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Vendors";
        $name = $request->name ?? null;
        $status = $request->status ?? null;
        $verified = $request->verified ?? null;

        $datamain = VendorModel::select('*', 'users.name as name', 'users.created_at as u_created_at', 'users.active as active', 'users.id as id', 'users.verified as verified')
            ->where(['users.deleted' => '0'])
            ->where(function ($query) {
                $query->where('role', '!=', '1')
                ->orWhereNull('role');
            })
           // ->where("users.activity_type_id", 12)
           // ->where("users.user_type_id", COMERCIAL_CENTER_USER_TYPE_ID)
            //->whereNotIn('users.activity_type_id',[7])
            ->leftjoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
            ->orderBy('users.id', 'desc');

        if (!is_null($name)) {
            $datamain->where('users.name', 'ilike', '%' . $name . '%');
        }

        if (!is_null($status)) {
            $datamain->where('users.active', $status);
        }

        if (!is_null($verified)) {
            $datamain->where('users.verified', $verified);
        }

        $datamain = $datamain->paginate(10);

        $hide_actions = true;

        return view('admin.vendor.list', compact('page_heading', 'datamain', 'hide_actions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('vendor', 'c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Vendors";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        $states = [];
        $cities = [];
        $countries  = CountryModel::orderBy('name', 'asc')->get();
        $industry   = IndustryTypes::where(['deleted' => 0])->get();
        $storetype  = StoreType::where(['deleted' => 0])->get();
        $banks      = BankModel::get();
        $banks_codes = BankCodetypes::get();
        return view("admin.vendor.create", compact('page_heading', 'industry', 'id', 'name', 'dial_code', 'active', 'prefix', 'countries', 'states', 'cities', 'banks', 'banks_codes', 'storetype'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if (!empty($request->password)) {
            $validator = Validator::make($request->all(), [
                'confirm_password' => 'required',
            ]);
        }
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();
            $check_exist = VendorModel::where('email', $request->email)->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $check_exist_phone = VendorModel::where('phone', $request->phone)->where('id', '!=', $request->id)->get()->toArray();
                if (empty($check_exist_phone)) {

                    $ins = [
                        'country_id' => $request->country_id,
                        'name'       => $request->name,
                        'email'      => $request->email,
                        'dial_code'  => $request->dial_code,
                        'phone'      => $request->phone,
                        'role'       => '3', //vendor
                        'first_name' => '',
                        'last_name'  => '',
                        'state_id'   => $request->state_id,
                        'city_id'    => $request->city_id,
                        'phone_verified'    => 1,
                        'email_verified'    => 1,
                    ];



                    if ($request->password) {
                        $ins['password'] = bcrypt($request->password);
                    }

                    if ($request->file("image")) {
                        $response = image_upload($request, 'company', 'image');
                        if ($response['status']) {
                            $ins['user_image'] = $response['link'];
                        }
                    }


                    if ($request->id != "") {
                        $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                        $user = VendorModel::find($request->id);
                        $user->update($ins);

                        $vendordata = VendorDetailsModel::where('user_id', $request->id)->first();
                        $bank       = BankdataModel::where('user_id', $request->id)->first();
                        if (empty($vendordata->id)) {
                            $vendordatils = new VendorDetailsModel();
                            $vendordatils->user_id = $request->id;
                        } else {
                            $vendordatils = VendorDetailsModel::find($vendordata->id);
                        }

                        if (empty($bank->id)) {
                            $bankdata = new BankdataModel();
                            $bankdata->user_id = $request->id;
                        } else {
                            $bankdata = BankdataModel::find($bank->id);
                        }



                        $status = "1";
                        $message = "Vendor updated succesfully";
                    } else {
                        $ins['created_at'] = gmdate('Y-m-d H:i:s');
                        $userid = VendorModel::create($ins)->id;


                        $vendordatils = new VendorDetailsModel();
                        $vendordatils->user_id = $userid;

                        $bankdata = new BankdataModel();
                        $bankdata->user_id = $userid;

                        $status = "1";
                        $message = "Vendor added successfully";
                    }

                    $vendordatils->industry_type = $request->industrytype;
                    $vendordatils->homedelivery  = $request->has_own_delivery;
                    $vendordatils->branches      = $request->no_of_branches;
                    $vendordatils->company_name       = $request->company_legal_name;
                    $vendordatils->company_brand      = $request->company_brand_name;
                    $vendordatils->reg_date           = $request->business_registration_date;
                    $vendordatils->trade_license           = $request->trade_licene_number;
                    $vendordatils->trade_license_expiry    = $request->trade_licene_expiry;
                    $vendordatils->vat_reg_number      = $request->vat_registration_number;
                    $vendordatils->vat_reg_expiry      = $request->vat_expiry_date;
                    $vendordatils->store_type    = $request->store_type;
                    $vendordatils->address1      = $request->address1;
                    $vendordatils->address2      = $request->address2;
                    $vendordatils->street        = $request->street;
                    $vendordatils->state         = $request->state_id;
                    $vendordatils->city          = $request->city_id;
                    $vendordatils->zip           = $request->zip;
                    $vendordatils->identy1_type           = $request->identity_file_name_1;
                    $vendordatils->identy2_type           = 1; //$request->identity_file_name_2;
                    $vendordatils->company_identy1_type           = $request->company_identity_value;
                    $vendordatils->company_identy2_type           = 1; //$request->residential_proff_value;


                    //logo
                    if ($request->file("logo")) {
                        $response = image_upload($request, 'company', 'logo');
                        if ($response['status']) {
                            $vendordatils->logo = $response['link'];
                        }
                    }
                    //logo end


                    if ($request->file("trade_licence")) {
                        $response = image_upload($request, 'company', 'trade_licence');
                        if ($response['status']) {
                            $vendordatils->trade_license_doc     = $response['link'];
                        }
                    }

                    if ($request->file("chamber_of_commerce")) {
                        $response = image_upload($request, 'company', 'chamber_of_commerce');
                        if ($response['status']) {
                            $vendordatils->chamber_of_commerce_doc     = $response['link'];
                        }
                    }

                    if ($request->file("share_certificate")) {
                        $response = image_upload($request, 'company', 'share_certificate');
                        if ($response['status']) {
                            $vendordatils->share_certificate_doc     = $response['link'];
                        }
                    }

                    if ($request->file("power_of_attorney")) {
                        $response = image_upload($request, 'company', 'power_of_attorney');
                        if ($response['status']) {
                            $vendordatils->power_attorny_doc     = $response['link'];
                        }
                    }

                    if ($request->file("vat_registration")) {
                        $response = image_upload($request, 'company', 'vat_registration');
                        if ($response['status']) {
                            $vendordatils->vat_reg_doc     = $response['link'];
                        }
                    }

                    if ($request->file("signed_agrement")) {
                        $response = image_upload($request, 'company', 'signed_agrement');
                        if ($response['status']) {
                            $vendordatils->signed_agreement_doc     = $response['link'];
                        }
                    }

                    if ($request->file("identity_file_value_1")) {
                        $response = image_upload($request, 'company', 'identity_file_value_1');
                        if ($response['status']) {
                            $vendordatils->identy1_doc     = $response['link'];
                        }
                    }

                    //  if($request->file("identity_file_value_2")){
                    //     $response = image_upload($request,'company','identity_file_value_2');
                    //     if($response['status']){
                    //  $vendordatils->identy2_doc     = $response['link'];
                    //     }
                    //  }

                    if ($request->file("company_identity_file")) {
                        $response = image_upload($request, 'company', 'company_identity_file');
                        if ($response['status']) {
                            $vendordatils->company_identy1_doc     = $response['link'];
                        }
                    }

                    if ($request->file("residential_proff_file")) {
                        $response = image_upload($request, 'company', 'residential_proff_file');
                        if ($response['status']) {
                            $vendordatils->company_identy2_doc     = $response['link'];
                        }
                    }

                    $vendordatils->save();
                    $bankdata->bank_name       = $request->bank_id;
                    $bankdata->country         = $request->bankcountry;
                    $bankdata->company_account = $request->company_account;
                    $bankdata->account_no      = $request->bank_account_number;
                    $bankdata->code_type       = $request->bank_code_type;
                    $bankdata->branch_code     = $request->bank_branch_code;
                    $bankdata->branch_name     = $request->branch_name;

                    if ($request->file("bank_statement")) {
                        $response = image_upload($request, 'company', 'bank_statement');
                        if ($response['status']) {
                            $bankdata->bank_statement_doc     = $response['link'];
                        }
                    }

                    if ($request->file("credit_card_statement")) {
                        $response = image_upload($request, 'company', 'credit_card_statement');
                        if ($response['status']) {
                            $bankdata->credit_card_sta_doc     = $response['link'];
                        }
                    }





                    $bankdata->save();
                } else {
                    $status = "0";
                    $message = "Phone number should be unique";
                    $errors['phone'] = "Already exist";
                }
            } else {
                $status = "0";
                $message = "Email should be unique";
                $errors['email'] = $request->email . " already added";
            }
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!get_user_permission('vendor', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Edit Vendor";
        $datamain = VendorModel::find($id);
        $datamain->vendordatils = VendorDetailsModel::where('user_id', $id)->first();
        $datamain->bankdetails = BankdataModel::where('user_id', $id)->first();

        $countries = CountryModel::orderBy('name', 'asc')->get();
        $industry = IndustryTypes::where(['deleted' => 0])->get();
        $banks      = BankModel::get();
        $banks_codes = BankCodetypes::get();
        $storetype  = StoreType::where(['deleted' => 0])->get();
        $user_image = asset($datamain->user_image);
        $states = States::where(['deleted' => 0, 'active' => 1, 'country_id' => $datamain->country_id])->orderBy('name', 'asc')->get();

        $cities = Cities::where(['deleted' => 0, 'active' => 1, 'state_id' => $datamain->state_id])->orderBy('name', 'asc')->get();
        if ($datamain) {
            return view("admin.vendor.create", compact('page_heading', 'datamain', 'id', 'countries', 'states', 'cities', 'user_image', 'industry', 'banks', 'banks_codes', 'storetype'));
        } else {
            abort(404);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (VendorModel::where('id', $request->id)->update(['active' => $request->status])) {
            $status = "1";
            $msg = "Successfully activated";
            if (!$request->status) {
                $msg = "Successfully deactivated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }
    public function verify(Request $request)
    {
        $status = "0";
        $message = "";
        $up['verified'] = $request->status;

        $vendor = VendorModel::where('id', $request->id)->first();

        if (is_null($vendor)) {
            $status = 0;
            $message = "User not found";
        } else {
            if ($request->status == 1) {

                // if (is_null($vendor->admin_commission_perc) || $vendor->admin_commission_perc == '') {
                //     $status = 0;
                //     $message = "Admin Commission is not set yet, Please set Commission first.";

                //     echo json_encode(['status' => $status, 'message' => $message]);
                //     return;
                // }
                //printr($vendor); exit;
                $actvity_type_data = ActivityType::find($vendor->activity_type_id);
                if($actvity_type_data){
                    $check = UserAccountTypes::where(['user_id'=>$vendor->id])->whereNotIn('account_type_id',[3,6])->get();
                    if($check->count() == 0){
                        $item = new UserAccountTypes();
                        $item->user_id = $vendor->id;
                        $item->account_type_id = $actvity_type_data->account_id;
                        $item->activity_type_id = $actvity_type_data->id;
                        $item->created_at = gmdate('Y-m-d H:i:s');
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();
                    }
                }
                if($vendor->user_type_id == 6){
                    $up['driver_verified'] = 1;
                }else{
                    $up['profile_once_updated'] = 1;
                }

                $up['phone_verified'] = 1;
                $up['email_verified'] = 1;
                $up['verified'] = 1;
                //$up['admin_commission_perc'] = $request->commission ?? 0;
            }
            if ($vendor->update($up)) {
                $status = "1";
                $msg = "Successfully verified";
                if (!$request->status) {
                    $msg = "Successfully updated";
                }
                $message = $msg;

                $this->notifyVendor($vendor);
            } else {
                $message = "Something went wrong";
            }
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function notifyVendor($vendor)
    {
        $mailbody = view('emai_templates.user_verified', ['name' => $vendor->name, 'title' => 'Congratulations']);
        send_email($vendor->email, "Account Verification", $mailbody);
    }

    public function destroy($id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $datatb = VendorModel::find($id);
        if ($datatb) {
            $datatb->deleted = 1;
            $datatb->active = 0;
            $datatb->save();
            $status = "1";
            $message = "Vendor removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }

    public function change_requests(Request $request)
    {
        if (!get_user_permission('profile_change_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Profile Change Requests";
        $name = $request->name ?? null;
        $status = $request->status ?? null;

        $data = TempVendorUpdateData::with('vendor')->orderBy('id', 'desc');

        if (!is_null($name)) {
            $data->whereHas('vendor', function ($query) use ($name) {
                $query->where('name', 'ilike', '%' . $name . '%');
            });
        }

        if (!is_null($status)) {
            $data->where('status', $status);
        }

        $data = $data->paginate(10);

        return view('admin.vendor.change_requests', compact('page_heading', 'data'));
    }

    public function change_requests_view(Request $request)
    {
        if (!get_user_permission('profile_change_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $id = $request->id;
        $data = TempVendorUpdateData::with('vendor')->where('id', $id)->first();

        if (is_null($data)) {
            return redirect()->route('admin.vendor.change_requests');
        }

        $page_heading = "Profile Change Requests";
        $changes = [];

        $changes['VendorModel'] = $this->getVendorModelChanges($data);
        $changes['BankdataModel'] = $this->getBankdataModelChanges($data);
        $changes['UserLocations'] = $this->getVendorUserLocationsChanges($data);

        $VendorModel = $changes['VendorModel'];
        $BankdataModel = $changes['BankdataModel'];
        $UserLocations = $changes['UserLocations'];

        return view('admin.vendor.view_changes', compact('page_heading', 'data', 'changes', 'VendorModel', 'BankdataModel', 'UserLocations'));
    }

    public function getVendorModelChanges($data)
    {
        $old = [];
        $new = [];
        $changed_data = $data->data['VendorModel'] ?? [];
        $vendor = $data->data['OldVendorModel'] ?? [];

        if (!empty($changed_data['name']) && $changed_data['name'] != $vendor['name']) {
            $old['name'] = $vendor['name'];
            $new['name'] = $changed_data['name'];
        }
        if (!empty($changed_data['email']) && $changed_data['email'] != $vendor['email']) {
            $old['email'] = $vendor['email'];
            $new['email'] = $changed_data['email'];
        }
        if (!empty($changed_data['dial_code']) && $changed_data['dial_code'] != $vendor['dial_code']) {
            $old['dial_code'] = $vendor['dial_code'];
            $new['dial_code'] = $changed_data['dial_code'];
        }
        if (!empty($changed_data['phone']) && $changed_data['phone'] != $vendor['phone']) {
            $old['phone'] = $vendor['phone'];
            $new['phone'] = $changed_data['phone'];
        }
        if (!empty($changed_data['activity_type_id']) && $changed_data['activity_type_id'] != $vendor['activity_type_id']) {
            $old['activity_type_id'] = $vendor['activity_type_id'];
            $new['activity_type_id'] = $changed_data['activity_type_id'];
        }
        if (!empty($changed_data['commercial_reg_no']) && $changed_data['commercial_reg_no'] != $vendor['commercial_reg_no']) {
            $old['commercial_reg_no'] = $vendor['commercial_reg_no'];
            $new['commercial_reg_no'] = $changed_data['commercial_reg_no'];
        }
        if (!empty($changed_data['address']) && $changed_data['address'] != $vendor['address']) {
            $old['address'] = $vendor['address'];
            $new['address'] = $changed_data['address'];
        }
        if (!empty($changed_data['admin_commission_perc']) && $changed_data['admin_commission_perc'] != $vendor['admin_commission_perc']) {
            $old['admin_commission_perc'] = $vendor['admin_commission_perc'];
            $new['admin_commission_perc'] = $changed_data['admin_commission_perc'];
        }
        if (!empty($changed_data['user_image']) && $changed_data['user_image'] != $vendor['user_image']) {
            $old['user_image'] = $vendor['user_image'];
            $new['user_image'] = $changed_data['user_image'];
        }
        if (!empty($changed_data['banner_image']) && $changed_data['banner_image'] != $vendor['banner_image']) {
            $old['banner_image'] = $vendor['banner_image'];
            $new['banner_image'] = $changed_data['banner_image'];
        }
        if (!empty($changed_data['commercial_license']) && $changed_data['commercial_license'] != $vendor['commercial_license']) {
            $old['commercial_license'] = $vendor['commercial_license'];
            $new['commercial_license'] = $changed_data['commercial_license'];
        }
        if (!empty($changed_data['associated_license']) && $changed_data['associated_license'] != $vendor['associated_license']) {
            $old['associated_license'] = $vendor['associated_license'];
            $new['associated_license'] = $changed_data['associated_license'];
        }
        if (!empty($changed_data['about_me']) && $changed_data['about_me'] != $vendor['about_me']) {
            $old['about_me'] = $vendor['about_me'];
            $new['about_me'] = $changed_data['about_me'];
        }

        return [
            'old' => $old,
            'new' => $new,
        ];
    }

    public function getBankdataModelChanges($data)
    {
        $old = [];
        $new = [];
        $changed_data = $data->data['BankdataModel'] ?? [];
        $bankdata = $data->data['OldBankdataModel'] ?? [];

        if (!empty($changed_data['bank_name']) && $changed_data['bank_name'] != ($bankdata['bank_name'] ?? 'N/A')) {
            $old['bank_name'] = $bankdata['bank_name'] ?? 'N/A';
            $new['bank_name'] = $changed_data['bank_name'];
        }
        if (!empty($changed_data['account_no']) && $changed_data['account_no'] != ($bankdata['account_no'] ?? 'N/A')) {
            $old['account_no'] = $bankdata['account_no'] ?? 'N/A';
            $new['account_no'] = $changed_data['account_no'];
        }
        if (!empty($changed_data['iban_code']) && $changed_data['iban_code'] != ($bankdata['iban_code'] ?? 'N/A')) {
            $old['iban_code'] = $bankdata['iban_code'] ?? 'N/A';
            $new['iban_code'] = $changed_data['iban_code'];
        }

        return [
            'old' => $old,
            'new' => $new,
        ];
    }

    public function getVendorUserLocationsChanges($data)
    {
        $old = [];
        $new = [];
        $changed_data = $data->data['UserLocations'] ?? [];
        $loc = $data->data['OldUserLocations'] ?? [];

        if (!empty($changed_data['lattitude']) && $changed_data['lattitude'] != ($loc['lattitude'] ?? 'N/A')) {
            $old['lattitude'] = $loc['lattitude'] ?? 'N/A';
            $new['lattitude'] = $changed_data['lattitude'];
        }
        if (!empty($changed_data['longitude']) && $changed_data['longitude'] != ($loc['longitude'] ?? 'N/A')) {
            $old['longitude'] = $loc['longitude'] ?? 'N/A';
            $new['longitude'] = $changed_data['longitude'];
        }
        if (!empty($changed_data['location_name']) && $changed_data['location_name'] != ($loc['location_name'] ?? 'N/A')) {
            $old['location_name'] = $loc['location_name'] ?? 'N/A';
            $new['location_name'] = $changed_data['location_name'];
        }

        return [
            'old' => $old,
            'new' => $new,
        ];
    }

    public function change_request_status(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:temp_vendor_update_data,id',
            'status' => 'required|in:1,2',
        ]);


        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors]);
        }

        $data = TempVendorUpdateData::find($request->id);

        if ($data->status != 0) {
            $message = "This request is already processed";
            return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors]);
        }

        DB::beginTransaction();

        try {
            if ($request->status == TempVendorUpdateData::APPROVED) {
                $this->updateVendorModel($data);
            }

            $data->status = $request->status;
            $data->save();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            $message = $th->getMessage();
            return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors]);
        }


        $status = "1";
        $message = "Request processed successfully";

        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    public function updateVendorModel($data)
    {
        $ins = $data->data['VendorModel'] ?? [];

        $ins['updated_at'] = gmdate('Y-m-d H:i:s');
        $user = VendorModel::find($data->user_id);
        $user->update($ins);

        $BankdataModel = $data->data['BankdataModel'] ?? [];
        if (count($BankdataModel) > 0) {
            $bankdata = BankdataModel::where('user_id', $data->user_id)->first() ?? new BankdataModel();
            $bankdata->bank_name = $BankdataModel['bank_name'] ?? $bankdata->bank_name;
            $bankdata->account_no = $BankdataModel['account_no'] ?? $bankdata->account_no;
            $bankdata->iban_code = $BankdataModel['iban_code'] ?? $bankdata->iban_code;
            $bankdata->user_id = $data->user_id;
            $bankdata->save();
        }

        $UserLocations = $data->data['UserLocations'] ?? [];
        if (count($UserLocations) > 0) {
            $loc =  UserLocations::where('user_id', $data->user_id)->first() ?? new UserLocations();
            $loc->user_id = $data->user_id;
            $loc->lattitude = $UserLocations['lattitude'] ?? $loc->lattitude;
            $loc->longitude = $UserLocations['longitude'] ?? $loc->longitude;
            $loc->location_name = $UserLocations['location_name'] ?? $loc->location_name;
            $loc->updated_at = gmdate('Y-m-d H:i:s');
            $loc->save();
        }

        $status = "1";
        $message = "Updated succesfully";

        return ['status' => $status, 'message' => $message];
    }

    public function view_details($id){
        $page_heading = "User Details";
        $data = User::where(['users.id' => $id])
        ->with('bank_details','location_data','vehicle_data','vehicle_data.vehicle_deligate','active_accounts','active_accounts.activity_type','active_accounts.activity_type.account','country','state','city')
        ->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','commercial_license','commercial_reg_no','associated_license','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users','wallet_amount','is_notifiable','my_refereal_code','activity_type_id','is_table_booking_available','verified','business_type_id'])
        ->get()->first();
        return view('admin.vendor.view_details', compact('page_heading', 'data'));
    }
}
