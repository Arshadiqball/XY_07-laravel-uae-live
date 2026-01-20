<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDeligateServiceImages extends Model
{
    use HasFactory;
    public $appends = ['processed_image_url'];
    public $hidden =['deleted_at'];
    
    public function getProcessedImageUrlAttribute(){
        return get_uploaded_image_url($this->image_file_name,'service_image_upload_dir');
    }
}
