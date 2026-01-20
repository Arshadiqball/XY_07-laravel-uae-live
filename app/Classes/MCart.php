<?php
namespace App\Classes;
use App\Models\Cart;
use App\Models\SettingsModel;
use App\Models\CouponUsage;
use App\Models\CouponCategory;
use App\Models\CouponProducts;
use App\Models\DeligateModel;
use App\Models\UserAdress;
use App\Models\User;
use App\Models\UserLocations;
use App\Models\DriverAllotedOrders;
class MCart{

public $key='';
public $cart_message = '';
public $device_cart_id =  '';
public $user_id   =  '';
public $cart_products = [];
public $cart_status = "0";
public $item_total  = 0;
public $delivery_charge = 0;
public $tax = 0 ;
public $tax_percentage = 0;
public $grand_total = 0;
public $cart_count = 0;
public $coupon_data = [];
public $coupon_applied_status= 0;
public $coupon_products = [];
public $coupon_categories = [];
public $total_coupon_discount = 0;
public $applied_coupon_id = 0;
public $store_id;
public $deligate_id;
public $address_id;
public $tip_amount=0;
public $application_fee = 5;
public $is_driver_available = 1;
public $allow_order_to_place = 1;


  function getConfig(){
    return $this->key;
  }
  function init(){
      $this->cart_message = "init";
  }

