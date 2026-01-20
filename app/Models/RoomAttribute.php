<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RoomAttribute extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'room_attribute_bridges', 'room_attribute_id', 'room_id');
    }

    public static function sort_item($item = [])
    {
        if (!empty($item)) {
            DB::beginTransaction();
            try {
                $i = 0;
                foreach ($item as $key) {
                    RoomAttribute::where('id', $key)
                        ->update(['sort_order' => $i]);
                    $i++;
                }
                DB::commit();
                return 1;
            } catch (\Exception $e) {
                DB::rollback();
                return 0;
            }
        } else {
            return 0;
        }
    }
}
