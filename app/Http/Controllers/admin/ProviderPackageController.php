<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProviderPackages;
use Validator,DB;;
class ProviderPackageController extends Controller
{
    //
    public function index()
    {

        if (!get_user_permission('provider_packages','r')) {
           return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Provider Packages";
        $datamain = ProviderPackages::select('*')
        ->get();
        
        return view('admin.packages.list', compact('page_heading', 'datamain'));
    }

    public function create()
    {
        if (!get_user_permission('provider_packages','c')) {
         return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Provider Packages";
        $mode = "create";
        $id = "";
        $package_name = "";
        $description = "";
        $price = "";
        $no_of_days= '';

        return view("admin.packages.create", compact('page_heading', 'mode', 'id', 'package_name', 'description', 'price','no_of_days'));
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
            'no_of_days'=>'required'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();

            $check_exist = ProviderPackages::where(['package_name' => $request->package_name])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'package_name' => $request->package_name,
                    'updated_at' => gmdate('Y-m-d H:i:s'),
                    'description' => $request->description,
                    'no_of_days' => $request->no_of_days,
                    'price'=> $request->price??0
                ];

                

                if ($request->id != "") {
                    $brand = ProviderPackages::find($request->id);
                    $brand->update($ins);
                    $status = "1";
                    $message = "Package updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    ProviderPackages::create($ins);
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
        if (!get_user_permission('provider_packages','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $datamain = ProviderPackages::find($id);

        if ($datamain) {
            $page_heading = "Provider Packages";
            $mode = "edit";
            $id = $datamain->id;
            $package_name = $datamain->package_name;
            $price = $datamain->price;
            $description = $datamain->description;
            $no_of_days = $datamain->no_of_days;

        return view("admin.packages.create", compact('page_heading', 'mode', 'id', 'package_name', 'description', 'price','no_of_days'));
        } else {
            abort(404);
        }
    }


    public function destroy($id)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $deligate = ProviderPackages::find($id);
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

        if (DeligateModel::where('id', $request->id)->update(['deligate_status' => $request->status])) {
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