  function get_cart(){
      $condition  = [];
      if($this->user_id){
          $condition['user_id'] = $this->user_id;
      }else{
          $condition['device_cart_id'] = $this->device_cart_id;
          $condition['user_id'] = 0;
      }
      $cart_products = Cart::get_cart_products($condition);

      if($cart_products->count() > 0){
          $cart_products  = $cart_products->toArray();
          if(!empty($this->coupon_data)){
              if($this->coupon_data->applied_to == 1){ //applied to category
                  $category_list = CouponCategory::where(['coupon_id'=>$this->coupon_data->coupon_id])->get()->toArray();
                  if(!empty($category_list)){
                      $this->coupon_categories = array_column($category_list,'category_id');
                  }
              }else if($this->coupon_data->applied_to == 2){ //applied to product
                  $product_list = CouponProducts::where(['coupon_id'=>$this->coupon_data->coupon_id])->get()->toArray();
                  if(!empty($product_list)){
                      $this->coupon_products = array_column($product_list,'product_id');
                  }
              }
          }
          $item_total = 0;
          $first_counter = 0;
          $delivery_charge = 0;
          foreach($cart_products as $itemKey=>$item){
            $this->store_id =  $item['store_id'];
            $store_data = [];
             
             
            if($first_counter == 0  && $this->address_id > 0){
                if($this->deligate_id== -1){
                    //nothing
                }else if($this->deligate_id){
                     $deligate = DeligateModel::find($this->deligate_id);
                     $delivery_charge = $deligate->shipping_charge;
                 }else{
                     $store_activty = User::with('activityType')->where(['id'=>$this->store_id])->get()->first();
                     //printr($store_activty->activityType);
                     $this->deligate_id = $store_activty->activityType->default_deligate_id;
                     $deligate = DeligateModel::find($this->deligate_id);
                     $delivery_charge = $deligate->shipping_charge;
                 }
                $store_data = UserLocations::where(['user_id'=>$this->store_id])->orderBy('id','desc')->get()->first();
                
                $customer_address =  UserAdress::get_address_details($this->address_id);
                //printr($customer_address->toArray());
                $distance = GetDrivingDistance($customer_address->latitude,$store_data->lattitude,$customer_address->longitude,$store_data->longitude);
                //printr($distance);
                // if($distance['km'] > 1){
                //   $delivery_charge = ($deligate->shipping_charge??0) * ($distance['km']/1000);
                // }
                $km_d = ($distance['km']/1000);
                if($this->deligate_id != 2){
                    
                    if($km_d  < DELIVERY_MIN_DISTANCE){
                        $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE;
                    }else{
                        $balance_km = $km_d - DELIVERY_MIN_DISTANCE;
                        $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE + ( ($deligate->shipping_charge??0) * $balance_km);
                    }
                }
                if($km_d > DELIVERY_MAX_DISTANCE){
                    $this->allow_order_to_place = 0;
                }
            }
            $first_counter++;
              $image_list = [];
              $images = explode(",",$item['image']);
              $images = array_filter($images);
              foreach($images as $key){
                  if($key){
                      $image_list[] = get_uploaded_image_url($key,'product_image_upload_dir');
                  }
              }
              if(empty($image_list)){
                  $image_list[] = url('/').'/admin-assets/assets/img/logo.png';
              }
              $cart_products[$itemKey]['image_list'] = $image_list;
              $cart_products[$itemKey]['default_image'] = $image_list[0]??url('/').'/admin-assets/assets/img/logo.png';

              //cart calculations
              $cart_row_total = ($item['quantity'] * $item['sale_price']);
              $cart_products[$itemKey]['sub_total'] = $cart_row_total;
              $item_total+= $cart_row_total;

              //coupon calculations
              $coupon_discount = 0;
              if(in_array($item['product_id'],$this->coupon_products)){
                  $this->coupon_applied_status = 1;
                  if($this->coupon_data->amount_type == 1){ //percentage Discount
                      $coupon_discount = ( $cart_row_total * ( $this->coupon_data->coupon_amount / 100 ) );
                  }else if($this->coupon_data->amount_type == 1){ //fixed Discount
                        $coupon_discount = $this->coupon_data->coupon_amount;
                  }
              }

              //print_r(json_decode($item['category_selected']));
              $combinations = array_intersect( explode(",",$item['category_selected']), $this->coupon_categories );

              if(!empty($combinations)){
                   $this->coupon_applied_status = 1;
                   if($this->coupon_data->amount_type == 1){ //percentage Discount
                       $coupon_discount = ( $cart_row_total * ( $this->coupon_data->coupon_amount / 100 ) );
                   }else if($this->coupon_data->amount_type == 1){ //fixed Discount
                         $coupon_discount = $this->coupon_data->coupon_amount;
                   }
              }
              if($cart_row_total <= $coupon_discount){
                  $coupon_discount = $cart_row_total;
              }
              $cart_products[$itemKey]['discounted_sub_total'] = $cart_row_total - $coupon_discount;
              $cart_products[$itemKey]['coupon_discounted_amount'] = $coupon_discount;
              $this->total_coupon_discount+= $coupon_discount;

          }
          $this->cart_products = $cart_products;
          $this->cart_status   = "1";

          if($this->total_coupon_discount > $item_total){
            $this->total_coupon_discount = $item_total;
          }

          $settings = SettingsModel::first();
          $tax_percentage = 0;
         
          if (isset($settings->tax_percentage)) {
              $tax_percentage = $settings->tax_percentage;
          }
          
          //$tax_amount = ( ($item_total+$this->total_coupon_discount) * $tax_percentage) / 100;
          //$tax_amount = ( ($item_total-$this->total_coupon_discount) * $tax_percentage) / 100;
          $this->cart_count = count($this->cart_products);

          $this->delivery_charge = $delivery_charge;
          
          if($this->deligate_id == 2){
              $tax_amount = ( $this->application_fee * $tax_percentage) / 100;
          }else{
            $this->application_fee = 0;
            $tax_amount = ( $delivery_charge * $tax_percentage) / 100;
            if($store_data){
                $driver_count  = $this->check_driver_exist($store_data->lattitude,$customer_address->longitude,$this->user_id,$this->deligate_id);
                if($driver_count  <= 0 ){
                    $this->is_driver_available = 0;
                }
            }
          }
          $this->tax = $tax_amount;
          $this->tax_percentage = $tax_percentage;
          $this->item_total = $item_total;
          
          $this->grand_total = $this->tax + $this->delivery_charge + $this->item_total - $this->total_coupon_discount + $this->tip_amount + $this->application_fee ;

          if(!empty($this->coupon_data) && $this->coupon_applied_status == 0){
              $this->cart_status = "0";
              $this->cart_message = __("messages.coupon_can_not_be_added_to_ur_cart_items");
          }
          
          if($this->coupon_applied_status == 1){
              $this->applied_coupon_id = $this->coupon_data->coupon_id;
              $this->cart_message = __("messages.coupon_applied_successfully");
          }

      }else{
          $this->cart_message = __("messages.no_item_in_cart");
      }
      if($this->store_id > 0){
          $st_data = User::find($this->store_id);
          if($st_data->active != 1 || $st_data->hide_profile != 0){
              $this->cart_message = __("messages.store_not_avaiable");
              $this->cart_status = 11;
          }
      }
      return $this->cart_products;
  }

