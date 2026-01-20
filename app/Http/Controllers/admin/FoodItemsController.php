<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\FoodHeading;
use App\Models\FoodItems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class FoodItemsController extends Controller
{
    public function storeHeading(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'heading_name' => 'required|unique:food_headings,name|max:255',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => '0',
                'errors' => $validated->errors(),
                'message' => 'Validation Error'
            ]);
        }
        $store_id = $request->store_id;
        if(!$request->store_id){
            if (auth()->user()->role == '1') {
                $store_id = auth()->user()->id;
            }
        }
        
        $heading = new FoodHeading();
        $heading->name = $request->heading_name;
        $heading->store_id = $store_id;
        $heading->save();

        return response()->json([
            'status' => '1',
            'message' => 'Heading Added Successfully',
            'errors' => [],
            'data' => [
                'id' => $heading->id,
                'name' => $heading->name,
                'store_id'=>$store_id,
            ]
        ]);
    }

    public function storeItems(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'item_name' => [
                'required',
                'max:255',
                Rule::unique('food_items','name')->where(function ($query) use ($request) {
                    return $query->where('store_id', $request->store_id);
                }),
            ],
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => '0',
                'errors' => $validated->errors(),
                'message' => 'Validation Error'
            ]);
        }

        $item = new FoodItems();
        $item->name = $request->item_name;
        $item->store_id = $request->store_id;
        if($file = $request->file("product_image")){
            $dir = config('global.upload_path')."/".config('global.product_image_upload_dir');
            $file_name = time().uniqid().".".$file->getClientOriginalExtension();
            $file->storeAs(config('global.product_image_upload_dir'),$file_name,config('global.upload_bucket'));
            $item->product_image = $file_name;
        }
        $item->active = 1;
        
        $item->save();

        return response()->json([
            'status' => '1',
            'message' => 'Item Added Successfully',
            'errors' => [],
            'data' => [
                'id' => $item->id,
                'name' => $item->name
            ]
        ]);
    }
}
