<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserVehicle extends Model
{
    use HasFactory;
    protected $table = "user_vehicle";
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
    public function getVehicleFrontAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/vehicle/'.$value;
    }
    public function getVehicleBackAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/vehicle/'.$value;
    }
    public function getVehicleRegistrationAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/vehicle/'.$value;
    }
    public function getDrivingLicenseAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/vehicle/'.$value;
    }
}
