<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankCodetypes;
use App\Models\BankdataModel;
use App\Models\BankModel;
use App\Models\Cities;
use App\Models\Commission;
use App\Models\CountryModel;
use App\Models\IndustryTypes;
use App\Models\States;
use App\Models\VendorDetailsModel;
use App\Models\VendorModel;
use App\Models\BlockUser;
use App\Models\UserReport;
use App\Models\PublicBusinessInfos;
use App\Models\AccountType;
use App\Models\RestaurantTiming;
use App\Models\ActivityType;
use App\Models\WalletHistory;
use Illuminate\Http\Request;
use Validator;
use App\Mail\VendorAccountMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Illuminate\Support\Facades\Http;
use DB;
use Illuminate\Support\Facades\File;
class CommercialCentersController  extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function registerApple()
    {
        $url = 'https://apitest.myfatoorah.com/v2/InitiateSession';
        
        $url ='https://api.myfatoorah.com/v2/RegisterApplePayDomain';
    
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.config('global.fatootah_auth_token'),
            'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
        ];
    
        $body = ['DomainName'=>'tapgo.website'];
    
        try {
            $response = Http::withHeaders($headers)
                ->post($url, $body);
    
            if ($response->successful()) {
                $ret=$response->json();
                //printr($ret);
                if($ret['IsSuccess']){
                    if(isset($ret['Data'])){
                        return $ret['Data']['SessionId']??'';
                    }else{
                        return '';
                    }
                }else{
                    return '';
                }
            } else {
                printr($response->json());
                return '';
            }
        } catch (\Exception $e) {
           // printr($e->getMessage());
            return '';
        }
    }
    
    public function index(Request $request)
    {
        //$this->registerApple();
        if (!get_user_permission('commercial_shop_users', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Dining type";
        $name = $request->name ?? null;
        $activity_id = $request->activity_id ?? null;
        $status = $request->status ?? null;

        $datamain = VendorModel::select('*', 'users.name as name','users.activity_type_id as activity_type_id', 'industry_types.name as industry', 'users.active as active', 'users.id as id', 'users.updated_at as updated_at', 'users.created_at as created_at')
            
            ->with('activityType')
            ->leftjoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
            ->leftjoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
            ->leftjoin('user_account_types','user_account_types.user_id','=','users.id')
            ->where(['users.deleted' => '0','users.role' => '2'])
            //->where("users.activity_type_id", 12)
            ->orderBy('users.id', 'desc');

        // if (!is_null($name)) {
        //     $datamain = $datamain->where('users.name', 'ilike', '%' . $name . '%');
        //    $datamain = $datamain->whereRaw("(users.name ilike '%".$name."%' or users.email ilike '%".$name."%')");
        // }
        if (!is_null($name)) {
            $datamain = $datamain->whereRaw("(users.name ILIKE ? OR users.email ILIKE ?)", ["%{$name}%", "%{$name}%"]);
        }
        
        if (!is_null($activity_id)) {
            $datamain = $datamain->where('users.activity_type_id', $activity_id);
        }
        if (!is_null($status)) {
            $datamain = $datamain->where('users.active', $status);
        }

        $datamain = $datamain->paginate(10);

        $activity_types = ActivityType::where([
            //'account_id' => AccountType::COMMERCIAL_CENTER,
            'deleted' => '0',
            //'id'         => 12
        ])->orderBy('name', 'asc')->get();


        return view('admin.commercial_centers.list', compact('page_heading', 'datamain', 'activity_types'));
    }
    
    public function wallet_history($id=0){
        $page_heading = "Wallet History";
        $user = VendorModel::find($id);
        
        $wallet_history = WalletHistory::where(['user_id'=>$id])->orderBy('id','desc')->paginate(20);
        
        return view('admin.commercial_centers.wallet_history', compact('page_heading', 'user', 'wallet_history','id'));
    }
    
    public function wallet_top_up(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';
        $validator = Validator::make($request->all(), [
            'pay_type' => 'required',
            'amount' => 'required'

            // 'last_name' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $request->id;
            $pay_type = $request->pay_type;
            $amount  = $request->amount;
            
            $w_data = [
                'user_id' => $user_id,
                'wallet_amount' => $amount,
                'pay_type' => ($pay_type=='credit')?'credited':'debited',
                'description' => ($pay_type=='credit')?'Amount credited from admin':'Amount debited by admin',
            ];
            if (wallet_history($w_data)) {
                $users = VendorModel::find($user_id);
                if($pay_type=='credit'){
                    $users->wallet_amount = $users->wallet_amount + $amount;
                }else{
                    $users->wallet_amount = $users->wallet_amount - $amount;
                }
                $users->save();
                $status = "1";
                $message = "Wallet top up successfully completed";
            }
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('commercial_shop_users', 'c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Dining type";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        $states = [];
        $cities = [];
        $about_me = '';
        $countries = CountryModel::where('active', 1)->where('deleted', 0)->orderBy('name', 'asc')->get();
        $industry = IndustryTypes::where(['deleted' => 0])->get();
        $accountTypes = AccountType::where(['deleted' => 0])->get();
        $activityTypes = ActivityType::where(['deleted' => 0])
            //->where("id", 12)
            ->get();

        $banks = BankModel::get();
        $banks_codes = BankCodetypes::get();
        $business_infos = PublicBusinessInfos::where(['deleted' => 0, 'active' => 1])->get();
        return view("admin.commercial_centers.create", compact('page_heading', 'industry', 'activityTypes', 'accountTypes', 'id', 'name', 'dial_code', 'active', 'prefix', 'countries', 'states', 'cities', 'banks', 'banks_codes', 'business_infos'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function createSupplier($op_array,$edit=0)
    {
        $client = new Client();
        if($edit==1){
            if(config('global.payment_gatway_mode')=='test'){
                $url = 'https://apitest.myfatoorah.com/v2/EditSupplier';
            }else{
                $url = 'https://api.myfatoorah.com/v2/EditSupplier';
            }
        }else{
            if(config('global.payment_gatway_mode')=='test'){
                $url = 'https://apitest.myfatoorah.com/v2/CreateSupplier';
            }else{
                $url = 'https://api.myfatoorah.com/v2/CreateSupplier';
            }
        }
        if(config('global.payment_gatway_mode')=='test'){
            $headers = [
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token_test'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24'
            ];
        }else{
            $headers = [
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24'
            ];
        }
    
        $options = [
                'json' => array_column($op_array, 'contents', 'name'),
                'headers' => $headers
            ];
    
        try {
            $response = $client->post($url, $options);
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            //printr($e->getMessage());
            return $e->getMessage();
        }
    }
    
    public function uploadSupplierDocument( $postFields) {
        if(config('global.payment_gatway_mode')=='test'){
            $apiURL = 'https://apitest.myfatoorah.com';
            $apiKey =config('global.fatootah_auth_token_test');
        }else{
            $apiURL = 'https://api.myfatoorah.com';
            $apiKey =config('global.fatootah_auth_token');
        }
        $json = $this->callAPI("$apiURL/v2/UploadSupplierDocument", $apiKey, $postFields, 'PUT');
        //printr($json);
        if(isset($json->Message))
            return $json->Message;
        else
            return '';
    }
    public function callAPI($endpointURL, $apiKey, $postFields = [], $requestType = 'POST') {

        $curl = curl_init($endpointURL);
        curl_setopt_array($curl, array(
            CURLOPT_CUSTOMREQUEST  => $requestType,
            CURLOPT_POSTFIELDS     => json_encode($postFields),
            CURLOPT_HTTPHEADER     => array("Authorization: Bearer $apiKey", 'Content-Type: application/json'),
            CURLOPT_RETURNTRANSFER => true,
        ));
    
        $response = curl_exec($curl);
        $curlErr  = curl_error($curl);
    
        if ($curlErr) {
            //Curl is not working in your server
            //die("Curl Error: $curlErr");
            return $curlErr;
        }
    
        $error = $this->handleError($response);
        if ($error) {
            //die("Error: $error");
            return $error;
        }
    
        return json_decode($response);
    }
    public function handleError($response) {

        $json = json_decode($response);
        if (isset($json->IsSuccess) && $json->IsSuccess == true) {
            return null;
        }
    
        //Check for the errors
        if (isset($json->ValidationErrors) || isset($json->FieldsErrors)) {
            $errorsObj = isset($json->ValidationErrors) ? $json->ValidationErrors : $json->FieldsErrors;
            $blogDatas = array_column($errorsObj, 'Error', 'Name');
    
            $error = implode(', ', array_map(function ($k, $v) {
                        return "$k: $v";
                    }, array_keys($blogDatas), array_values($blogDatas)));
        } else if (isset($json->Data->ErrorMessage)) {
            $error = $json->Data->ErrorMessage;
        }
    
        if (empty($error)) {
            $error = (isset($json->Message)) ? $json->Message : (!empty($response) ? $response : 'API key or API URL is not correct');
        }
    
        return $error;
    }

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
        $rules = [
            'name' => 'required',
            //'teller_id' => 'required',
            'phone' => 'required',
            'instagram_link' => 'required',
            'email' => 'required|email',
           /* 'commissions.*' => 'required',*/

            // 'last_name' => 'required',
        ];
        if (!empty($request->password)) {
            $rules['confirm_password'] ='required';
        }
        $validator = Validator::make($request->all(), $rules);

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
                        'teller_id' => $request->teller_id,
                        'email' => $lemail,
                        'dial_code' => $request->dial_code,
                        'phone' => $request->phone,
                        'role' => '2', //customer
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'user_name' => $request->name,
                        'user_type_id' => 1,
                        'activity_type_id' => $request->activity_type_id,
                        'commercial_reg_no' => $request->commercial_reg_no,
                        'address' => $request->address,
                        //'admin_commission_perc' => $request->admin_commission_perc,
                        'about_me' => $request->about_me,
                        'country_id' => $request->country_id,
                        'instagram_link' =>$request->instagram_link,
                    //    'state_id' => $request->state_id,
                    //    'city_id' => $request->city_id,
                        'is_admin' => $is_admin,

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
                        $mailpassword = $request->password;
                    }

                    if ($request->file("commercial_license")) {
                        $response = image_upload($request, 'company', 'commercial_license');
                        if ($response['status']) {
                            $ins['commercial_license'] = $response['link'];
                        }
                    }
                    if ($request->file("iban_certificate")) {
                        $response = image_upload($request, 'company', 'iban_certificate');
                        if ($response['status']) {
                            $ins['iban_certificate'] = $response['link'];
                        }
                    }
                    
                    if ($request->file("passport")) {
                        $response = image_upload($request, 'company', 'passport');
                        if ($response['status']) {
                            $ins['passport'] = $response['link'];
                        }
                    }
                    if ($request->file("proff_of_business")) {
                        $response = image_upload($request, 'company', 'proff_of_business');
                        if ($response['status']) {
                            $ins['proff_of_business'] = $response['link'];
                        }
                    }
                    
                    
                    if ($request->file("emirates_id")) {
                        $response = image_upload($request, 'company', 'emirates_id');
                        if ($response['status']) {
                            $ins['emirates_id'] = $response['link'];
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

                   /* if ($request->file("associated_license")) {
                        $response = image_upload($request, 'company', 'associated_license');
                        if ($response['status']) {
                            $ins['associated_license'] = $response['link'];
                        }
                    }*/
                    
                    $old_iban_code = '';
                    $userid=0;
                    if ($request->id != "") {
                        $continue = 1;
                        $user = VendorModel::find($request->id);
                        if($user->teller_id !=''){
                            $op_array = [
                                        ['name' => 'SupplierCode', 'contents' => $user->teller_id],
                                        ['name' => 'SupplierName', 'contents' => $ins['name']],
                                        ['name' => 'Mobile', 'contents' => $ins['dial_code'].$ins['phone']],
                                        ['name' => 'Email', 'contents' => $ins['email']],
                                        ['name' => 'BankAccount', 'contents' => $request->account_no],
                                        ['name' => 'Iban', 'contents' => $request->iban_code],
                                        ['name' => 'IsActive', 'contents' => 'true'],
                                        ['name' => 'BusinessName', 'contents' => $ins['name']]
                                    ];
                                $supier = $this->createSupplier($op_array,$edit=1);
                                if(isset($supier['IsSuccess'])){
                                    if(isset($supier['Data'])){
                                        $us = VendorModel::find($user->id);
                                        $us->teller_id = $supier['Data']['SupplierCode']??'';
                                        $us->save();
                                    }else{
                                        $status = "7";
                                       $message = "Suplier Updation in  MyFatoorah Failed ".$supier;
                                       $continue = 0;
                                    }
                                }else{
                                    $status = "7";
                                    $continue = 0;
                                    $message = "Suplier Updation in  MyFatoorah Failed ".$supier;
                                }
                        }else{
                            $op_array = [
                                        ['name' => 'SupplierName', 'contents' => $ins['name']],
                                        ['name' => 'Mobile', 'contents' => $ins['dial_code'].$ins['phone']],
                                        ['name' => 'Email', 'contents' => $ins['email']],
                                        ['name' => 'BankAccount', 'contents' => $request->account_no],
                                        ['name' => 'Iban', 'contents' => $request->iban_code],
                                        ['name' => 'IsActive', 'contents' => 'true'],
                                        ['name' => 'BusinessName', 'contents' => $ins['name']]
                                    ];
                                $supier = $this->createSupplier($op_array);
                                if(isset($supier['IsSuccess']) && $supier['IsSuccess']==true){
                                    if(isset($supier['Data'])){
                                        $ins['teller_id']=$supier['Data']['SupplierCode']??'';
                                    }else{
                                        $continue = 0;
                                        $status = "7";
                                       $message = "Suplier Updation in  MyFatoorah Failed ".$supier;
                                    }
                                }else{
                                    $continue = 0;
                                    $status = "7";
                                    $message = "Suplier Updation in  MyFatoorah Failed ".$supier;
                                    
                                }
                                
                        }
                        
                        if($continue==1){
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
                                $old_iban_code = $bankdata->iban_code;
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
                            $restaurantTimings = RestaurantTiming::where('vendor_id', $request->id)->first();
                            if (!$restaurantTimings) {
                                $restaurantTimings = new RestaurantTiming();
                                $restaurantTimings->vendor_id = $request->id;
                            }
                            $restaurantTimings->monday_open = $request->monday_open;
                            $restaurantTimings->monday_close = $request->monday_close;
                            $restaurantTimings->tuesday_open = $request->tuesday_open;
                            $restaurantTimings->tuesday_close = $request->tuesday_close;
                            $restaurantTimings->wednesday_open = $request->wednesday_open;
                            $restaurantTimings->wednesday_close = $request->wednesday_close;
                            $restaurantTimings->thursday_open = $request->thursday_open;
                            $restaurantTimings->thursday_close = $request->thursday_close;
                            $restaurantTimings->friday_open = $request->friday_open;
                            $restaurantTimings->friday_close = $request->friday_close;
                            $restaurantTimings->saturday_open = $request->saturday_open;
                            $restaurantTimings->saturday_close = $request->saturday_close;
                            $restaurantTimings->sunday_open = $request->sunday_open;
                            $restaurantTimings->sunday_close = $request->sunday_close;
                            $restaurantTimings->save();
    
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
                            /*$commissionIds = [];
    
                            foreach ($request->commissions as $index=>$commissionData) {
                                // If commission has an id, it means it is an existing commission to update
    
                                    $commission = Commission::where("id", $index)->where("vendor_id", $request->id)->first();
                                    if ($commission) {
                                        // Update existing commission
                                        $commission->amount_from = $commissionData['commission_from'];
                                        $commission->amount_to = $commissionData['commission_to'];
                                        $commission->commission_type = $commissionData['commission_type'];
                                        $commission->commission_value = $commissionData['commission_value'];
                                        $commission->save();
                                        $commissionIds[] = $commission->id;
                                    } else {
                                        // If no id, it means it's a new commission to create
                                        $commission = Commission::create([
                                            'vendor_id' => $request->id,
                                            'amount_from' => $commissionData['commission_from'],
                                            'amount_to' => $commissionData['commission_to'],
                                            'commission_type' => $commissionData['commission_type'],
                                            'commission_value' => $commissionData['commission_value'],
                                        ]);
                                        $commissionIds[] = $commission->id;
                                    }
                            }
    
                            // Optionally remove commissions that were removed in the form
    
                           Commission::where('vendor_id', $request->id)
                                ->whereNotIn('id', $commissionIds)
                                ->delete();*/
    
                            $status = "1";
                            $message = "Commercial Center updated succesfully";
                            
                            $userid = $user->id;
                        }
                        
                    } else {
                        $op_array = [
                                        ['name' => 'SupplierName', 'contents' => $ins['name']],
                                        ['name' => 'Mobile', 'contents' => $ins['dial_code'].$ins['phone']],
                                        ['name' => 'Email', 'contents' => $ins['email']],
                                        ['name' => 'BankAccount', 'contents' => $request->account_no],
                                        ['name' => 'Iban', 'contents' => $request->iban_code],
                                        ['name' => 'IsActive', 'contents' => 'true'],
                                        ['name' => 'BusinessName', 'contents' => $ins['name']]
                                    ];
                        $supier = $this->createSupplier($op_array);
                        if(isset($supier['IsSuccess']) && $supier['IsSuccess']==true){
                            if(isset($supier['Data'])){
                                $ins['created_at'] = gmdate('Y-m-d H:i:s');
                                $ins['teller_id']=$supier['Data']['SupplierCode']??'';
                                $vendor = VendorModel::create($ins);
                                $userid = $vendor->id;
                                Mail::to($vendor->email)->send(new VendorAccountMail($vendor, $mailpassword));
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
                                
                                /*if ($request->has('commissions')) {
                                    foreach ($request->commissions as $commission) {
                                        Commission::create([
                                            'vendor_id' => $userid,
                                            'amount_from' => $commission['commission_from'],
                                            'amount_to' => $commission['commission_to'],
                                            'commission_type' => $commission['commission_type'],
                                            'commission_value' => $commission['commission_value'],
                                        ]);
                                    }
                                }*/
                                exec("php " . base_path() . "/artisan update:firebase_node " . $userid . " > /dev/null 2>&1 & ");
                                $status = "1";
                                $message = "Commercial Center added successfully";
                                
                                
                            }else{
                                $status = "7";
                               $message = "Suplier Updation in  MyFatoorah Failed.";
                            }
                        }else{
                            $status = "7";
                            $message = "Suplier Updation in  MyFatoorah Failed ".$supier;
                        }
                        
                        
                    }
                    
                    
                    if($userid){
                        $vendor =VendorModel::find($userid);
                        if($vendor->teller_id > 0 && config('global.payment_gatway_mode')!='test'){
                            if($vendor->passport != ''){
                                $file     = 'https://tapgo.website/storage/company/'.$vendor->passport; //file url
                                

                                $contents = file_get_contents($file); //read file using upload form or any way you like
                                
                                $fileName  = basename($file);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $mediaType = $finfo->buffer($contents);
                                //$mediaType = mime_content_type($file);
                                $buffer    = base64_encode($contents);
                                
                                
                                $postFields = [
                                    //Fill required data
                                    'FileUpload'   => [
                                        'FileName'  => $fileName,
                                        'MediaType' => $mediaType,
                                        'Buffer'    => $buffer
                                    ],
                                    'FileType'     => 5, //check FileType values in documentationFileType
                                    'SupplierCode' => $vendor->teller_id,
                                ];
                                
                                //Call endpoint
                                $link = $this->uploadSupplierDocument($postFields);
                            }
                        }
                        if($vendor->iban_certificate != ''){
                                $file     = 'https://tapgo.website/storage/company/'.$vendor->iban_certificate; //file url
                                $contents = file_get_contents($file); //read file using upload form or any way you like
                                
                                $fileName  = basename($file);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $mediaType = $finfo->buffer($contents);
                                //$mediaType = mime_content_type($file);
                                $buffer    = base64_encode($contents);
                                
                                
                                $postFields = [
                                    //Fill required data
                                    'FileUpload'   => [
                                        'FileName'  => $fileName,
                                        'MediaType' => $mediaType,
                                        'Buffer'    => $buffer
                                    ],
                                    'FileType'     => 21, //check FileType values in documentationFileType
                                    'SupplierCode' => $vendor->teller_id,
                                ];
                                
                                //Call endpoint
                                $link = $this->uploadSupplierDocument($postFields);
                        }
                        
                        if($vendor->emirates_id != ''){
                                $file     = 'https://tapgo.website/storage/company/'.$vendor->emirates_id; //file url
                                $contents = file_get_contents($file); //read file using upload form or any way you like
                                
                                $fileName  = basename($file);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $mediaType = $finfo->buffer($contents);
                                //$mediaType = mime_content_type($file);
                                $buffer    = base64_encode($contents);
                                
                                
                                $postFields = [
                                    //Fill required data
                                    'FileUpload'   => [
                                        'FileName'  => $fileName,
                                        'MediaType' => $mediaType,
                                        'Buffer'    => $buffer
                                    ],
                                    'FileType'     => 1, //check FileType values in documentationFileType
                                    'SupplierCode' => $vendor->teller_id,
                                ];
                                
                                //Call endpoint
                                $link = $this->uploadSupplierDocument($postFields);
                        }
                        if($vendor->commercial_license != ''){
                                $file     = 'https://tapgo.website/storage/company/'.$vendor->commercial_license; //file url
                                $contents = file_get_contents($file); //read file using upload form or any way you like
                                
                                $fileName  = basename($file);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $mediaType = $finfo->buffer($contents);
                                //$mediaType = mime_content_type($file);
                                $buffer    = base64_encode($contents);
                                
                                
                                $postFields = [
                                    //Fill required data
                                    'FileUpload'   => [
                                        'FileName'  => $fileName,
                                        'MediaType' => $mediaType,
                                        'Buffer'    => $buffer
                                    ],
                                    'FileType'     => 2, //check FileType values in documentationFileType
                                    'SupplierCode' => $vendor->teller_id,
                                ];
                                
                                //Call endpoint
                                $link = $this->uploadSupplierDocument($postFields);
                        }
                        if($vendor->proff_of_business != ''){
                                $file     = 'https://tapgo.website/storage/company/'.$vendor->proff_of_business; //file url
                                $contents = file_get_contents($file); //read file using upload form or any way you like
                                
                                $fileName  = basename($file);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $mediaType = $finfo->buffer($contents);
                                //$mediaType = mime_content_type($file);
                                $buffer    = base64_encode($contents);
                                
                                
                                $postFields = [
                                    //Fill required data
                                    'FileUpload'   => [
                                        'FileName'  => $fileName,
                                        'MediaType' => $mediaType,
                                        'Buffer'    => $buffer
                                    ],
                                    'FileType'     => 7, //check FileType values in documentationFileType
                                    'SupplierCode' => $vendor->teller_id,
                                ];
                                
                                //Call endpoint
                                $link = $this->uploadSupplierDocument($postFields);
                        }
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
        if (!get_user_permission('commercial_shop_users', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Edit Dining type ";
        $datamain = VendorModel::find($id);
        //printr($datamain->user_image); exit;
        if (!$datamain) {
            abort(404);
        }
        $datamain->vendordatils = VendorDetailsModel::where('user_id', $id)->first();
        $datamain->timings = RestaurantTiming::where('vendor_id', $id)->first();
        

        // $datamain->bankdetails = BankdataModel::where('user_id', $id)->first();

        $countries = CountryModel::where('active', 1)->where('deleted', 0)->orderBy('name', 'asc')->get();
        $industry = IndustryTypes::where(['deleted' => 0])->get();
        $banks = BankModel::get();
        $banks_codes = BankCodetypes::get();
        $user_image = asset($datamain->user_image);
        $states = States::where(['deleted' => 0, 'active' => 1, 'country_id' => $datamain->country_id])->orderBy('name', 'asc')->get();
        $accountTypes = AccountType::where(['deleted' => 0])->get();

        $datamain->bankdetails = BankdataModel::where('user_id', $id)->first();
        $cities = Cities::where(['deleted' => 0, 'active' => 1, 'state_id' => $datamain->state_id])->orderBy('name', 'asc')->get();
        $business_infos = PublicBusinessInfos::where(['deleted' => 0, 'active' => 1])->get();
        $activityTypes = ActivityType::where(['deleted' => 0])->get();
        
        if ($datamain) {
            $location = \App\Models\UserLocations::where('user_id', $id)->first();
            return view("admin.commercial_centers.create", compact('page_heading', 'datamain', 'activityTypes', 'accountTypes', 'id', 'countries', 'states', 'cities', 'user_image', 'industry', 'banks', 'banks_codes', 'business_infos', 'location'));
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
        if (VendorModel::where('id', $request->id)->update(['active' => $request->status,'user_access_token'=>''])) {
            $status = "1";
            $msg = "Successfully activated";
            if (!$request->status) {
                $msg = "Successfully deactivated";
                $sessionIds = DB::table('user_sessions')->where('user_id', $request->id)->pluck('session_id');

                foreach ($sessionIds as $sid) {
                    $path = storage_path("framework/sessions/{$sid}");
                    if (File::exists($path)) {
                        File::delete($path);
                    }
                }
            
                // Optionally, delete entries from user_sessions table
                DB::table('user_sessions')->where('user_id', $request->id)->delete();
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
            // $datatb->deleted = 1;
            // $datatb->active = 0;
            // $datatb->save();
            $datatb->delete();
            $status = "1";
            $message = "Commercial Center removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }

    public function isAdmin(Request $request){
        $status = "0";
        $message = "";
        if (VendorModel::where('id', $request->id)->update(['is_admin' => $request->status])) {
            $status = "1";
            $msg = "Successfully updated";
            if (!$request->status) {
                $msg = "Successfully updated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function commisssion_list($id=''){
        $page_heading = "Commission List";
        $list = Commission::where(['vendor_id'=>$id])->orderBy('id','desc')->paginate(100);
        return view('admin.commercial_centers.commssion_list', compact('page_heading', 'list','id'));
    }

    public function commisssion_create($store_id='',$id=''){
        $page_heading = "Commission Create";
        $amount_from ='';
        $amount_to   = '';
        $commission_type = '';
        $commission_value ='';
        $restorent_commission_type = '';
        $restorent_commission_value = '';
        $gateway_commission_percentage = '';
        $gateway_commission_type = '';
        $gateway_extra_amount = '';

        if($id){
            $data = Commission::find($id);
            $page_heading = "Commission Edit";
            $amount_from =$data->amount_from;
            $amount_to   = $data->amount_to;
            $commission_type = $data->commission_type;
            $commission_value =$data->commission_value;
            $restorent_commission_type = $data->restorent_commission_type;
            $restorent_commission_value = $data->restorent_commission_value;
            $gateway_commission_percentage = $data->gateway_commission_percentage;
            $gateway_commission_type = $data->gateway_commission_type;
            $gateway_extra_amount = $data->gateway_extra_amount;
        }

        return view('admin.commercial_centers.commssion_create', compact('page_heading', 'id','store_id','amount_from','gateway_extra_amount','gateway_commission_type','amount_to','commission_type','commission_value','restorent_commission_type','restorent_commission_value','gateway_commission_percentage',));
    }

    public function store_commission(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = url('admin/commercial_centers/commisssion_list/'.$request->vendor_id);

        $validator = Validator::make($request->all(), [
            'amount_from' => 'required',
            'amount_to' => 'required',
            'vendor_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $id = $request->id;
            $check_exist = Commission::where(['vendor_id'=>$request->vendor_id])->where('amount_from','<=',$request->amount_from)->where('amount_to','>=',$request->amount_from)->where('id','!=',$id)->get();
            if($check_exist->count() > 0){
                $status = 3;
                $message = "Amount between already added";
            }else{
                if($id){
                    $data = Commission::find($id);
                    
                    $amount_from =$data->amount_from;
                    $amount_to   = $data->amount_to;
                    $commission_type = $data->commission_type;
                    $commission_value =$data->commission_value;
                    $restorent_commission_type = $data->restorent_commission_type;
                    $restorent_commission_value = $data->restorent_commission_value;
                    $gateway_commission_percentage = $data->gateway_commission_percentage;
                }else{
                    $data = new Commission();
                    $data->created_at = gmdate('Y-m-d H:i:s');
                }
                $data->vendor_id = $request->vendor_id;
                $data->amount_from = $request->amount_from;
                $data->amount_to = $request->amount_to;
                $data->commission_type = $request->commission_type;

                $data->commission_value = $request->commission_value;
                $data->restorent_commission_type = $request->restorent_commission_type;
                $data->restorent_commission_value = $request->restorent_commission_value;
                $data->gateway_commission_percentage = $request->gateway_commission_percentage;
                $data->gateway_commission_type = $request->gateway_commission_type;
                $data->gateway_extra_amount = $request->gateway_extra_amount;
                $data->updated_at = gmdate('Y-m-d H:i:s');
                $data->save();
                $message = ($request->id !='')?'Updated successfully':'Saved successfully';
                $status = "1";
            }

        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors,'redirect'=>$redirectUrl]);
    }

    public function delete_commission($id){
        Commission::where(['id'=>$id])->delete();
        echo json_encode(['status' => '1', 'message' => 'deleted successfully', 'o_data' => []]);
    }

}
