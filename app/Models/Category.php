<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
