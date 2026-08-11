<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Collection;

class ShopController extends Controller
{
    public function index(): Collection
    {
        return Shop::orderBy('name')->get();
    }

    public function show(Shop $shop): Shop
    {
        return $shop;
    }
}
