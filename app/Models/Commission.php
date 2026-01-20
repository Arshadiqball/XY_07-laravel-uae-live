<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Commission extends Model
{
    use SoftDeletes;
    protected $table = 'commissions';
    protected $fillable = ['commission_type', 'commission_value', 'vendor_id', 'amount_from', 'amount_to'];
    /**
     * Accessor for the commission_type_label attribute.
     *
     * @return string
     */
    public function getCommissionTypeLabelAttribute()
    {
        return $this->commission_type == 1 ? 'Percentage' : ($this->commission_type == 2 ? 'Amount' : 'Unknown');
    }

    /**
     * Append custom attributes to the model's array and JSON output.
     *
     * @var array
     */
    protected $appends = ['commission_type_label'];

    public function user()
    {
        return $this->belongsTo(VendorModel::class, 'vendor_id');
    }
}
