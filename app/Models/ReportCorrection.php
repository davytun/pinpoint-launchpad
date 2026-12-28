<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ReportCorrection extends Model
{
    use HasUlids;

    protected $fillable = ['report_id', 'founder_id', 'body', 'status', 'response', 'responded_by', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }
}
