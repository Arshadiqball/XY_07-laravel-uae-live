<?php

namespace App\Http\Controllers\Api\v2;

use App\Models\UserVehicle;
use App\Models\VendorModel;
use Illuminate\Http\Request;
use App\Models\BankdataModel;
use App\Models\UserLocations;
use App\Models\SettingsModel;
use App\Models\Cities;
use Illuminate\Support\Facades\DB;
use App\Models\AccountNotification;
// use App\Http\Requests\Registration\AddBankRequest;
// use App\Http\Requests\Registration\AddLocationRequest;
use App\Http\Requests\Registration\CreateAccountRequest;
use App\Http\Requests\Registration\DeliveryPartnerRequest;
// use App\Http\Requests\Registration\AddBankAndCompanyRequest;
// use App\Http\Requests\Registration\AddVehicleDetailsRequest;
use App\Models\UserAccountTypes;
use App\Models\CountryModel;

use App\Models\TempBankDetails;
use App\Models\TempUserVehicles;
use App\Models\TempUserLocations;
use App\Models\TempUser;
use App\Models\TempUserAccountTypes;
use App\Http\Controllers\Api\v1\BaseController;

use App\Http\Requests\Registration\AddTempBankRequest;
use App\Http\Requests\Registration\AddTempLocationRequest;
use App\Http\Requests\Registration\AddTempVehicleDetailsRequest;
use App\Http\Requests\Registration\AddTempBankAndCompanyRequest;
use Aws\Rekognition\RekognitionClient;


use Validator;

