<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupons extends Model
{
    use HasFactory;

    const AppliedToCategory = 1;
    const AppliedToProducts = 2;
    const AppliedToFoodCategory = 3;
    const AppliedToFoodProducts = 4;
    const AppliedToHotels = 7;
    const AppliedToChalets = 6;

    protected $table = "coupon";

    public $timestamps = false;

    public function getAppliedToText()
    {
        $text = "N/A";

        if ($this->applied_to == '1') {
            $text = 'Category';
        } elseif ($this->applied_to == '2') {
            $text = 'Product';
        } elseif ($this->applied_to == '3') {
            $text = 'Food Category';
        } elseif ($this->applied_to == '4') {
            $text = 'Food Product';
        } elseif ($this->applied_to == '5') {
            $text = 'Hotel Reservation';
        } elseif ($this->applied_to == '6') {
            $text = 'Chalets Reservation';
        }elseif ($this->applied_to == '7') {
            $text = 'Hotels';
        }

        return $text;
    }
}
