<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignInRequest;
use App\Models\User;
use App\Models\CartFood;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Validator,DB;
use App\Classes\MCart;
use App\Models\OrderModel;
use App\Models\ServiceRequest;
use App\Models\WholeSaleRequests;
use App\Models\ReservationBooking;
use App\Models\UserDeligateServices;
class AuthController extends BaseController
{
    function signIn(SignInRequest $request)
    {
        $data = $request->validated();
        $credentials = $request->only('email', 'password');
        $user = User::whereEmail(strtolower($data['email']))->first();
        if(!is_null($user) && auth()->attempt($credentials)){
            if($user->active == 1){
                if($request->user_device_token){
                    $old_users = User::where(['user_device_token'=>$request->user_device_token])->get();
                    User::where(['user_device_token'=>$request->user_device_token])->update(['user_device_token'=>'']);
                    foreach($old_users as $olduser){
                        exec("php " . base_path() . "/artisan update:firebase_node " . $olduser->id . " > /dev/null 2>&1 & ");
                    }
                    
                    $ud = User::find($user->id);
                    $ud->user_device_token = $request->user_device_token;
                    $ud->user_device_type = $request->user_device_type;
                    $ud->save();
                    //$user->update(['user_device_token' => $request->user_device_token,
                    //    'user_device_type' => $request->user_device_type]);
                }
                //$token = $user->createToken($user->id.$user->name.$user->email);
                $response = ['user' => $user, 'token' => uniqid().time(),'currency_code'=>config('global.default_currency_code')];
                $userNode = User::find($user->id);
                $userNode->user_access_token = $response['token'];
                if( $user->user_type_id == SERIVICE_PROVIDER_USER_TYPE_ID ){
                    $new_order = ServiceRequest::Where(['store_id'=>$user->id,'status'=>config('global.service_status_pending')])->get()->count();
                    $in_process = ServiceRequest::Where(['store_id'=>$user->id])->whereIn('status',[1,2,3,4])->get()->count();
                    if($in_process > 0 || $new_order > 0){
                        $userNode->hide_profile = 1;
                    }else{
                        $userNode->hide_profile = 0;
                    }
                }else{
                    $userNode->hide_profile = 0;
                }
                $userNode->save();
                $response=convert_all_elements_to_string($response);
                Auth::logoutOtherDevices($request->password);
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('update:firebase_node ' . $user->id);
                } else { 
                    exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
                }
                
                $cartObj = new MCart();
                $cartObj->user_id = $user->id;
                $cartObj->device_cart_id = $request->device_cart_id;
                $cartObj->combine_cart($user->id,$request->device_cart_id);
                
                //food cart
                CartFood::where(['user_id'=>$user->id])->delete();
                CartFood::where(['device_cart_id' => $request->device_cart_id])->update([
                    'user_id' => $user->id
                ]);
        
                return $this->SuccessResponse($response, 'Login Successful');
            }else{
                return $this->ErrorResponse(['msg'=>__('messages.account_not_activated')], __('messages.account_not_activated'));
            }
        }else{
            return $this->ErrorResponse(['msg'=>__('messages.invalid_credintials')], __('messages.login_faild'));
        }
    }
    public function logout(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'access_token' => 'required',
            ]
        );

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'error' => (object) $errors,
                'oData' => (object)[]
            ], 200);
        }
        $user = User::where(['user_access_token' => $request->access_token])->first();
        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => __('messages.account_loged_in_another_device'),
                'oData' => (object)[],
                'errors' => (object) [],
            ]);
            exit;
        } else {
            $user_id=$user->id;
            $in_process = 0;
            if( $user->user_type_id == COMERCIAL_CENTER_USER_TYPE_ID  || $user->user_type_id == INDIVIDUAL_USER_TYPE_ID){
                    
                $in_process = OrderModel::Where(['store_id'=>$user_id])->whereIn('status',[config('global.order_status_accepted'),config('global.order_payment_completed'),config('global.order_status_ready_for_delivery'),config('global.order_status_driver_accepted')])->get()->count();
            }else if( $user->user_type_id == SERIVICE_PROVIDER_USER_TYPE_ID ){
                $in_process = ServiceRequest::Where(['store_id'=>$user_id])->whereIn('status',[1,2,3,4])->get()->count();
            }else if( $user->user_type_id == WHOLESALER_USER_TYPE_ID ){
                $in_process = WholeSaleRequests::Where(['store_id'=>$user_id,'status'=>config('global.wholesale_quote_added')])->get()->count();
            }else if( $user->user_type_id == RESERVATION_USER_TYPE_ID ){
                $in_process = ReservationBooking::Where(['vendor_id'=>$user_id])->whereIn('status',[2,3,1])->get()->count();

            }if( $user->user_type_id == DRIVER_USER_TYPE_ID ){
                
                $in_process = OrderModel::Where(['driver_id'=>$user_id])->whereIn('status',[config('global.order_status_dispatched'),config('global.order_status_driver_accepted')])->get()->count();
                
                $in_process2 = UserDeligateServices::Where(['driver_id'=>$user_id])->WhereNotIn('service_status',[config('global.deligate_status_waiting_for_confirmation'),config('global.deligate_status_delivered'),config('global.deligate_status_cancelled'),config('global.deligate_status_rejected'),config('global.deligate_status_auto_rejected')])->get()->count();
                
                $in_process = $in_process + $in_process2;
            }
            //$in_process=0;
            
            if($in_process > 0){
                return response()->json(['status' => "2",
                'message' => __('messages.complete_inporcess_alert'),
                'oData' => (object)[],
                'errors' => (object) [],], 200);
            }else{
                
            $user->user_device_token = '';
            $user->user_access_token='';
            $user->hide_profile = 1;
            $user->updated_at = gmdate('Y-m-d H:i:s');
            $user->save();
            exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
            return response()->json(['status' => "1",
                'message' => 'Successfully logged out',
                'oData' => (object)[],
                'errors' => (object) [],], 200);
            }
        }
    }

    public function social_media_login(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $needRegistration = "0";
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'user_device_token'=> 'required',
            'user_device_type'=> 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::whereEmail(strtolower($request->email))->get();
            if($user->count()> 0){
                $user = $user->first();
                if( $user->login_type == "social" ){
                    if($user->active == 1){
                        if($request->user_device_token){
                            $ud = User::find($user->id);
                            $ud->user_device_token = $request->user_device_token;
                            $ud->user_device_type = $request->user_device_type;
                            $ud->save();
                        }
                        $token = $user->createToken($user->id.$user->name.$user->email);
                        $response = ['user' => $user, 'token' => $token->plainTextToken,'currency_code'=>config('global.default_currency_code')];
                        $userNode = User::find($user->id);
                        $userNode->user_access_token = $response['token'];
                        if( $user->user_type_id == SERIVICE_PROVIDER_USER_TYPE_ID ){
                            $new_order = ServiceRequest::Where(['store_id'=>$user->id,'status'=>config('global.service_status_pending')])->get()->count();
                            $in_process = ServiceRequest::Where(['store_id'=>$user->id])->whereIn('status',[1,2,3,4])->get()->count();
                            if($in_process > 0 || $new_order > 0){
                                $userNode->hide_profile = 1;
                            }else{
                                $userNode->hide_profile = 0;
                            }
                        }else{
                            $userNode->hide_profile = 0;
                        }
                        $userNode->save();
                        $response=convert_all_elements_to_string($response);
                        Auth::logoutOtherDevices($request->password);
                        if (config('global.server_mode') == 'local') {
                            \Artisan::call('update:firebase_node ' . $user->id);
                        } else { 
                            exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
                        }
                        $cartObj = new MCart();
                        $cartObj->user_id = $user->id;
                        $cartObj->device_cart_id = $request->device_cart_id;
                        $cartObj->combine_cart($user->id,$request->device_cart_id);
                        return $this->SuccessResponse($response, 'Login Successful');
                    }else{
                        return $this->ErrorResponse(['msg'=>'Your account is not activated. Contact Admin for more details.'], 'Your account is not activated. Contact Admin for more details.');
                    }
                }else{
                    $message = "This account is not registred as social login";
                    $status = "0";
                }
            }else{
                $needRegistration = "1";
                $message = "Register to continue";
            }
        }
        return response()->json(['status' => $status,'code'=>($status==1)?"200":"400", 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data,'needRegistration'=>$needRegistration]);
    }

    public function forgot_password_api(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $needRegistration = "0";
        $validator = Validator::make($request->all(), [
            'email' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::whereEmail(strtolower($request->email))->get();
            if($user->count()> 0){
                $user = $user->first();
                if( $user->login_type == "social" ){
                    $message ="This account is social media login";
                }else{
                    $otp = generate_otp(4);

                    $userNode = User::find($user->id);
                    $userNode->password_reset_otp = $otp;
                    $userNode->password_reset_time = gmdate('Y-m-d H:i:s');
                    $userNode->save();
                    $text = "OTP for verifying your account at ".env("APP_NAME")." is ".$otp;
                    if($userNode->phone != ''){
                        send_normal_SMS($text,$userNode->dial_code.$userNode->phone);
                    }
                    if($userNode->email != ''){
                        $name = $userNode->name;
                        $mailbody = view('emai_templates.forgot_mail', compact('text', 'name'))->render();
                        send_email($userNode->email,"Forgot Password",$mailbody);
                    }
                    $status = "1";
                    $message = "Otp sent to your registred mobile number and email id";
                }
            }else{
                
                $message = "User not found on this email id";
            }
        }
        return response()->json(['status' => $status,'code'=>($status==1)?"200":"400", 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function validate_otp_api(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $needRegistration = "0";
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'otp'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::whereEmail(strtolower($request->email))->get();
            if($user->count()> 0){
                $user = $user->first();
                if( $user->login_type == "social" ){
                    $message ="This account is social media login";
                }else{

                    $userNode = User::find($user->id);
                    if($request->otp == $userNode->password_reset_otp ){
                        $status = "1";
                        $message = __('messages.otp_verified_successfully');
                    }else{
                        $message = __('messages.invalid_otp_provided');
                    }
                }
            }else{
                
                $message = "User not found on this email id";
            }
        }
        return response()->json(['status' => $status,'code'=>($status==1)?"200":"400", 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }

    public function reset_password_api(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $needRegistration = "0";
        $validator = Validator::make($request->all(), [
            'email' => 'required',
            'new_password'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::whereEmail(strtolower($request->email))->get();
            if($user->count()> 0){
                $user = $user->first();
                if( $user->login_type == "social" ){
                    $message ="This account is social media login";
                }else{

                    $userNode = User::find($user->id);
                        $userNode->password_reset_otp = 0;
                        $userNode->password = bcrypt($request->new_password);
                        $userNode->save();
                        $status = "1";
                        $message = __("messages.password_changed_successfully");
                    
                }
            }else{
                
                $message = "User not found on this email id";
            }
        }
        return response()->json(['status' => $status,'code'=>($status==1)?"200":"400", 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function delete_account(Request $request)
    {
        // $validator = Validator::make(
        //     $request->all(),
        //     [
        //         'access_token' => 'required',
        //     ]
        // );
        $rules = [
            'access_token' => 'required',
        ];
        // $messages = [
        //     'access_token.required' => trans('validation.access_token_required'),
        // ];
        $validator = Validator::make($request->all(),$rules);
        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'error' => (object) $errors,
            ], 200);
        }
        $user = User::where(['user_access_token' => $request->access_token])->first();
        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => "Invalid accesstoken",
                'oData' => [],
                'errors' => (object) [],
            ]);
            exit;
        } else {

           
            $user->user_device_token = '';
            $user->email = $user->email."__deleted_account_app".$user->id;
            $user->phone = $user->phone."__deleted_account_app".$user->id;
            $user->deleted = 1;
            $user->user_access_token = '';
            $user->save();
            
            return response()->json(['status' => "1",
                'message' => "successfully deleted the account",
                'oData' => [],
                'errors' => (object) [],], 200);
        }
    }
}
