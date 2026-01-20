<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\Request;
use App\Models\IndustryTypes;
use Validator;

class FacilityController extends Controller
{
       /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

        if (!get_user_permission('facilities','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Facilities";
        $datamain = Facility::select('facilities.*')
        ->get();
        
        return view('admin.facilities.list', compact('page_heading', 'datamain'));
    }

    public function create()
    {
        if (!get_user_permission('facilities','c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Facilities";
        $mode = "create";
        $id = "";
        $name = "";
        $icon = "";
        $status = "1";

        return view("admin.facilities.create", compact('page_heading', 'mode', 'id', 'name', 'icon', 'status'));
    }


    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();

            $check_exist = Facility::where(['name' => $request->name])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'updated_at' => gmdate('Y-m-d H:i:s'),
                    'status' => $request->status,
                ];

                if($request->file("icon")){
                    $response = image_upload($request,'facilities','icon');
                    if($response['status']){
                        $ins['icon'] = $response['link'];
                    }
                }

                if ($request->id != "") {
                    $brand = Facility::find($request->id);
                    $brand->update($ins);
                    $status = "1";
                    $message = "Facility updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    Facility::create($ins);
                    $status = "1";
                    $message = "Facility added successfully";
                }
            } else {
                $status = "0";
                $message = "Facility Name should be unique";
                $errors['name'] = $request->name . " already added";
            }

        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    public function edit($id)
    {
        if (!get_user_permission('facilities','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $datamain = Facility::find($id);

        if ($datamain) {
            $page_heading = "Facilities";
            $mode = "edit";
            $id = $datamain->id;
            $name = $datamain->name;
            $icon = $datamain->icon;
            $status = $datamain->status;

        return view("admin.facilities.create", compact('page_heading', 'mode', 'id', 'name', 'icon', 'status'));
        } else {
            abort(404);
        }
    }


    public function destroy($id)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $facility = Facility::find($id);
        if ($facility) {
            $facility->delete();
             $status = "1";
            $message = "Facility removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);

    }
    public function change_status(Request $request)
    {   
        $status = "0";
        $message = "";

        if (Facility::where('id', $request->id)->update(['status' => $request->status])) {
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
