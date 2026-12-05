<?php

namespace App\Http\Controllers;

use App\Support\PortalCache;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', PortalCache::homeData());
    }
}