class SignupController extends BaseController
{
    function createAccount(CreateAccountRequest $request){
        $data = $request->validated();
        if($request->user_type_id == 3){
            $check = VendorModel::where(['email'=>strtolower($request->email)])->get()->count();
            if($check > 0){
                $message = __('messages.email_already_alloted');
                return $this->errorResponse(['email'=>__('messages.email_already_alloted')],$message,'422');

            }
            TempUser::where(['email'=>strtolower($request->email)])->delete();

        }
        else{
            $check = VendorModel::where(['email'=>strtolower($request->email)])->get();
            
            TempUser::where(['email'=>strtolower($request->email)])->delete();

            if($check->count() > 0){
                $data_check = BankdataModel::where(['user_id'=>$check->first()->id])->get();
                //echo $check->first()->id; exit;
                if($data_check->count() > 0){
                    $loc_check = UserLocations::where(['user_id'=>$check->first()->id])->get();
                    if($loc_check->count() > 0){
                        $message = __('messages.email_already_alloted');
                        return $this->errorResponse(['email'=>__('messages.email_already_alloted')],$message,'422');
                    }else{
                        VendorModel::where(['email'=>strtolower($request->email)])->delete();
                    }
                    //exit;
                }else{
                    VendorModel::where(['email'=>strtolower($request->email)])->delete();
                }

            }
        }
        $check_phone = VendorModel::where(['dial_code'=>$request->dial_code,'phone'=>$request->phone])->get()->count();
        if($check_phone > 0){
            $message  = __('messages.phone_already_alloted');
            return $this->errorResponse(['phone'=>$message],$message,'422');
        }
        $refered_by = [];
        if($request->referal_code != ''){
            $check2 = VendorModel::where(['my_refereal_code'=>$request->referal_code])->get();
            if($check2->count() == 0){
                $message = __('messages.invalid_ref_code')."";
                return $this->errorResponse(['referal_code'=>$message],$message,'422');
            }else{
                $refered_by = $check2->first();
            }
        }
        if ($request->file("user_image")) {
            $response = image_upload($request, 'users', 'user_image');
            if ($response['status']) {
                $data['user_image'] = $response['link'];
            }
        }
        $data['password'] = bcrypt(($request->password != '')?$request->password:'LiveSocial');
        if ($request->file("user_image")) {
            $response = image_upload($request, 'users', 'user_image');
            if ($response['status']) {
                $data['user_image'] = $response['link'];
            }
        }
        
        $data['name'] = $request->name;
        $data['dial_code']  = $request->dial_code;
        $data['phone']  = $request->phone;
        $data['user_device_type']  = $request->user_device_type;
        $data['user_device_token']  = $request->user_device_token;
        
        $data['residence_no'] = $request->residence_no??$request->residencyNo;
        $data['nationality']  = $request->nationality;
        $data['login_type']   = $request->login_type??'normal';
        $data['email']  = strtolower($request->email);
        $data['city_id'] = $request->city_id??0;
        $data['refered_by'] = $refered_by->id??0;
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $data['business_type_id'] = $request->business_type_id;
        if($request->business_type_id == 2){
            $data['user_type_id'] = 3;
        }
        $user = TempUser::create($data);

        //user types ins
        if($request->business_type_id == 2){
            //individaul registration
            $user_account_type = new TempUserAccountTypes();
            $user_account_type->temp_user_id =$user->id;
            $user_account_type->account_type_id = 3;
            $user_account_type->activity_type_id =$request->activity_type_id ?? 7;
            $user_account_type->created_at = gmdate('Y-m-d H:i:s');
            $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
            $user_account_type->save();
        }
        $user_account_type = new TempUserAccountTypes();
        $user_account_type->temp_user_id = $user->id;
        $user_account_type->account_type_id = $request->user_type_id;
        $user_account_type->activity_type_id = $request->activity_type_id ?? 0;
        $user_account_type->created_at = gmdate('Y-m-d H:i:s');
        $user_account_type->updated_at = gmdate('Y-m-d H:i:s'); 
        $user_account_type->save();


        $token = $user->createToken('Personal Access Token')->plainTextToken;
        $user = TempUser::find($user->id);
        if($user->user_type_id == 3){
            $user->active = 1;
            $user->save();
        }
        $userNode = TempUser::find($user->id);
        $userNode->user_access_token = $token;
        $userNode->my_refereal_code = 'LM'.$user->id;
        $userNode->save();
        $user = convert_all_elements_to_string($user);
        $user->temp_user_id = (string)$user->id;

        // if (config('global.server_mode') == 'local') {
        //     \Artisan::call('update:firebase_node ' . $user->id);
        // } else {
        //     exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
        //     exec("php " . base_path() . "/artisan referal_point:set " . $user->id . " > /dev/null 2>&1 & ");
        // }
        // if($user->user_type_id != 3){
        //     $name = $userNode->name;
        //     $mailbody = view('emai_templates.registration_mail', compact( 'name'))->render();
        //     send_email($userNode->email,"Welcome to The Livemarket",$mailbody);
        // }
        // if($user->user_type_id == 3){
        //     $name = $userNode->name;
        //     $mailbody = view('emai_templates.registration_mail_individual', compact( 'name'))->render();
        //     send_email($userNode->email,"Welcome to The Livemarket",$mailbody);
        // }

        // try {
        //    $this->sendEmailAndNotifyAdmin($user);
        // } catch (\Throwable $th) {
        //     info($th->getMessage());
        // }

        return $this->successResponse(['user'=>convert_all_elements_to_string($user->toArray()), 'token'=>$token],'Account Created Successfully');
    }

    function addBankDetails(AddTempBankRequest $request){
        $bankData = $request->validated();
        $bank = TempBankDetails::updateOrCreate(['temp_user_id'=>$request->temp_user_id],$bankData);
        $bank = convert_all_elements_to_string($bank->toArray());
        return $this->successResponse($bank,__('messages.bank_added_successfully'));
    }
    function addLocation(AddTempLocationRequest $request){
        $locationData = $request->validated();
        $location = TempUserLocations::updateOrCreate(['temp_user_id'=>$request->temp_user_id],$locationData);
        if($request->city_id){
            $city_data = Cities::find($request->city_id);
            if($city_data){
                $userNode = TempUser::find($request->temp_user_id);
                $userNode->city_id = $city_data->id;
                $userNode->country_id = $city_data->country_id??$request->country_id;
                $userNode->state_id = $city_data->state_id;
                $userNode->save();
            }
        }
        return $this->successResponse($location,'Location Added Successfully');

    }

