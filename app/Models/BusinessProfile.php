<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['started_at' => 'date', 'default_min_stock' => 'float'];
    }
}
