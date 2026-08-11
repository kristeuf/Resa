<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    //
    public function index()
    {
        return Shop::all();
    }

    public function show(Shop $shop)
    {
        return $shop;
    }

}
