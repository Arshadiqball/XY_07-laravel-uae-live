<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class RestaurantTables extends Model
{
    use SoftDeletes;
    //
    public function orders()
    {
        return $this->hasMany(OrderModel::class, 'restaurant_table_id', 'id');
    }

    public function createdAt(): Attribute
    {
        return new Attribute(
            set: fn($value) => gmdate('Y-m-d H:i:s', strtotime($value))
        );
    }

    public function updatedAt(): Attribute
    {
        return new Attribute(
            set: fn($value) => gmdate('Y-m-d H:i:s', strtotime($value))
        );
    }

    public function deletedAt(): Attribute
    {
        return new Attribute(
            set: fn($value) => gmdate('Y-m-d H:i:s', strtotime($value))
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
