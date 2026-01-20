<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholeSaleRequests extends Model
{
    use HasFactory;
    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }

    function store()
    {
        return $this->belongsTo('App\Models\User', 'store_id');
    }

    function product()
    {
        return $this->belongsTo('App\Models\WholeSaleProducts', 'product_id');
    }

    public function getStatusText()
    {
        return wholesale_store_status($this->request_status);
    }
}
