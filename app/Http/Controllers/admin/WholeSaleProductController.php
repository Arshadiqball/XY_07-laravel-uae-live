<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WholeSaleProducts;
use App\Models\WholeSaleProductImages;
use App\Models\VendorModel;
use DB,Validator;

class WholeSaleProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!get_user_permission('wholesale_products','r')) {
           return redirect()->route('admin.restricted_page');
        }
        $page_heading = "WholeSale Products";
        $store_id = $request->store_id ?? 0;
        $datamain = WholeSaleProducts::query();
        
        if($store_id != 0){
            $datamain = $datamain->where(['store_id'=>$store_id]);
        }

        $datamain = $datamain->select('*')
        ->orderBy('id','desc')
        ->get();
        
        return view('admin.wholesale_products.list', compact('page_heading', 'datamain'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('wholesale_products','c')) {
           return redirect()->route('admin.restricted_page');
        }
        $page_heading = "WholeSale Product";
        $mode = "create";
        $id = "";
        $name = "";
        $industry_type = "";
        $image = "";
        $active = "1";
        $banner_image = "";
        $price = "";
        $store_id = "";
        $min_quantity= "";
        $category = [];
        $industry   = [];
        $description="";
        $store_list = VendorModel::select('*')
        ->where(['user_type_id' => '5', 'users.deleted' => '0'])
        ->orderBy('users.id', 'desc')->get();
        return view("admin.wholesale_products.create", compact('page_heading', 'mode', 'id', 'name', 'industry_type', 'image', 'active', 'banner_image','store_list','price','min_quantity','store_id','description'));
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

        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            
                $extra_file_names = [];
                
                for($i=0;$i<$request->image_counter;$i++){
                    
                    $file = $request->file('product_simple_image_'.$i);
                    $file_name2 = time().uniqid().".".$file->getClientOriginalExtension();
                    $file->storeAs(config('global.product_image_upload_dir'),$file_name2,config('global.upload_bucket'));
                    $extra_file_names[] = $file_name2;
                }

                
                if ($request->id != "") {
                    $product = WholeSaleProducts::find($request->id);
                    $product->product_name = $request->name;
                    $product->updated_at = gmdate('Y-m-d H:i:s');
                    $product->store_id = $request->store_id;
                    $product->product_status = $request->active??1;
                    $product->description = $request->description;
                    $product->min_quantity = $request->min_quanitity;
                    $product->whole_sale_price = $request->price;
                    $product->save();
                    foreach($extra_file_names as $file){
                        $image = new WholeSaleProductImages();
                        $image->product_id = $product->id;
                        $image->image = $file;
                        $image->created_at = gmdate('Y-m-d H:i:s');
                        $image->updated_at = gmdate('Y-m-d H:i:s');
                        $image->save();
                    }
                    $status = "1";
                    $message = "Product updated succesfully";
                } else {
                    $product =   new WholeSaleProducts();
                    $product->product_name = $request->name;
                    $product->updated_at = gmdate('Y-m-d H:i:s');
                    $product->store_id = $request->store_id;
                    $product->product_status = $request->active??1;
                    $product->description = $request->description;
                    $product->min_quantity = $request->min_quanitity;
                    $product->whole_sale_price = $request->price;
                    $product->created_at = gmdate('Y-m-d H:i:s');
                    $product->save();
                    
                    foreach($extra_file_names as $file){
                        $image = new WholeSaleProductImages();
                        $image->product_id = $product->id;
                        $image->image = $file;
                        $image->created_at = gmdate('Y-m-d H:i:s');
                        $image->updated_at = gmdate('Y-m-d H:i:s');
                        $image->save();
                    }
                    $status = "1";
                    $message = "Product added successfully";
                }
            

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
        if (!get_user_permission('wholesale_products','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $datamain = WholeSaleProducts::find($id);
        if ($datamain) {
            $page_heading = "Edit Product ";
            $mode = "edit";
            $id = $datamain->id;
            $name = $datamain->product_name;
            $industry_type = "";
            $image = "";
            $active = $datamain->product_status;
            $banner_image = "";
            $price = $datamain->whole_sale_price;
            $store_id = $datamain->store_id;
            $min_quantity= $datamain->min_quantity;
            $category = [];
            $industry   = [];
            $description=$datamain->description;
            
            $product_images = WholeSaleProductImages::where(['product_id'=>$id])->get();
            //printr($product_images);
            $store_list = VendorModel::select('*')
            ->where(['user_type_id' => '5', 'users.deleted' => '0'])
            ->orderBy('users.id', 'desc')->get();
            return view("admin.wholesale_products.create", compact('page_heading', 'mode', 'id', 'name', 'industry_type', 'image', 'active', 'banner_image','store_list','price','min_quantity','store_id','description','product_images'));
        } else {
            abort(404);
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
        //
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
        $category = WholeSaleProducts::find($id);
        if ($category) {
            WholeSaleProducts::where(['id'=>$id])->delete();
            $status = "1";
            $message = "Product removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);

    }
    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (WholeSaleProducts::where('id', $request->id)->update(['product_status' => $request->status])) {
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
    public function sort(Request $request)
    {
        if ($request->ajax()) {
            $status = 0;
            $message = '';

            $items = $request->items;
            $items = explode(",", $items);
            $sorted = Categories::sort_item($items);
            if ($sorted) {
                $status = 1;
            }

            echo json_encode(['status' => $status, 'message' => $message]);

        } else {
            $page_heading = "Sort Categories";

            $list = Categories::where(['deleted' => 0, 'parent_id' => 0])->get();

            return view("admin.sort", compact('page_heading', 'list'));
        }
    }
    public function removeProductImage(Request $request)
    {
        $status = 0;
        $message = "";
        $product_id = (int)$request->product_id;
        $variant_id = (int)$request->variant_id;
        $product_type = (int)$request->product_type;
        $image = $request->image;
        WholeSaleProductImages::where(['id'=>$image])->delete();
        $status = "1";
        $message = "Image deleted successfully";
        echo json_encode(compact('status', 'message'));
    }
}
