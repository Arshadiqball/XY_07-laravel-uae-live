<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempVendorUpdateData extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    const PENDING = 0;
    const APPROVED = 1;
    const REJECTED = 2;
    const WITHDRAWN = 3;

    public $casts = [
        'data' => 'array'
    ];

    public function getStatusText()
    {
        if ($this->status == self::PENDING) {
            $status = 'Pending';
        }
        if ($this->status == self::APPROVED) {
            $status = 'Approved';
        }
        if ($this->status == self::REJECTED) {
            $status = 'Rejected';
        }
        if ($this->status == self::WITHDRAWN) {
            $status = 'Withdrawn';
        }

        return $status;
    }

    public function getStatusBadge()
    {
        if ($this->status == self::PENDING) {
            $status = '<span class="badge badge-pill badge-primary">Pending</span>';
        }
        if ($this->status == self::APPROVED) {
            $status = '<span class="badge badge-pill badge-light-success">Approved</span>';
        }
        if ($this->status == self::REJECTED) {
            $status = '<span class="badge badge-pill badge-light-danger">Rejected</span>';
        }
        if ($this->status == self::WITHDRAWN) {
            $status = '<span class="badge badge-pill badge-light-dark">Withdrawn</span>';
        }

        return $status;
    }

    public function vendor()
    {
        return $this->belongsTo(VendorModel::class, 'user_id', 'id');
    }

    public static function saveData($data, $id)
    {
        $temp = TempVendorUpdateData::create([
            'user_id' => $id,
            'data' => $data,
        ]);

        return $temp;
    }
}
