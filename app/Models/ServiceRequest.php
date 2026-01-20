<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    use HasFactory;
    protected $fillable = [
        'admin_commission'
    ];

    protected $guarded = [];
    
    protected $appends  = ['voice_message_url'];

    protected $casts = [
        'created_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }

    public function serviceRequestImages()
    {
        return $this->hasMany('App\Models\ServiceRequestImage', 'service_request_id');
    }

    function store()
    {
        return $this->belongsTo('App\Models\User', 'store_id');
    }

    public function getStatusText()
    {
        return service_store_status($this->status);
    }

    public function serviceImage(){
        return $this->hasMany('App\Models\ServiceRequestImage', 'service_request_id')->get();
    }
    public function getVoiceMessageUrlAttribute(){
        return get_uploaded_image_url( $this->voice_message, 'service_image_upload_dir', 'placeholder.png' );
    }
}
