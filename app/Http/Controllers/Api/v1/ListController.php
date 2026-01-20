<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\ActivityType;
use Illuminate\Http\Request;

class ListController extends BaseController
{
    function getAccountTypes($type=''){
        $language = $_GET['language']??1;
        if($type == 2){
            if($language==2){
                $accountType = AccountType::select(['id','indvidual_name_ar as name','indvidual_image as image'])->whereIn('id',[1,2])->whereDeleted(0)->where('status',1)->orderBy('sort_order','asc')->get();
            }else{
                $accountType = AccountType::select(['id','indvidual_name as name','indvidual_image as image'])->whereIn('id',[1,2])->whereDeleted(0)->where('status',1)->orderBy('sort_order','asc')->get();
            }
        }
        else{
            if($language==2){
                $accountType = AccountType::select('id','name_ar as name','image')->whereDeleted(0)->where('status',1)->orderBy('sort_order','asc')->get();
            }else{
                $accountType = AccountType::select('id','name','image')->whereDeleted(0)->where('status',1)->orderBy('sort_order','asc')->get();
            }
        }
        return $this->successResponse($accountType);
    }

    function getActivityTypes($id,$type=''){
        $language = $_GET['language']??1;
        if($language==2){
            if($type==''){
                $activityType = ActivityType::select(['id','individual_name_ar as indvidual_name','indvidual_logo','name_ar as name','logo'])
                ->where('account_id',$id)->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }elseif($type=="2"){
                $activityType = ActivityType::select(['id','individual_name_ar as indvidual_name','indvidual_logo','name_ar as name','logo'])
                ->where('account_id',$id)->whereIn('availbale_for',['3',$type])->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }else{
                $activityType = ActivityType::select(['id','individual_name_ar as indvidual_name','indvidual_logo','name_ar as name','logo'])
                ->where('account_id',$id)->whereIn('availbale_for',['3',$type])->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }
            
        }else{
            if($type==''){
                $activityType = ActivityType::select(['id','indvidual_name','indvidual_logo','name','logo'])
                ->where('account_id',$id)->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }elseif($type=="2"){
                $activityType = ActivityType::select(['id','indvidual_name','indvidual_logo','name','logo'])
                ->where('account_id',$id)->whereIn('availbale_for',['3',$type])->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }else{
                $activityType = ActivityType::select(['id','indvidual_name','indvidual_logo','name','logo'])
                ->where('account_id',$id)->whereIn('availbale_for',['3',$type])->where('status',1)
                ->whereDeleted(0)->orderBy('sort_order','asc')->get();
            }
        }

        foreach($activityType as $key=>$value){
            if($type==2){
                $activityType[$key]['name'] = (string)($value->indvidual_name??$value->name);
                $activityType[$key]['logo'] = (string)($value->indvidual_logo??$value->logo);
            }else{
                $activityType[$key]['name'] = (string)$value->name;
                $activityType[$key]['logo'] = (string)$value->logo;
            }
        }
        
        return $this->successResponse($activityType);
    }

    function getBusinessTypes(){
        $status= "1";
        $message = "";
        $errors = [];
        $o_data = [];
        $businessType = [
            ['id'=>1,'name'=> 'Company Registration'],
            ['id'=>2,'name'=> 'Individual Registration'],
        ];
        $o_data['list'] = $businessType;
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    function getVehicleTypes(){
        $vehicleType = [
            ['id'=>1,'name'=> 'Motorcycle'],
            ['id'=>2,'name'=> 'Pick up'],
            ['id'=>3,'name'=> 'Normal'],
            ['id'=>4,'name'=> 'Big Truck'],
            ['id'=>5,'name'=> 'Medium Truck'],
        ];
        $odata = convert_all_elements_to_string($vehicleType);
        return $this->successResponse($odata);
    }

}
