<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ReportSection extends Model
{
    use HasUlids;

    protected $fillable = ['report_id', 'section_key', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }
}
