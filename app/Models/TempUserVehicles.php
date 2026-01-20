<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempUserVehicles extends Model
{
    use HasFactory;
    protected $table = "temp_user_vehicles";
    protected $primaryKey = "id";

    protected $guarded = [];

    public function getVehicleType($id)
    {
        switch ($id) {
            case 1:
                return 'MotorCycle';
            case 2:
                return 'Pickup';
            case 3:
                return 'Normal';
            case 4:
                return 'Big Truck';
            case 5:
                return 'Medium Truck';
            default:
                return 'Unknown';
        }
    }
    public function vehicle_deligate()
    {
        return $this->hasOne(DeligateModel::class, 'id','vehicle_type');
    }
    // public function getVehicleFrontAttribute($value){
    //     return 'https://1805025482.rsc.cdn77.org/vehicle/'.$value;
    // }
    // public function getVehicleBackAttribute($value){
    //     return 'https://1805025482.rsc.cdn77.org/vehicle/'.$value;
    // }
    // public function getVehicleRegistrationAttribute($value){
    //     return 'https://1805025482.rsc.cdn77.org/vehicle/'.$value;
    // }
    // public function getDrivingLicenseAttribute($value){
    //     return 'https://1805025482.rsc.cdn77.org/vehicle/'.$value;
    // }
}
