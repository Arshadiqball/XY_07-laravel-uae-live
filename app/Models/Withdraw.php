<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Withdraw extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'status',
        'reason',
        'transfer_date',
        'fullname',
        'account_holder_name',
        'account_no',
        'bank_name',
        'ifsc'
    ];
    
    use HasFactory;
    protected $guarded = [];

    public const PENDING = 0;
    public const ACCEPTED = 1;
    public const REJECTED = 2;

//    public const TO_BANK = 1;
//    public const TO_WALLET = 2;
//
//    const TransferType = [
//        self::TO_BANK => 'Bank',
//        self::TO_WALLET => 'Wallet',
//    ];

    const TransactionStatus = [
        self::PENDING => 'PENDING',
        self::ACCEPTED => 'ACCEPTED',
        self::REJECTED => 'REJECTED',
    ];

    function transactionStatus()
    {
        return self::TransactionStatus[$this->status];
    }

    protected function getStatusAttribute($value)
    {
        return self::TransactionStatus[$value];
    }


    function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    function userBank()
    {
        return $this->belongsTo(UserBank::class, 'user_bank_id');
    }
}
