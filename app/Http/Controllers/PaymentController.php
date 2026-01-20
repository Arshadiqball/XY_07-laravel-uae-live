<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PaymentController extends Controller
{
    //
    public function payment_web_hook(REQUEST $request){
         $logData = json_encode($request->all()) . PHP_EOL;  // Add new line at the end
        file_put_contents(storage_path('telr.txt'), $logData, FILE_APPEND);
    }
}
