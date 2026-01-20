<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GroundBookingCart extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function vendor()
    {
        return $this->belongsTo(VendorModel::class, 'vendor_id');
    }

    public function ground()
    {
        return $this->belongsTo(ReservationProduct::class, 'ground_id');
    }

    public function slot()
    {
        return $this->belongsTo(ReservationProductTimeSlot::class, 'slot_id');
    }
    
    public function slot_list(){
        $slotsIDS = ($this->slot_id_list) ? explode(",",$this->slot_id_list) : [];
        return ReservationProductTimeSlot::whereIn('id',$slotsIDS)->get();
    }
}
