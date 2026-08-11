<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    //
    public function index()
    {
        return Booking::all();
    }

    public function show(Booking $booking)
    {
        return $booking;
    }
}
