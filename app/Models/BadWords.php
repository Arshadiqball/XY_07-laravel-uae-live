<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BadWords extends Model
{
    use HasFactory;
    public $fillable = [
        'word',
        'created_at',
        'updated_at'
    ];

}
