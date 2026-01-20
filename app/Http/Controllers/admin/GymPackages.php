<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\GymSubscriptionPackages;
use App\Models\User;
use DB,Validator;

class GymPackages extends Controller
{
    //
    public function index()
    {

        if (!get_user_permission('gym_packages','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Gym Packages";
        $datamain = GymSubscriptionPackages::with('store')->select('*')
        ->get();
        
        
        return view('admin.gym_subscription_packages.list', compact('page_heading', 'datamain'));
    }

    public function create()
    {
        if (!get_user_permission('gym_packages','c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Provider Packages";
        $mode = "create";
        $id = "";
        $store_id = '';
        $package_name = "";
        $description = "";
        $price = "";
        $no_of_days= '';
        $gym_list = User::where(['active'=>1,'deleted'=>0,'activity_type_id'=>GYM_ACTIVITY_TYPE_ID])->get();

        return view("admin.gym_subscription_packages.create", compact('page_heading', 'mode', 'id', 'package_name', 'description', 'price','no_of_days','store_id','gym_list'));
    }


    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'package_name' => 'required',
            'price'=>'required',
            'no_of_days'=>'required',
            'store_id' => 'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();

            $check_exist = GymSubscriptionPackages::where(['package_name' => $request->package_name,'store_id'=>$request->store_id])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'package_name' => $request->package_name,
                    'updated_at' => gmdate('Y-m-d H:i:s'),
                    'package_description' => $request->description,
                    'no_of_days' => $request->no_of_days,
                    'price'=> $request->price??0,
                    'store_id'=>$request->store_id
                ];
                
                

                if ($request->id != "") {
                    $brand = GymSubscriptionPackages::find($request->id);
                    $brand->update($ins);
                    $status = "1";
                    $message = "Package updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    GymSubscriptionPackages::create($ins);
                    $status = "1";
                    $message = "Package added successfully";
                }
            } else {
                $status = "0";
                $message = "Package Name should be unique";
                $errors['name'] = $request->package_name . " already added";
            }

        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    public function edit($id)
    {
        if (!get_user_permission('gym_packages','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $datamain = GymSubscriptionPackages::find($id);

        if ($datamain) {
            $page_heading = "Gym Subscription Package";
            $mode = "edit";
            $id = $datamain->id;
            $package_name = $datamain->package_name;
            $price = $datamain->price;
            $description = $datamain->package_description;
            $no_of_days = $datamain->no_of_days;
            $store_id = $datamain->store_id;
            $gym_list = User::where(['active'=>1,'deleted'=>0,'activity_type_id'=>GYM_ACTIVITY_TYPE_ID])->get();

        return view("admin.gym_subscription_packages.create", compact('page_heading', 'mode', 'id', 'package_name', 'description', 'price','no_of_days','store_id','gym_list'));
        } else {
            abort(404);
        }
    }


    public function destroy($id)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $deligate = GymSubscriptionPackages::find($id);
        if ($deligate) {
            $deligate->delete();
             $status = "1";
            $message = "Package removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);

    }
    public function change_status(Request $request)
    {   
        $status = "0";
        $message = "";

        if (GymSubscriptionPackages::where('id', $request->id)->update(['deligate_status' => $request->status])) {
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
}
