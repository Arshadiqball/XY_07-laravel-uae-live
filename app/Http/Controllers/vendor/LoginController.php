<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use DB;

class LoginController extends Controller
{
    //
    public function login()
    {
        if (Auth::check() && (Auth::user()->role == '1')) {
            return redirect()->route('admin.dashboard');
        }
        // echo Hash::make('Hello@1985');
        return view('vendor.login');
    }
    public function check_login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => 'required',
        ]);
        $lemail = strtolower($request->email);
       
        // Validate request
        $roles = [1, 2, 3, 4, 5, 6];
        if (Auth::attempt(['email' => $lemail, 'password' => $request->password])) {
            if (Auth::check() && (Auth::user()->user_type_id == '1' || Auth::user()->user_type_id == '2' || Auth::user()->user_type_id == '3' || Auth::user()->user_type_id == '4' || Auth::user()->user_type_id == '5')) {
                if (!in_array(Auth::user()->user_type_id, [3, 6]) && Auth::user()->verified != 1) {
                    return response()->json(['success' => false, 'message' => "Please wait for admin to verify your account!"]);
                } elseif (!in_array(Auth::user()->user_type_id, [3, 6]) && Auth::user()->active != 1) {
                    return response()->json(['success' => false, 'message' => "Your account is not activated. Contact Admin for more details"]);
                } else {
                    $request->session()->put('user_id', Auth::user()->id);
                    if ($request->timezone) {
                        $request->session()->put('user_timezone', $request->timezone);
                    }
                    
                    DB::table('user_sessions')->updateOrInsert(
                        ['user_id' => Auth::id()],
                        ['session_id' => session()->getId(), 'updated_at' => now()]
                    );
                    return response()->json(['success' => true, 'message' => "Logged in successfully."]);
                }
            } elseif (Auth::check() && (Auth::user()->active == '0')) {
                return response()->json(['success' => false, 'message' => "You are blocked by admin!"]);
            }
        }

        return response()->json(['success' => false, 'message' => "Invalid Credentials!"]);
    }
    public function forgotpassword()
    {
        if (Auth::check() && (Auth::user()->role == '1')) {
            return redirect()->route('vendor.dashboard');
        }
        return view('vendor.forgot');
    }
    public function check_user(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email']
        ]);
        $lemail = strtolower($request->email);

        $user = User::where(['email' => $lemail])->get();
        if ($user->isNotEmpty()) {

            $token = $this->get_user_token('password_reset_code');
            $password_reset_time = gmdate('Y-m-d H:i:s');
            $user_id = User::where("email", '=', $request->email)->update(['password_reset_code' => $token, 'password_reset_time' => $password_reset_time]);

            $link = url('reset_password/' . $token);
            $mailbody =  view("emai_templates.reset_password", compact('link'));

            if (send_email($request->email, 'Reset Your Password', $mailbody)) {
                $status = "1";
                $message = "A link has been sent to your email to reset your password";
            } else {
                $status = "0";
                $message = "Email not sent";
            }

            return response()->json(['success' => true, 'message' => "We have e-mailed your password reset link. Please check your inbox."]);
        } else {
            return response()->json(['success' => false, 'message' => "E-mail not exist"]);
        }
    }
    public function get_user_token($type = '')
    {
        $tok = bin2hex(random_bytes(32));
        if (User::where($type, '=', $tok)->first()) {
            $this->get_user_token($type);
        }
        return $tok;
    }
    public function logout()
    {
        session()->pull("user_id");
        Auth::logout();
        return redirect()->route('vendor.login');
    }
}
