<?php

namespace App\Controllers\Site;

use App\Controllers\BaseController;

class LandingController extends BaseController
{
    public function index()
    {
        return view('site/landing');
    }
}