    function addBankAndCompany(AddTempBankAndCompanyRequest $request){

        $data = $request->validated();
        $bank= $request->only(['user_id','account_no','bank_name','iban_code']);
        $company = $request->only(['commercial_license', 'commercial_reg_no','associated_license']);

        if ($request->file("commercial_license")) {
            $response = image_upload($request, 'company', 'commercial_license');
            if ($response['status']) {
                $company['commercial_license'] = $response['link'];
            }
            
        }

        if ($request->file("associated_license")) {
            $response = image_upload($request, 'company', 'associated_license');
            if ($response['status']) {
                $company['associated_license'] = $response['link'];
            }
        }
        $check = TempBankDetails::where(['temp_user_id'=>$request->temp_user_id])->get();
        if($check->count() > 0){
            $bankinsert =   TempBankDetails::find($check->first()->id);
        }else{
            $bankinsert =  new TempBankDetails();
        }

        $bankinsert->account_no = $request->account_no;
        $bankinsert->bank_name = $request->bank_name;
        $bankinsert->iban_code = $request->iban_code??0;
        $bankinsert->temp_user_id   = $request->temp_user_id;
        $bankinsert->save();
        DB::transaction(function () use ($bank,$company, $request) {
            TempUser::where('id', '=', $request->temp_user_id)->first()->update($company);
        });

        $res = [
            'bank' => $bank,
            'company' => $company
        ];
        return $this->successResponse($res,__('messages.company_bank_added_successfully'));
    }
    private function DetectHuman($imagePath1){
        try{
            $rekognition = new RekognitionClient([
                'version' => 'latest',
                'region'  => config('services.aws.region'),
                'credentials' => [
                    'key'    => config('services.aws.key'),
                    'secret' => config('services.aws.secret'),
                ],
            ]);
    
            // Detect humans in the image
            $result = $rekognition->detectLabels([
                'Image' => [
                    'Bytes' => file_get_contents($imagePath1),
                ],
                'MinConfidence' => 95, // Adjust as needed
            ]);
            
            // Check if 'Person' label is present
            $containsPerson = false;
            foreach ($result['Labels'] as $label) {
                if ($label['Name'] == 'Person') {
                    $containsPerson = true;
                    break;
                }
            }
            return $containsPerson;
        } catch (\Exception $e) {
            //printr($e->getMessage());
            return false;
        }
        // Handle the result
        // if ($containsPerson) {
        //     return response()->json(['message' => 'Image contains humans']);
        // } else {
        //     return response()->json(['message' => 'No humans detected']);
        // }
    }
    function createDevliveryPartner(DeliveryPartnerRequest $request){
        $data = $request->validated();
        if ($request->file("user_image")) {
            $response = image_upload($request, 'users', 'user_image');
            if ($response['status']) {
                $data['user_image'] = $response['link'];
                $re=$this->DetectHuman(get_uploaded_image_url($response['link'],'user_image_upload_dir'));
                if(!$re){
                    $message = "Image does not contains human face";
                    return $this->errorResponse(['referal_code'=>$message],$message,'422');
                }
                
            }
        }
        $refered_by = [];
        if($request->referal_code != ''){
            $check2 = VendorModel::where(['my_refereal_code'=>$request->referal_code])->get();
            if($check2->count() == 0){
                $message = __('messages.invalid_ref_code');
                return $this->errorResponse(['referal_code'=>$message],$message,'422');
            }else{
                $refered_by = $check2->first();
            }
        }
        
        $check_phone = VendorModel::where(['dial_code'=>$request->dial_code,'phone'=>$request->phone])->get()->count();
        if($check_phone > 0){
            $message  = __('messages.phone_already_alloted');
            return $this->errorResponse(['phone'=>$message],$message,'422');
        }

        $country_data = CountryModel::where('prefix', $request->country_code)->first();

        $data['name'] = $request->name ?? "";
        $data['dial_code']  = $request->dial_code ?? 0;
        $data['phone']  = $request->phone ?? 0;
        $data['res_dial_code']  = $request->res_dial_code ?? 0;
        $data['res_phone']  = $request->res_phone ?? 0;
        $data['user_device_type']  = $request->user_device_type ?? "";
        $data['user_device_token']  = $request->user_device_token ?? "";
        
        $data['password'] = bcrypt(($request->password != '')?$request->password:'LiveSocial');
        $data['login_type']   = $request->login_type??'normal';
        $data['email']  = strtolower($request->email);
        $data['city_id'] = $request->city_id??0;
        $data['refered_by'] = $refered_by->id??0;
        $data['activity_type_id'] = $request->activity_type_id??8;
        $data['nationality'] = $country_data ? $country_data->id : 0;
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $data['dob']=$request->dob;
        $user = TempUser::create($data);

        //user types ins
        $user_account_type = new TempUserAccountTypes();
        $user_account_type->temp_user_id = $user->id;
        $user_account_type->account_type_id =$request->user_type_id;
        $user_account_type->activity_type_id =$request->activity_type_id??8;
        $user_account_type->created_at = gmdate('Y-m-d H:i:s');
        $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
        $user_account_type->save();

        $token = $user->createToken('Personal Access Token')->plainTextToken;

        $userNode = TempUser::find($user->id);
        $userNode->my_refereal_code = 'LM'.$user->id;
        $userNode->save();
        // exec("php " . base_path() . "/artisan referal_point:set " . $user->id . " > /dev/null 2>&1 & ");

        return $this->successResponse(['user'=>convert_all_elements_to_string($user->toArray()), 'token'=>$token],__('messages.delivery_partner_created_successfully'));
    }

