<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];
}
