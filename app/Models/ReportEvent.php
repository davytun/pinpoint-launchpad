<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ReportEvent extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = ['report_id', 'event', 'actor_type', 'actor_id', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }
}
