<?php

namespace App\Models;

use App\Traits\StoreImageTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Room extends Model
{
    use HasFactory, StoreImageTrait;

    protected $guarded = ['id'];

    protected $casts = [
        'images' => 'array',
    ];

    protected static function booted()
    {
        static::addGlobalScope('not_deleted', function (Builder $builder) {
            $builder->where('deleted', 0);
        });
    }

    public function scopeActiveRoomsOnly()
    {
        return $this->where('status', 1);
    }

    public function hotel()
    {
        return $this->belongsTo(User::class, 'hotel_id', 'id');
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'facility_rooms', 'room_id', 'facility_id');
    }

    public function getDefaultImage()
    {
        $images = $this->images;
        if (count($images ?? []) > 0) {
            return  asset(config('global.upload_path') . config('global.product_image_upload_dir') . $images[0]);
        } else {
            return asset('room_default.png');
        }
    }

    public function getFullImagePaths()
    {
        $images = [];
        if (!empty($this->images)) {
            foreach ($this->images as $image) {
                $images[] = url(config('global.upload_path') . config('global.product_image_upload_dir') . $image);
            }
        } else {
            $images[] = asset('room_default.png');
        }

        return $images;
    }

    public function likes()
    {
        return $this->hasMany(RoomLike::class, 'room_id', 'id');
    }

    public function isLiked($user_id)
    {
        if (is_null($user_id) || $user_id == 0) {
            return "0";
        }
        $like = $this->likes()->where('user_id', $user_id)->first();

        if (is_null($like)) {
            return "0";
        }

        return "1";
    }

    public static function manageRoom($validatedData, $id, $request)
    {
        $room = empty($id) ? new Room() : Room::find($id);

        $room->hotel_id = $validatedData['hotel_id'] ?? null;
        $room->title = $validatedData['title'] ?? null;
        $room->regular_price = $validatedData['regular_price'] ?? null;
        $room->sale_price = $validatedData['sale_price'] ?? null;
        $room->service_charges = $validatedData['service_charges'] ?? null;
        $room->description = $validatedData['description'] ?? null;

        $imagesList = [];
        if (!empty($room->images)) {
            $imagesList = $room->images;
        }

        for ($i = 0; $i < $validatedData['image_counter']; $i++) {
            if ($file = $request->file("room_image_" . $i)) {
                $file_name = "";
                $imageuploaded = $room->verifyAndStoreImage($request, "room_image_" . $i, config("global.product_image_upload_dir"));
                if ($imageuploaded != "") {
                    $file_name = $imageuploaded;
                }

                $imagesList[] = $file_name;
            }
        }

        if (is_array($imagesList) && count($imagesList) > 0) {
            $room->images = $imagesList;
        }

        $room->save();

        $room->facilities()->sync($validatedData['facility_ids']);

        $res = ['status' => 1, 'message' => $id ? 'Room Detail Updated' : 'Room Added', 'errors' => []];

        return $res;
    }
}
