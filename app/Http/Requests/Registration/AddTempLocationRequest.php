<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseRequest;

class AddTempLocationRequest extends BaseRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'location_name' => 'required',
            'lattitude' => 'required',
            'longitude' => 'required',
            'temp_user_id' => 'required|exists:temp_users,id',
        ];
    }

    public function messages()
    {
        return [
            'location_name.required' => 'Location is required',
            'lattitude.required' => 'Latitude is required',
            'longitude.required' => 'Longitude is required',
            'temp_user_id.required' => 'User id is required',
            'temp_user_id.exists' => 'User id is invalid',
        ];
    }
}
