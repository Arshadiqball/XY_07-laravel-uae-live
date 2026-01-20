<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationProductTimeSlot extends Model
{
    use HasFactory;

    const TYPE_AVAILABLE = 1;
    const TYPE_UNAVAILABLE = 0;

    protected $guarded = ['id'];
    protected $casts = ['unavailable_dates' => 'array'];
    protected $appends = ['slot_value_text'];

    public function scopeAvailableSlots($query)
    {
        return $query->where('type', self::TYPE_AVAILABLE);
    }

    public function scopeUnavailableSlots($query)
    {
        return $query->where('type', self::TYPE_UNAVAILABLE);
    }

    public function getSlotValue()
    {
        return convertIntToTime($this->start_time) . ' - ' . convertIntToTime($this->end_time);
    }
    public function getSlotValueTextAttribute(){
        return convertIntToTime($this->start_time) . ' - ' . convertIntToTime($this->end_time);
    }
}
