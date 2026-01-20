<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankCodetypes;
use App\Models\BankdataModel;
use App\Models\BankModel;
use App\Models\Cities;
use App\Models\CountryModel;
use App\Models\IndustryTypes;
use App\Models\States;
use App\Models\VendorDetailsModel;
use App\Models\VendorModel;
use App\Models\BlockUser;
use App\Models\UserReport;
use App\Models\PublicBusinessInfos;
use App\Models\AccountType;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use Validator;

class WholeSellersController   extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!get_user_permission('wholesale_users', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "WholeSellers";
        $name = $request->name ?? null;
        $activity_id = $request->activity_id ?? null;
        $status = $request->status ?? null;

        $datamain = VendorModel::select('*', 'users.name as name', 'industry_types.name as industry', 'users.active as active', 'users.id as id', 'users.updated_at as updated_at', 'users.created_at as user_created_at')
            ->where(['user_type_id' => AccountType::WHOLE_SELLERS, 'users.deleted' => '0'])
            //->with('vendordata')
            ->leftjoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
            ->leftjoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
            ->orderBy('users.id', 'desc');

        if (!is_null($name)) {
            //$datamain = $datamain->where('users.name', 'ilike', '%' . $name . '%');
            $datamain = $datamain->whereRaw("(users.name ilike '%".$name."%' or users.email ilike '%".$name."%')");
        }
        if (!is_null($activity_id)) {
            $datamain = $datamain->where('users.activity_type_id', $activity_id);
        }
        if (!is_null($status)) {
            $datamain = $datamain->where('users.active', $status);
        }

        $datamain = $datamain->paginate(10);

        $activity_types = ActivityType::where([
            'account_id' => AccountType::WHOLE_SELLERS,
            'deleted' => '0'
        ])->orderBy('name', 'asc')->get();

        return view('admin.wholeSellers.list', compact('page_heading', 'datamain', 'activity_types'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('wholesale_users', 'c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "WholeSellers";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        $states = [];
        $cities = [];
        $countries = CountryModel::orderBy('name', 'asc')->get();
        $industry = IndustryTypes::where(['deleted' => 0])->get();
        $accountTypes = AccountType::where(['deleted' => 0])->get();
        $activityTypes = ActivityType::where(['deleted' => 0, 'account_id' => AccountType::WHOLE_SELLERS])->get();
        $banks = BankModel::get();
        $banks_codes = BankCodetypes::get();
        $business_infos = PublicBusinessInfos::where(['deleted' => 0, 'active' => 1])->get();
        return view("admin.wholeSellers.create", compact('page_heading', 'industry', 'accountTypes', 'activityTypes', 'id', 'name', 'dial_code', 'active', 'prefix', 'countries', 'states', 'cities', 'banks', 'banks_codes', 'business_infos'));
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
        $is_admin = 0;
        if($request->has('is_admin')){
            $is_admin = 1;
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'phone' => 'required',
            'email' => 'required|email',
            'country_id' => 'required',
            'state_id' => 'required',
            'city_id' => 'required',

            // 'last_name' => 'required',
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

            $lemail = strtolower($request->email);
            $luser_name = strtolower($request->user_name);
            $check_user_name_exist = VendorModel::whereRaw("LOWER(user_name) = '$luser_name'")->where('id', '!=', $request->id)->get()->toArray();
            if ($check_user_name_exist) {
                $status = "0";
                $message = "Username should be unique";
                $errors['user_name'] = "Already exist";
                echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
                die();
            }

            $check_exist = VendorModel::whereRaw("LOWER(email) = '$lemail'")->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $check_exist_phone = VendorModel::where('phone', $request->phone)->where('id', '!=', $request->id)->get()->toArray();
                if (empty($check_exist_phone)) {

                    $ins = [
                        'name' => $request->name,
                        'email' => $request->email,
                        'dial_code' => $request->dial_code,
                        'phone' => $request->phone,
                        'role' => '2', //customer
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'user_name' => $request->name,
                        'user_type_id' => 5,
                        'activity_type_id' => $request->activity_type_id,
                        'commercial_reg_no' => $request->commercial_reg_no,
                        'address' => $request->address,
                        'admin_commission_perc' => $request->admin_commission_perc,
                        'about_me' => $request->about_me,
                        'country_id' => $request->country_id,
                        'state_id' => $request->state_id,
                        'city_id' => $request->city_id,

                    ];

                    $lat = "";
                    $long = "";
                    $location_name = $request->txt_location;
                    if ($request->location) {
                        $location = explode(",", $request->location);
                        $lat = $location[0];
                        $long = $location[1];
                    }

                    if ($request->password) {
                        $ins['password'] = bcrypt($request->password);
                    }

                    if ($request->file("commercial_license")) {
                        $response = image_upload($request, 'company', 'commercial_license');
                        if ($response['status']) {
                            $ins['commercial_license'] = $response['link'];
                        }
                    }

                    if ($request->file("associated_license")) {
                        $response = image_upload($request, 'company', 'associated_license');
                        if ($response['status']) {
                            $ins['associated_license'] = $response['link'];
                        }
                    }
                    if ($request->file("store_logo")) {
                        $response = image_upload($request, 'users', 'store_logo');
                        if ($response['status']) {
                            $ins['user_image'] = $response['link'];
                        }
                    }
                    if ($request->file("banner_image")) {
                        $response = image_upload($request, 'users', 'banner_image');
                        if ($response['status']) {
                            $ins['banner_image'] = $response['link'];
                        }
                    }

                    if ($request->id != "") {
                        unset($ins['activity_type_id']);
                        $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                        $user = VendorModel::find($request->id);
                        $user->update($ins);

                        $vendordata = VendorDetailsModel::where('user_id', $request->id)->first();
                        if (empty($vendordata->id)) {
                            $vendordatils = new VendorDetailsModel();
                            $vendordatils->user_id = $request->id;
                        } else {
                            $vendordatils = VendorDetailsModel::find($vendordata->id);
                        }
                        $bankdata = BankdataModel::where('user_id', $request->id)->first();
                        if ($bankdata) {
                            $bankdata->bank_name = $request->bank_name;
                            $bankdata->account_no = $request->account_no;
                            $bankdata->iban_code = $request->iban_code;
                            $bankdata->save();
                        } else {
                            $bankdata = new BankdataModel();
                            $bankdata->bank_name = $request->bank_name;
                            $bankdata->account_no = $request->account_no;
                            $bankdata->iban_code = $request->iban_code;
                            $bankdata->user_id = $request->id;
                            $bankdata->save();
                        }

                        $loc = \App\Models\UserLocations::where('user_id', $request->id)->first();
                        if (!$loc) {
                            $loc = new \App\Models\UserLocations();
                            $loc->user_id = $request->id;
                        }
                        $loc->lattitude = $lat;
                        $loc->longitude = $long;
                        $loc->location_name = $location_name;
                        $loc->updated_at = gmdate('Y-m-d H:i:s');
                        $loc->save();

                        $status = "1";
                        $message = "WholeSeller updated succesfully";
                    } else {
                        $ins['created_at'] = gmdate('Y-m-d H:i:s');
                        $userid = VendorModel::create($ins)->id;

                        $loc = new \App\Models\UserLocations();
                        $loc->user_id = $userid;
                        $loc->lattitude = $lat;
                        $loc->longitude = $long;
                        $loc->location_name = $location_name;
                        $loc->created_at = gmdate('Y-m-d H:i:s');
                        $loc->save();


                        $vendordatils = new VendorDetailsModel();
                        $vendordatils->user_id = $userid;
                        $vendordatils->updated_at = gmdate('Y-m-d H:i:s');

                        $bankdata = new BankdataModel();
                        $bankdata->bank_name = $request->bank_name;
                        $bankdata->account_no = $request->account_no;
                        $bankdata->iban_code = $request->iban_code;
                        $bankdata->user_id = $userid;
                        $bankdata->save();

                        $status = "1";
                        $message = "WholeSeller added successfully";
                    }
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
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!get_user_permission('wholesale_users', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Edit WholeSeller";
        $datamain = VendorModel::find($id);
        if (!$datamain) {
            abort(404);
        }
        $datamain->vendordatils = VendorDetailsModel::where('user_id', $id)->first();
        // $datamain->bankdetails = BankdataModel::where('user_id', $id)->first();

        $countries = CountryModel::orderBy('name', 'asc')->get();
        $industry = IndustryTypes::where(['deleted' => 0])->get();
        $banks = BankModel::get();
        $banks_codes = BankCodetypes::get();
        $user_image = asset($datamain->user_image);
        $states = States::where(['deleted' => 0, 'active' => 1, 'country_id' => $datamain->country_id])->orderBy('name', 'asc')->get();
        $accountTypes = AccountType::where(['deleted' => 0])->get();
        $activityTypes = ActivityType::where(['deleted' => 0, 'account_id' => AccountType::WHOLE_SELLERS])->get();

        $datamain->bankdetails = BankdataModel::where('user_id', $id)->first();
        $cities = Cities::where(['deleted' => 0, 'active' => 1, 'state_id' => $datamain->state_id])->orderBy('name', 'asc')->get();
        $business_infos = PublicBusinessInfos::where(['deleted' => 0, 'active' => 1])->get();

        if ($datamain) {
            $location = \App\Models\UserLocations::where('user_id', $id)->first();
            return view("admin.wholeSellers.create", compact('page_heading', 'datamain', 'accountTypes', 'activityTypes', 'id', 'countries', 'states', 'cities', 'user_image', 'industry', 'banks', 'banks_codes', 'business_infos', 'location'));
        } else {
            abort(404);
        }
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
        if (VendorModel::where('id', $request->id)->update(['verified' => $request->status])) {
            $status = "1";
            $msg = "Successfully verified";
            if (!$request->status) {
                $msg = "Successfully updated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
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
            $message = "WholeSeller removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }


    public function all(Request $request)
    {
        if (!get_user_permission('all_users', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "All Users";
        $name = $request->name ?? null;
        $account_id = $request->account_id ?? null;
        $activity_id = $request->activity_id ?? null;
        $status = $request->status ?? null;

        $datamain = VendorModel::select('*', 'users.name as name', 'industry_types.name as industry', 'users.active as active', 'users.id as id', 'users.updated_at as updated_at', 'account_type.name as account_name', 'users.updated_at as updated_at', 'users.created_at as user_created_at')
            ->whereIn('user_type_id', ['1', '2', '3', '4', '5', '6'])->where(['users.deleted' => '0'])
            ->join('account_type', 'account_type.id', '=', 'users.user_type_id')
            ->leftjoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
            ->leftjoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
            ->orderBy('users.id', 'desc');

        if (!is_null($name)) {
            //$datamain = $datamain->where('users.name', 'ilike', '%' . $name . '%');
            $datamain = $datamain->whereRaw("(users.name ilike '%".$name."%' or users.email ilike '%".$name."%')");
        }
        if (!is_null($account_id)) {
            $datamain = $datamain->where('users.user_type_id', $account_id);
        }
        if (!is_null($activity_id)) {
            $datamain = $datamain->where('users.activity_type_id', $activity_id);
        }
        if (!is_null($status)) {
            $datamain = $datamain->where('users.active', $status);
        }

        $datamain = $datamain->paginate(10);
        
        //printr($datamain->toArray());

        $account_types = AccountType::where([
            'deleted' => '0'
        ])->orderBy('name', 'asc')->get();

        $activity_types = ActivityType::where([
            'deleted' => '0'
        ])->orderBy('name', 'asc')->get();

        return view('admin.users.list', compact('page_heading', 'datamain', 'account_types', 'activity_types'));
    }

    public function findUser(Request $request){
        $activity_types = ActivityType::where([
            'deleted' => '0'
        ])->where('account_id',$request->account_id)->orderBy('name', 'asc')->get();
        $html = view('admin.users.activity_option',compact('activity_types'))->render();
        return response()->json(['html' => $html],200);
    }

    public function getStateList(Request $request){
        $states = States::select('id', 'name')->where('country_id',$request->country_id)->orderby('name', 'asc')->get();
        $html = view('admin.users.state_option',compact('states'))->render();
        return response()->json(['html' => $html],200);
    }

    public function getCityList(Request $request){
        $cities = Cities::select('id', 'name')->where('state_id',$request->state_id)->orderby('name', 'asc')->get();
        $html = view('admin.users.city_option',compact('cities'))->render();
        return response()->json(['html' => $html],200);
    }
}
