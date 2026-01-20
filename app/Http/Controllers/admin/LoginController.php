<?php

namespace App\Http\Controllers\Admin;

use DB;
use Illuminate\Http\Request;
use App\Models\RolePermissions;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    //
    public function login()
    {
        $t = $_GET['t']??0;
        if($t==1){
           // $ret = send_email("soorajsabu117@gmail.com","Hi","text");
            //printr($ret);
            //$p=o_tab_payment_retrive_transaction('auth_LV03G3920241104Oi191209650') ; printr($p); exit;
            //$r =stc_bank_pay(); printr($r);  exit;
        }
        //$d = stc_inq(); printr($d); exit;
        //$r = stc_bank_pay(); printr($r); exit;
        //send_email_test("soorajsabu117@gmail.com","hi","test");
        if (Auth::check() && (Auth::user()->role == '1')) {
            return redirect()->route('admin.dashboard');
        }
        // echo Hash::make('Hello@1985');
        return view('admin.login');
    }
    public function check_login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => 'required',
        ]);
//echo bcrypt($request->password); exit;
        // Validate request
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            if (Auth::check() && (Auth::user()->role == '1')) {
                $request->session()->put('user_id', Auth::user()->id);
                if ($request->timezone) {
                    $request->session()->put('user_timezone', $request->timezone);
                }
                
                try {
                    $permission = RolePermissions::where(['user_role_id_fk' => Auth::user()->role_id])->get();

                    if ($permission && $permission->count() > 0) {
                        $permission = $permission->toArray();
                        $user_permissions = array_column($permission, 'permissions', 'module_key');
                        $request->session()->put('user_permissions', $user_permissions);
                    } else {
                        $request->session()->put('user_permissions', []);
                    }
                } catch (\Throwable $th) {
                    info('Error in getting permissions:: ');
                    info($th->getMessage());
                }
                
                DB::table('user_sessions')->updateOrInsert(
                        ['user_id' => Auth::id()],
                        ['session_id' => session()->getId(), 'updated_at' => now()]
                    );

                return response()->json(['success' => true, 'message' => "Logged in successfully."]);
            } else {
                return response()->json(['success' => false, 'message' => "Invalid Credentials!"]);
            }

        }

        return response()->json(['success' => false, 'message' => "Invalid Credentials!"]);
    }
    public function logout(){
        session()->pull("user_id");
        Auth::logout();
        return redirect()->route('admin.login');
    }
}
