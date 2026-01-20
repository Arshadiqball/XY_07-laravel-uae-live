<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\DeligateModel;
use App\Models\DeligateServices;
use App\Models\OrderModel;
use App\Models\User;
use App\Models\UserDeligateServices;
use Illuminate\Http\Request;
use Validator;

class DeligateServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $list = DeligateServices::where('service_status',1)->get();
        return view('admin.deligate_service.list',compact('list'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $page_heading = "Deligate Service";
        $mode = "Create";
        $id = "";
        $deligate_name = "";
        $deligate_icon = "";
        $deligate_status = "1";
        $shipping_charge= '';
        $deligate_name_ar = '';
        return view('admin.deligate_service.create',compact('page_heading', 'mode', 'id', 'deligate_name', 'deligate_icon', 'deligate_status','shipping_charge','deligate_name_ar'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';
        $path = "";
        $validator = Validator::make($request->all(), [
            'deligate_name' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        }
        else{
            if($request->file('deligate_service_icon')){
                $extension  = $request->file('deligate_service_icon')->getClientOriginalExtension();
                $image_name = time() .'.' . $extension;
                $path = $request->file('deligate_service_icon')->storeAs(config('global.service_image_upload_dir'),$image_name,config('global.upload_bucket'));
                $path = str_replace("//", "/", $path);
            }

            DeligateServices::create([
                'service_name' => $request->deligate_name,
                'service_status' => $request->deligate_status,
                'service_name_ar' => $request->deligate_name_ar,
                'image_path' => $path
            ]);
            $message = "Deligate Service added successfully";
            $status = "1";
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $datamain = DeligateServices::find($id);
        $newstr = str_replace("//", "/", $datamain->image_path);
        if ($datamain) {
            $page_heading = "Deligates";
            $mode = "edit";
            $id = $datamain->id;
            $deligate_name = $datamain->service_name;
            $deligate_name_ar = $datamain->service_name_ar;
            $deligate_icon = 'https://dc8y505855e8p.cloudfront.net/' . $datamain->image_path;
            $deligate_status = $datamain->service_status;
            return view("admin.deligate_service.create", compact('page_heading', 'mode', 'id', 'deligate_name', 'deligate_icon', 'deligate_status','deligate_name_ar'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';
        $path = "";
        if($request->file('deligate_service_icon')){
            $extension  = $request->file('deligate_service_icon')->getClientOriginalExtension();
            $image_name = time() .'_' . $extension;
            $path = $request->file('deligate_service_icon')->storeAs(config('global.service_image_upload_dir'),$image_name,config('global.upload_bucket'));
            $path = str_replace("//", "/", $path);
        }
        $update = DeligateServices::whereId($id)->update([
            'service_name' => $request->deligate_name,
            'service_name_ar' => $request->deligate_name_ar,
            'service_status' => $request->deligate_status,
        ]);
        if($update) {
            $status = "1";
            $message = "Deligate service updated successfully";
        }
        if($path){
            DeligateServices::whereId($id)->update([
                'image_path' => $path
            ]);
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $deligate = DeligateServices::find($id);
        if ($deligate) {
            $deligate->delete();
            $status = "1";
            $message = "Deligate Service removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }

    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";

        if (DeligateServices::where('id', $request->id)->update(['service_status' => $request->status])) {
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

    public function deligateServiceReview(){
        $page_heading = "Delegate Services";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = UserDeligateServices::with(['user','driver'])->where(['is_rated'=>1])->orderBy('id', 'desc')->paginate(10);
        return view('admin.deligate_service.review', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function deligateServiceReviewVerify($id)
    {
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = UserDeligateServices::find($id);
        $order->review_status = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";

            // //find avg
            $avg_select = OrderModel::where(['driver_id'=>$order->driver_id,'driver_review_verified'=>1])->sum('driver_rating');
            $count_select = OrderModel::where(['driver_id'=>$order->driver_id,'driver_review_verified'=>1])->count('order_id');

            $avg_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'review_status'=>TRUE])->sum('rating');
            $count_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'review_status'=>TRUE])->count('id');

            $avg = ($avg_select + $avg_select2) / ($count_select + $count_select2);


            $vendor = User::find($order->driver_id);
            $vendor->rating = $avg;
            $vendor->rated_users = $count_select + $count_select2;
            $vendor->save();
        }else{
            $message = "Faild to verify review";
        }
        

        return ['status' => $status, 'message' => $message];
    }
    
    public function deligateServiceList(){
        $page_heading = "Delegate Services";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = UserDeligateServices::with(['user','driver'])->orderBy('id', 'desc');
        if($order_id){
            $list = $list->where('service_invoice_id',$order_id);
        }
        if($from){
            $list = $list->whereDate('created_at','>=',$from);
        }
        if($to){
            $list = $list->whereDate('created_at','<=',$to);
        }
        $list=$list->paginate(10);
        return view('admin.deligate_service.order_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    public function deligateServiceView($id){
        $page_heading = "Delegate Services";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->orderBy('id', 'desc');
        if($order_id){
            $list = $list->where('service_invoice_id',$order_id);
        }
        if($from){
            $list = $list->whereDate('created_at','>=',$from);
        }
        if($to){
            $list = $list->whereDate('created_at','<=',$to);
        }
        $list=$list->where('id',$id)->get()->first();
        
        return view('admin.deligate_service.order_view', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
}
