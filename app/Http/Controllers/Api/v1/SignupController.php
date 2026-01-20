<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\UserVehicle;
use App\Models\VendorModel;
use Illuminate\Http\Request;
use App\Models\BankdataModel;
use App\Models\UserLocations;
use App\Models\SettingsModel;
use App\Models\Cities;
use Illuminate\Support\Facades\DB;
use App\Models\AccountNotification;
use App\Http\Requests\Registration\AddBankRequest;
use App\Http\Requests\Registration\AddLocationRequest;
use App\Http\Requests\Registration\CreateAccountRequest;
use App\Http\Requests\Registration\DeliveryPartnerRequest;
use App\Http\Requests\Registration\AddBankAndCompanyRequest;
use App\Http\Requests\Registration\AddVehicleDetailsRequest;
use App\Models\UserAccountTypes;
use App\Models\CountryModel;

class SignupController extends BaseController
{
    function createAccount(CreateAccountRequest $request){
        $data = $request->validated();
        if($request->user_type_id == 3){
            $check = VendorModel::where(['email'=>strtolower($request->email)])->get()->count();
            if($check > 0){
                $message = "Email id already alloted";
                return $this->errorResponse(['email'=>'Email id Already alloted'],$message,'422');

            }
        }else{
            $check = VendorModel::where(['email'=>strtolower($request->email)])->get();

            if($check->count() > 0){
                $data_check = BankdataModel::where(['user_id'=>$check->first()->id])->get();
                //echo $check->first()->id; exit;
                if($data_check->count() > 0){
                    $loc_check = UserLocations::where(['user_id'=>$check->first()->id])->get();
                    if($loc_check->count() > 0){
                        $message = "Email id already alloted";
                        return $this->errorResponse(['email'=>'Email id Already alloted'],$message,'422');
                    }else{
                        VendorModel::where(['email'=>strtolower($request->email)])->delete();
                    }
                    //exit;
                }else{
                    VendorModel::where(['email'=>strtolower($request->email)])->delete();
                }

            }
        }
        $refered_by = [];
        if($request->referal_code != ''){
            $check2 = VendorModel::where(['my_refereal_code'=>$request->referal_code])->get();
            if($check2->count() == 0){
                $message = "Invalid Referral Code";
                return $this->errorResponse(['referal_code'=>'Invalid Referral Code'],$message,'422');
            }else{
                $refered_by = $check2->first();
            }
        }
        $data['password'] = bcrypt(($request->password != '')?$request->password:'LiveSocial');
        if ($request->file("user_image")) {
            $response = image_upload($request, 'users', 'user_image');
            if ($response['status']) {
                $data['user_image'] = $response['link'];
            }
        }
        $data['residence_no'] = $request->residence_no;
        $data['nationality']  = $request->nationality;
        $data['login_type']   = $request->login_type??'normal';
        $data['email']  = strtolower($request->email);
        $data['city_id'] = $request->city_id??0;
        $data['refered_by'] = $refered_by->id??0;
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        if($request->business_type_id == 2){
            $data['user_type_id'] = 3;
        }
        $user = VendorModel::create($data);

        //user types ins
        if($request->business_type_id == 2){
            //individaul registration
            $user_account_type = new UserAccountTypes();
            $user_account_type->user_id =$user->id;
            $user_account_type->account_type_id =3;
            $user_account_type->activity_type_id =$request->activity_type_id??7;
            $user_account_type->created_at = gmdate('Y-m-d H:i:s');
            $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
            $user_account_type->save();
        }
        $user_account_type = new UserAccountTypes();
        $user_account_type->user_id =$user->id;
        $user_account_type->account_type_id =$request->user_type_id;
        $user_account_type->activity_type_id =$request->activity_type_id??0;
        $user_account_type->created_at = gmdate('Y-m-d H:i:s');
        $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
        $user_account_type->save();


        $token = $user->createToken('Personal Access Token')->plainTextToken;
        $user = VendorModel::find($user->id);
        if($user->user_type_id == 3){
            $user->active = 1;
            $user->save();
        }
        $userNode = VendorModel::find($user->id);
        $userNode->user_access_token = $token;
        $userNode->my_refereal_code = 'LM'.$user->id;
        $userNode->save();
        $user = convert_all_elements_to_string($user);
        $user->user_id = (string)$user->id;
        if (config('global.server_mode') == 'local') {
            \Artisan::call('update:firebase_node ' . $user->id);
        } else {
            exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan referal_point:set " . $user->id . " > /dev/null 2>&1 & ");
        }
        if($user->user_type_id != 3){
        $name = $userNode->name;
        $mailbody = view('emai_templates.registration_mail', compact( 'name'))->render();
        send_email($userNode->email,"Welcome to The Livemarket",$mailbody);
        }
        if($user->user_type_id == 3){
            $name = $userNode->name;
            $mailbody = view('emai_templates.registration_mail_individual', compact( 'name'))->render();
            send_email($userNode->email,"Welcome to The Livemarket",$mailbody);
        }
        try {
           $this->sendEmailAndNotifyAdmin($user);
        } catch (\Throwable $th) {
            info($th->getMessage());
        }

        return $this->successResponse(['user'=>convert_all_elements_to_string($user->toArray()), 'token'=>$token],'Account Created Successfully');
    }