  public function combine_cart($user_id,$device_cart_id){
      $latest_store_id = 0;
      $user_latest_entry = Cart::where(['user_id'=>$user_id])->orderBy('id','desc')->get();
      $device_latest_entry = Cart::where(['user_id'=>0,'device_cart_id'=>$device_cart_id])->orderBy('id','desc')->get();
      if($user_latest_entry->count() > 0 && $device_latest_entry->count() > 0){
          $user_latest_entry = $user_latest_entry->first();
          $device_latest_entry = $device_latest_entry->first();
          if($user_latest_entry->created_at < $device_latest_entry->created_at){
              $latest_store_id = $device_latest_entry->store_id;
          }else{
              $latest_store_id = $user_latest_entry->store_id;
          }
      }else if($device_latest_entry->count() > 0 && $user_latest_entry->count() ==0 ){
           $device_latest_entry= $device_latest_entry->first();
           $latest_store_id = $device_latest_entry->store_id;
      }else if($device_latest_entry->count() == 0 && $user_latest_entry->count() > 0 ){
           $user_latest_entry= $user_latest_entry->first();
           $latest_store_id = $user_latest_entry->store_id;
      }

      //Remove all cart items except latest store id
      //$this->store_id =  $latest_store_id;
      Cart::where(['user_id'=>$user_id])->where('store_id','!=',$latest_store_id)->delete();
      Cart::where(['user_id'=>0,'device_cart_id'=>$device_cart_id])->where('store_id','!=',$latest_store_id)->delete();

      $cart_items = [];
      $similarRow = [];

      $latest_entry_date ='';
      $user_cart_items  = Cart::Where(['user_id'=>$user_id])->orderBy('id','desc')->get();
      foreach($user_cart_items as $row){
          $c_row = Cart::where('id','!=',$row->id)->where(['user_id'=>0,'device_cart_id'=>$device_cart_id,'product_id'=>$row->product_id,'product_attribute_id'=>$row->product_attribute_id])->get();
          if( $c_row->count() > 0){
              $c_row = $c_row->first();
              Cart::where(['id'=>$row->id])->update(
                  [
                      'quantity' => $c_row->quantity + $row->quantity,
                      'store_id' => $row->store_id,
                      'updated_at'=> gmdate('Y-m-d H:i:s')
                  ]
              );
              Cart::where('id','=',$c_row->id)->delete();
          }
      }
    //   $user_cart_items  = Cart::Where(['user_id'=>0])->where('device_cart_id','=',$device_cart_id)->orderBy('id','desc')->get();
    //   foreach($user_cart_items as $row){
    //       $c_row = Cart::where('id','!=',$row->id)->where(['user_id'=>$user_id,'device_cart_id'=>$device_cart_id,'product_id'=>$row->product_id,'product_attribute_id'=>$row->product_attribute_id])->get();
    //       if( $c_row->count() > 0){
    //           $c_row = $c_row->first();
    //           Cart::where(['id'=>$row->id])->update(
    //               [
    //                   'quantity' => $c_row->quantity + $row->quantity,
    //                   'store_id' => $row->store_id,
    //                   'updated_at'=> gmdate('Y-m-d H:i:s')
    //               ]
    //           );
    //           Cart::where('id','=',$c_row->id)->delete();
    //       }
    //   }
      $user_cart_items  = Cart::Where(['user_id'=>0])->where('device_cart_id','=',$device_cart_id)->orderBy('id','desc')->get();
      foreach($user_cart_items as $row){
          $c_row = Cart::where('id','!=',$row->id)->where('device_cart_id','!=',$device_cart_id)->where(['user_id'=>$user_id,'product_id'=>$row->product_id,'product_attribute_id'=>$row->product_attribute_id])->get();
          if( $c_row->count() > 0){
              $c_row = $c_row->first();
              Cart::where(['id'=>$row->id])->update(
                  [
                      'quantity' => $c_row->quantity + $row->quantity,
                      'store_id' => $row->store_id,
                      'updated_at'=> gmdate('Y-m-d H:i:s')
                  ]
              );
              Cart::where('id','=',$c_row->id)->delete();
          }
      }
      Cart::where(['user_id'=>0,'device_cart_id'=>$device_cart_id])->update(['user_id'=>$user_id]);
      return true;
  }
    public function check_driver_exist($latitude, $longitude, $customer_user_id, $deligate_id) {
    // Subquery to calculate distance and filter by necessary conditions
    $distanceQuery = User::select([
                        'users.id',
                        \DB::raw("6371 * acos(cos(radians(" . $latitude . "))
                        * cos(radians(driver_lattitude::float))
                        * cos(radians(driver_longitude::float) - radians(" . $longitude . "))
                        + sin(radians(" . $latitude . "))
                        * sin(radians(driver_lattitude::float))) AS distance")
                    ])
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_pending')])->select('driver_id'))
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_accepted')])->select('driver_id'))
                    ->where('users.id', '!=', $customer_user_id)
                    ->where([
                        'user_type_id' => DRIVER_USER_TYPE_ID,
                        'hide_profile' => 0,
                        'is_notifiable' => 1,
                        'driver_verified' => 1,
                        'active' => 1
                    ])
                    ->whereNotNull('driver_lattitude')
                    ->where('driver_lattitude', '!=', 0)
                    ->whereNotNull('user_access_token')
                    ->where('user_device_token', '!=', '')
                    ->join('user_vehicle', 'user_vehicle.user_id', 'users.id');

    if ($deligate_id == 5 || $deligate_id == 4) {
        $distanceQuery = $distanceQuery->whereIn('vehicle_type', [5, 4]);
    } else {
        $distanceQuery = $distanceQuery->whereIn('vehicle_type', [3, 6]);
    }

    // Use a derived table to filter by distance and join to get full user details
    $users = \DB::table(\DB::raw("({$distanceQuery->toSql()}) as distance_table"))
                ->mergeBindings($distanceQuery->getQuery())  // Bind parameters from the subquery
                ->where('distance', '<=', 200000)  // Filter by 20 km radius
                ->join('users', 'users.id', '=', 'distance_table.id') // Join to get complete user info
                ->orderBy('distance', 'asc')
                ->get();

    return $users->count();
}
}