    function addVehicleDetails(AddTempVehicleDetailsRequest $request){

        $data = $request->validated();
        if ($request->file("vehicle_front")) {
            $response = image_upload($request, 'vehicle', 'vehicle_front');
            if ($response['status']) {
                $data['vehicle_front'] = $response['link'];
            }
        }

        if ($request->file("vehicle_back")) {
            $response = image_upload($request, 'vehicle', 'vehicle_back');
            if ($response['status']) {
                $data['vehicle_back'] = $response['link'];
            }
        }

        if ($request->file("vehicle_registration")) {
            $response = image_upload($request, 'vehicle', 'vehicle_registration');
            if ($response['status']) {
                $data['vehicle_registration'] = $response['link'];
            }
        }

        if ($request->file("driving_license")) {
            $response = image_upload($request, 'vehicle', 'driving_license');
            if ($response['status']) {
                $data['driving_license'] = $response['link'];
            }
        }
        if($request->upgrade_to_driver==1){
            $us=TempUser::find($request->temp_user_id);
            $us->user_type_id = DRIVER_USER_TYPE_ID;
            $us->activity_type_id =8;
            $us->verified = 0;
            $us->save();

            //user types ins
            $user_account_type = new TempUserAccountTypes();
            $user_account_type->temp_user_id =$request->temp_user_id;
            $user_account_type->account_type_id =DRIVER_USER_TYPE_ID;
            $user_account_type->activity_type_id =8;
            $user_account_type->created_at = gmdate('Y-m-d H:i:s');
            $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
            $user_account_type->save();
        }
        if(isset($data['upgrade_to_driver'])){
            unset($data['upgrade_to_driver']);
        }
        TempUserVehicles::updateOrCreate(['temp_user_id'=>$request->temp_user_id],$data);
        return $this->successResponse($data,__('messages.vehicle_details_added_successfully'));
    }