    public function sendEmailAndNotifyAdmin($user)
    {
        $to = 'livemarketapp@gmail.com';
        $subject = 'New User Registration';
        $admin_name = 'Admin';
        $user_name = $user->name;
        $url = url('admin/pending/registrations');

        $mailbody = view('emai_templates.new_user', compact('admin_name', 'user_name', 'url'));
        send_email($to, $subject, $mailbody);

        AccountNotification::create([
            'user_id' => $user->id,
            'title' => 'New User Registration',
            'message' => $user->name . ' just joined Livemarket.',
            'type' => 1
        ]);
    }

    function addBankDetails(AddBankRequest $request){
        $bankData = $request->validated();
        $bank = BankdataModel::updateOrCreate(['user_id'=>$request->user_id],$bankData);
        $bank = convert_all_elements_to_string($bank->toArray());
        return $this->successResponse($bank,'Bank Details Added Successfully');
    }

    function addLocation(AddLocationRequest $request){
        $locationData = $request->validated();
        $location = UserLocations::updateOrCreate(['user_id'=>$request->user_id],$locationData);
        if($request->city_id){
            $city_data = Cities::find($request->city_id);
            if($city_data){
                $userNode = VendorModel::find($request->user_id);
                $userNode->city_id = $city_data->id;
                $userNode->country_id = $city_data->country_id??$request->country_id;
                $userNode->state_id = $city_data->state_id;
                $userNode->save();
            }
        }
        return $this->successResponse($location,'Location Added Successfully');

    }

    function addBankAndCompany(AddBankAndCompanyRequest $request){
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
         $check = BankdataModel::where(['user_id'=>$request->user_id])->get();
         if($check->count() > 0){
             $bankinsert =   BankdataModel::find($check->first()->id);
         }else{
            $bankinsert =  new BankdataModel();
         }
         $bankinsert->account_no = $request->account_no;
         $bankinsert->bank_name = $request->bank_name;
         $bankinsert->iban_code = $request->iban_code??0;
         $bankinsert->user_id   = $request->user_id;
         $bankinsert->save();
        DB::transaction(function () use ($bank,$company, $request) {
            VendorModel::where('id', '=', $request->user_id)->first()->update($company);
        });
        $res = [
            'bank' => $bank,
            'company' => $company
        ];
        return $this->successResponse($res,'Company & Bank Details Added Successfully');
    }

    function createDevliveryPartner(DeliveryPartnerRequest $request){
        $data = $request->validated();
        if ($request->file("user_image")) {
            $response = image_upload($request, 'users', 'user_image');
            if ($response['status']) {
                $data['user_image'] = $response['link'];
            }
        }
        $refered_by = [];
        if($request->referal_code != ''){
            $check2 = VendorModel::where(['my_refereal_code'=>$request->referal_code])->get();
            if($check2->count() == 0){
                $message = "Invalid Referral Code";
                return $this->errorResponse(['referal_code'=>'Invalid Referral Code'],$message,'422');
            }else{
                $refered_by = $check2->first();
            }
        }

        $country_data = CountryModel::where('prefix', $request->country_code)->first();

        
        $data['password'] = bcrypt(($request->password != '')?$request->password:'LiveSocial');
        $data['login_type']   = $request->login_type??'normal';
        $data['email']  = strtolower($request->email);
        $data['city_id'] = $request->city_id??0;
        $data['refered_by'] = $refered_by->id??0;
        $data['activity_type_id'] = $request->activity_type_id??8;
        $data['nationality'] = $country_data ? $country_data->id : 0;
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $user = VendorModel::create($data);

        //user types ins
        $user_account_type = new UserAccountTypes();
        $user_account_type->user_id =$user->id;
        $user_account_type->account_type_id =$request->user_type_id;
        $user_account_type->activity_type_id =$request->activity_type_id??8;
        $user_account_type->created_at = gmdate('Y-m-d H:i:s');
        $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
        $user_account_type->save();

        $token = $user->createToken('Personal Access Token')->plainTextToken;

        $userNode = VendorModel::find($user->id);
        $userNode->my_refereal_code = 'LM'.$user->id;
        $userNode->save();
        exec("php " . base_path() . "/artisan referal_point:set " . $user->id . " > /dev/null 2>&1 & ");

        return $this->successResponse(['user'=>convert_all_elements_to_string($user->toArray()), 'token'=>$token],'Delivery Partner Created Successfully');
    }

    function addVehicleDetails(AddVehicleDetailsRequest $request){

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
            $us=VendorModel::find($request->user_id);
            $us->user_type_id = DRIVER_USER_TYPE_ID;
            $us->activity_type_id =8;
            $us->verified = 0;
            $us->save();

            //user types ins
            $user_account_type = new UserAccountTypes();
            $user_account_type->user_id =$request->user_id;
            $user_account_type->account_type_id =DRIVER_USER_TYPE_ID;
            $user_account_type->activity_type_id =8;
            $user_account_type->created_at = gmdate('Y-m-d H:i:s');
            $user_account_type->updated_at = gmdate('Y-m-d H:i:s');
            $user_account_type->save();
        }
        if(isset($data['upgrade_to_driver'])){
            unset($data['upgrade_to_driver']);
        }
        UserVehicle::updateOrCreate(['user_id'=>$request->user_id],$data);
        return $this->successResponse($data,'Vehicle Details Added Successfully');
    }


}
