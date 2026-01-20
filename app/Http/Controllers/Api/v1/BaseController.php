<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponsesTrait;
use Illuminate\Http\Request;

class BaseController extends Controller
{
    use ApiResponsesTrait;
}