    function userRegisterConfirm(Request $request){

        $validator = Validator::make($request->all(), [
            'temp_user_id' => 'required'
        ]);
  
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        }
        else{

            $temp_user_data = TempUser::where(['id'=>$request->temp_user_id])->first();

            if( $temp_user_data ) {

                // $temp_user_data =  $temp_user_data ->first();

                $user_id = 0;

                $existed_user_count = VendorModel::where(['email'=>strtolower($temp_user_data->email)])->get()->count();
                
                if($existed_user_count == 0) {

                    try {
                        DB::beginTransaction();
    
                        $user_account_data = new VendorModel();
    
                        $user_account_data->password = $temp_user_data->password;
                        $user_account_data->user_image = $temp_user_data->user_image;
    
                        $user_account_data->residence_no = $temp_user_data->residence_no;
                        $user_account_data->nationality = $temp_user_data->nationality;
                        $user_account_data->login_type = $temp_user_data->login_type;
                        $user_account_data->email = $temp_user_data->email;
                        $user_account_data->city_id = $temp_user_data->city_id;
                        $user_account_data->refered_by = $temp_user_data->refered_by;
                        $user_account_data->created_at = gmdate('Y-m-d H:i:s');
                        $user_account_data->updated_at = gmdate('Y-m-d H:i:s');
                        $user_account_data->dob = $temp_user_data->dob;
                        $user_account_data->res_dial_code = $temp_user_data->res_dial_code;
                        $user_account_data->res_phone = $temp_user_data->res_phone;
                        $user_account_data->business_type_id = $temp_user_data->business_type_id;
    
                        $user_account_data->my_refereal_code = $temp_user_data->my_refereal_code;
    
                        $user_account_data->user_type_id = $temp_user_data->user_type_id;
                        if($temp_user_data->user_type_id == 3){
                            $user_account_data->active = 1;
                        }
                        $user_account_data->activity_type_id = $temp_user_data->activity_type_id;
    
    
                        $user_account_data->commercial_license = $temp_user_data->commercial_license;
                        $user_account_data->associated_license = $temp_user_data->associated_license;
                        $user_account_data->commercial_reg_no = $temp_user_data->commercial_reg_no;
    
                        $user_account_data->city_id = $temp_user_data->city_id;
                        $user_account_data->country_id = $temp_user_data->country_id;
                        $user_account_data->state_id = $temp_user_data->state_id;
                        $user_account_data->phone = $temp_user_data->phone;
                        
                        $user_account_data->dial_code	 = $temp_user_data->dial_code	;
                        $user_account_data->name	 = $temp_user_data->name;
                        $user_account_data->phone	 = $temp_user_data->phone	;
                        $user_account_data->user_device_type	 = $temp_user_data->user_device_type;
                        $user_account_data->user_device_token	 = $temp_user_data->user_device_token;
    
    
                    
    
                        $user_account_data->save();
    
                        $user_id = $user_account_data->id;
    
    
                        $user_account_types = $temp_user_data->active_accounts;
    
                        foreach($user_account_types as $user_account_type_row) {
    
                            $user_account_type = new UserAccountTypes();
                            $user_account_type->user_id = $user_account_data->id;
                            $user_account_type->account_type_id = $user_account_type_row->account_type_id;
                            $user_account_type->activity_type_id = $user_account_type_row->activity_type_id;
                            $user_account_type->created_at = gmdate('Y-m-d H:i:s');
                            $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
                            
                            $user_account_type->save();
                            
    
                        }
    
    
                        $temp_bank_data = $temp_user_data->bank_data;
    
                        if( $temp_bank_data ) {
    
                            $bankDetails =  new BankdataModel();
    
                            $bankDetails->bank_name = $temp_bank_data->bank_name;
                            $bankDetails->company_account = $temp_bank_data->company_account;
                            $bankDetails->code_type = $temp_bank_data->code_type;
                            $bankDetails->account_no = $temp_bank_data->account_no;
                            $bankDetails->branch_code = $temp_bank_data->branch_code;
                            $bankDetails->branch_name = $temp_bank_data->branch_name;
                            $bankDetails->iban_code   = $temp_bank_data->iban_code;
                            $bankDetails->bank_statement_doc = $temp_bank_data->bank_statement_doc;
                            $bankDetails->credit_card_sta_doc = $temp_bank_data->credit_card_sta_doc;
                            $bankDetails->country = $temp_bank_data->country;
                            $bankDetails->user_id = $user_account_data->id;
                            $bankDetails->created_at = gmdate('Y-m-d H:i:s');
                            $bankDetails->updated_at = gmdate('Y-m-d H:i:s');
                            $bankDetails->credit_card_sta_doc = $temp_bank_data->credit_card_sta_doc;
                            
                            $bankDetails->save();
                        }
    
                        $temp_user_location_data = $temp_user_data->user_location;
    
                        if( $temp_user_location_data ) {
                            
                            $locationDetails = new UserLocations();
    
                            $locationDetails->user_id = $user_account_data->id;
                            $locationDetails->lattitude = $temp_user_location_data->lattitude;
                            $locationDetails->longitude = $temp_user_location_data->longitude;
                            $locationDetails->location_name = $temp_user_location_data->location_name;
                            $locationDetails->created_at = gmdate('Y-m-d H:i:s');
                            $locationDetails->updated_at = gmdate('Y-m-d H:i:s');
                            
                            $locationDetails->save();
    
                        }
    
    
                        $temp_user_vehicle_data = $temp_user_data->vehicle;
    
                        if( $temp_user_vehicle_data ) {
                            $userVehicleData = new UserVehicle();
    
                            $userVehicleData->user_id = $user_account_data->id;
                            $userVehicleData->vehicle_type = $temp_user_vehicle_data->vehicle_type;
                            $userVehicleData->vehicle_front = $temp_user_vehicle_data->vehicle_front;
                            $userVehicleData->vehicle_back = $temp_user_vehicle_data->vehicle_back;
                            $userVehicleData->vehicle_registration = $temp_user_vehicle_data->vehicle_registration;
                            $userVehicleData->driving_license = $temp_user_vehicle_data->driving_license;
                            
                            $userVehicleData->save();
                            
                        }
    
    
    
                        
                        
                        if($user_account_data->user_type_id != 3){
                            $user_type_id = $user_account_data->user_type_id;
                            $name = $user_account_data->name;
                            $mailbody = view('emai_templates.registration_mail', compact( 'name','user_type_id'))->render();
                            send_email($user_account_data->email,"Welcome to The Livemarket",$mailbody);
                        }
                        if($user_account_data->user_type_id == 3){
                            $name = $user_account_data->name;
                            $mailbody = view('emai_templates.registration_mail_individual', compact( 'name'))->render();
                            send_email($user_account_data->email,"Welcome to The Livemarket",$mailbody);
                        }
    
                        $token = $user_account_data->createToken('Personal Access Token')->plainTextToken;
                        $user_account_data->user_access_token = $token;
    
                        $user_account_data->save();
    
                        DB::commit();
    
                        TempUser::find($request->temp_user_id)->delete();
                        /* Transaction successful. */
                        
                        if (config('global.server_mode') == 'local') {
                            \Artisan::call('update:firebase_node ' . $user_id);
                        } else {
                            exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
                            //exec("php " . base_path() . "/artisan referal_point:set " . $user_id . " > /dev/null 2>&1 & ");
                        }
                        
                        if($user_account_data->user_type_id == 6){
                            //driver tga regsitration
                            exec("php " . base_path() . "/artisan create:driver " . $user_id . " > /dev/null 2>&1 & ");
                        }
                    }
                    catch(\Exception $e){    
                        DB::rollback();
                        return response()->json(['status' => 0, 'error' => [], 'message' => "Error registering user"], 200);
                    } 

                    $user_data = VendorModel::where(["id" => $user_id])->first();
                    try {
                        $this->sendEmailAndNotifyAdmin($user_data);
                        exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
                    } catch (\Throwable $th) {
                        info($th->getMessage());
                    }

                    return $this->successResponse(['user'=>convert_all_elements_to_string($user_data->toArray()), 'token'=>$token],'Account Created Successfully');
                }
                else {
                    $message = __('messages.email_already_alloted');
                    return $this->errorResponse(['email'=>$message],$message,'422');

                }

               

            }
            else {
                $status = "0";
                $message = "Unable to find the registered user";
                $errors = [];
            }

        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message], 200);


    }
    

}