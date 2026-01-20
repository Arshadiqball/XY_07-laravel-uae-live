<?php

namespace App\Http\Controllers;

use App\Models\CallWaiter;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use App\Models\RestaurantTables;
use App\Models\CartFood;
use Illuminate\Support\Facades\Validator;
use App\Events\CallWaiter as CallWaiterEvent;

class ScanQRController extends Controller
{
    public function table($id) {
        $device_cart_id = session()->get('device_cart_id')??'';
        CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
        

            

        $table          = RestaurantTables::findOrFail($id);
        $restaurantName = $table->user->name;
        $logo           = $table->user->user_image;
        $order_id       = session()->get('order_id', '');
        $order_total    = session()->get('order_total', '');
        session()->put('order_type', 'table');
        session()->put('identifier', $id);
        return view('table-order.index', compact('table', 'restaurantName', 'logo', 'id', 'order_id', 'order_total'));
    }


    public function walkIn($id){
        $device_cart_id = session()->get('device_cart_id')??'';
        CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
        
        session()->forget('order_type');
        session()->forget('identifier');
        session()->forget('order_id');
        session()->forget('order_total');
        $restaurant     = User::findOrFail($id);
        $logo           = $restaurant->user_image;
        $restaurantName = $restaurant->name;
        $order_id       = session()->get('order_id', '');
        $order_total    = session()->get('order_total', '');
        session()->put('order_type', 'walk-in');
        session()->put('identifier', $id);
        return view('table-order.index', compact( 'restaurantName', 'logo', 'id'));
    }

    public function driveThrough($id) {
        $device_cart_id = session()->get('device_cart_id')??'';
        CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
        
        session()->forget('order_type');
        session()->forget('identifier');
        session()->forget('order_id');
        session()->forget('order_total');
        $restaurant     = User::findOrFail($id);
        $logo           = $restaurant->user_image;
        $restaurantName = $restaurant->name;
        $order_id       = session()->get('order_id', '');
        $order_total    = session()->get('order_total', '');
        session()->put('order_type', 'drive');
        session()->put('identifier', $id);
        return view('table-order.index', compact( 'restaurantName', 'logo', 'id', 'order_id', 'order_total'));
    }

    public function tablePreBook($id) {
        $device_cart_id = session()->get('device_cart_id')??'';
        if(!$device_cart_id){
            CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
        }
        $restaurant     = User::findOrFail($id);
        $logo           = $restaurant->user_image;
        $restaurantName = $restaurant->name;
        session()->put('identifier', $id);
        session()->put('order_type', 'table-pre-book');
        return view('table-order.index', compact( 'restaurantName', 'logo', 'id'));
    }

    public function callWaiter(Request $request) {
        try {
            $validate = Validator::make($request->all(), [
                'id'=>'required'
            ]);
            if($validate->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Unable to call waiter"
                ]);
            }
            $table          = RestaurantTables::findOrFail($request->id);
            $callWaiter           = new CallWaiter();
            $callWaiter->table_id = $request->id;
            $callWaiter->vendor_id = $table->user_id;
            $callWaiter->is_read = 0;
            $callWaiter->save();
            
            $data = [
                'table_id' => $request->id,
                'restaurantId' => $table->user_id,
                'message' => 'There is a call from '.$table->name.'.'

            ];
            exec("php " . base_path() . "/artisan app:send-waiter-request-notification " . $request->id . " " . $callWaiter->id . " & ");
            //broadcast(new CallWaiterEvent($data));

            return response()->json([
                'status'  => 'success',
                'message' => "Waiter called successfully."
            ]);


        }catch(Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => "Unable to call waiter this moment."
            ]);
        }
    }
}
