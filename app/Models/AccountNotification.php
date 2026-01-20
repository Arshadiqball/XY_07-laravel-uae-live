<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountNotification extends Model
{
    protected $fillable = [
       'user_id','title','message','type','is_read'
    ];
    use HasFactory;

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTypeText()
    {
        $type = $this->type;

        if ($type == 1) {
            return 'User Register';
        } elseif ($type == 2) {
            return 'Product created';
        } else {
            return 'unknown';
        }
    }
}
