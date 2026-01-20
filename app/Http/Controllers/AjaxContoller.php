<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Hash;
use Validator;
use App\Models\Stories;
use Illuminate\Support\Facades\DB;

class AjaxContoller extends Controller
{
    
   public function del()
{
    $deleted = DB::table('food_items')
        // ->where('email', '!=', 'admin@admin.com')
        ->delete();

    return response()->json([
        'message' => 'Users deleted successfully.',
        'deleted_count' => $deleted
    ]);
}
    //
    public function reset_password($token)
    {
        $page_heading = "Reset Password";
        $user = User::where(['password_reset_code'=>$token])->get();
        if($user->count() > 0){
          $user = $user->first;
          $status = '1';
          $message = "success";
        }else{
          $status = '0';
          $message = "Access Restricted. Please try a new request";
        }
        return view('front_end.reset_password_user', compact('page_heading','message','status','user','token'));
    }
    public function submit_reset_request(REQUEST $request){
      $status = "";
      $message = "";
      $o_data = [];
      $errors =[];

      $validator = Validator::make($request->all(), [
          'app_token' => 'required',
          'password'  => 'required',
          'password_confirmation' => 'required'
      ]);

      if ($validator->fails()) {
          $status = "0";
          $message = "Validation error occured";
          $errors = $validator->messages();
      } else {

        $user = User::where(['password_reset_code' => $request->app_token])->get();
        if($user->isNotEmpty()) {

            $userData = User::find($user->first()->id);
            $userData->password = bcrypt($request->password);
            $userData->password_reset_code = '';
            $userData->save();
            $status = "1";
            $message = "Password Changed Successfully. You can now login with new password";


        }
        else
        {
            $mesage = "Email not exist";
        }
      }
      return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    
    public function web_rtc_hook(){
        $json = file_get_contents('php://input');
        $action = $json;
        $json=json_decode($json);
        
        
        file_put_contents('res.txt', $action."s",FILE_APPEND);
        parse_str($action,$t);
        if($t['action']=='vodReady')
        {
            $st = Stories::where(['channel_id'=>$t['id']])->get()->first();
            $item = Stories::find($st->id);
            $item->channel_key = $t['vodId'];
            $item->save();
        }
       
    }
    public function o_tab_deligate_service_success(){
        $json = file_get_contents('php://input');
        $action = $json;
        $json=json_decode($json);
        
        
        file_put_contents('otab_deligate.txt', $action."s",FILE_APPEND);
        
       
    }
    public function check(){
      $users = User::where('id','!=',1)->get();

      foreach($users as $key){
        $item = User::find($key->id);
        $item->my_refereal_code = "LM".$key->id;
        
        $item->save();
      }
    }
}
