<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAdress extends Model
{
    use HasFactory;
    protected $table = "user_address";
    public static function get_address_list($user_id)
    {
        $list = UserAdress::where(['status' => 1, 'user_id' => $user_id])->orderBy('id', 'DESC')
        ->leftjoin('country', 'country.id', 'user_address.country_id')
        ->leftjoin('states', 'states.id', 'user_address.state_id')
        ->leftjoin('cities', 'cities.id', 'user_address.city_id')
        ->get(['user_address.id', 'full_name', 'user_address.dial_code', 'user_address.phone', 'address', 'address_type', 'user_address.country_id', 'user_address.state_id', 'user_address.city_id','land_mark','building_name','latitude','longitude','is_default','flat_no','postcode', 'country.name as country_name', 'states.name as state_name', 'cities.name as city_name']);
        // foreach ($list as $key => $row) {
        //     $list[$key]->country_name = (CountryModel::where('id', $row->country_id)->value('name')) ?? '';
        //     $list[$key]->state_name = (States::where('id', $row->state_id)->value('name')) ?? '';
        //     $list[$key]->city_name = (Cities::where('id', $row->city_id)->value('name')) ?? '';
        // }
        return $list;
    }
    public static function get_address_details($address_id)
    {
        //echo $address_id;
        $adress = UserAdress::where(['user_address.id' => $address_id])->select('user_address.*', 'country.name as country_name', 'states.name as state_name', 'cities.name as city_name','land_mark','building_name','latitude','longitude','is_default','flat_no','postcode')
            ->leftjoin('country', 'country.id', 'user_address.country_id')
            ->leftjoin('states', 'states.id', 'user_address.state_id')
            ->leftjoin('cities', 'cities.id', 'user_address.city_id')
            ->first();
        //printr($adress->toArray());
        return $adress;
    }

    public static function get_user_default_address($userid)
    {

        $adress = UserAdress::where(['status' => 1, 'user_id' => $userid])->select('user_address.*', 'country.name as country_name', 'states.name as state_name', 'cities.name as city_name')
            ->leftjoin('country', 'country.id', 'user_address.country_id')
            ->leftjoin('states', 'states.id', 'user_address.state_id')
            ->leftjoin('cities', 'cities.id', 'user_address.city_id')
            ->where('is_default', 1)->first();
        if (!$adress) {
            $adress = UserAdress::where(['status' => 1, 'user_id' => $userid])->select('user_address.*', 'country.name as country_name', 'states.name as state_name', 'cities.name as city_name')
                ->leftjoin('country', 'country.id', 'user_address.country_id')
                ->leftjoin('states', 'states.id', 'user_address.state_id')
                ->leftjoin('cities', 'cities.id', 'user_address.city_id')
                ->orderBy('id', 'DESC')->first();
        }
        return $adress;
    }

}
