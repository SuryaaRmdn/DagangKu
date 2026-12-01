<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    public static function record(string $action, string $entityType, ?int $entityId, string $description): self
    {
        return static::create([
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
        ]);
    }
}
