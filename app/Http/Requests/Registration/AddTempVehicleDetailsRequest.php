<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class AddTempVehicleDetailsRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'temp_user_id' => 'required|exists:temp_users,id',
            'vehicle_type' => 'required',
            'vehicle_front' => 'image|mimes:jpeg,png,jpg,gif,svg|max:4096',
            'vehicle_back' => 'image|mimes:jpeg,png,jpg,gif,svg|max:4096',
            'vehicle_registration' => 'image|mimes:jpeg,png,jpg,gif,svg|max:4096',
            'driving_license' => 'image|mimes:jpeg,png,jpg,gif,svg|max:4096',
        ];
    }
}
