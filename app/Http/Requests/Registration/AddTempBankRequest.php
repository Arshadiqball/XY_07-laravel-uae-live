<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\BaseRequest;

class AddTempBankRequest extends BaseRequest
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
            'account_no' => 'required',
            'bank_name' => 'required',
            'iban_code'=> 'nullable',
            //'iban_code' => 'required|regex:/\b[A-Z]{2}[0-9]{2}(?:[ ]?[0-9]{4}){4}(?!(?:[ ]?[0-9]){3})(?:[ ]?[0-9]{1,2})?\b/',
        ];
    }

    function messages()
    {
        return [
            'temp_user_id.required' => 'User id is required',
            'temp_user_id.exists' => 'User id is invalid',
            'account_no.required' => 'Account number is required',
            'bank_name.required' => 'Bank name is required',
            'iban_code.required' => 'IBAN code is required',
            //'iban_code.regex' => 'IBAN code format is invalid',
        ];
    }


}
