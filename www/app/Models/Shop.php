<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo};


class Shop extends Model
{
    use HasFactory;

    //
        protected $fillable = ['name','slug'];

        public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

        public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

}
