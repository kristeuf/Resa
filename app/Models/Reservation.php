<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone',
        'purchase_order', 'product_id', 'created_by', 'shop_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation) {
            if (blank($reservation->created_by) && auth()->check()) {
                $reservation->created_by = auth()->id();
            }

            // Un administrateur n'est pas forcément rattaché à une boutique :
            // dans ce cas shop_id doit être fourni explicitement par le formulaire.
            if (blank($reservation->shop_id) && auth()->check()) {
                $reservation->shop_id = auth()->user()->shop_id;
            }
        });
    }

    /**
     * Restreint la requête à la boutique de l'utilisateur, sauf pour un
     * administrateur qui voit l'ensemble du réseau.
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && ! $user->is_admin && $user->shop_id) {
            $query->where('shop_id', $user->shop_id);
        }

        return $query;
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ReservationComment::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
