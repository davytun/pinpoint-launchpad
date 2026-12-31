<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One founder answer to one question from config/assessment_questionnaire.php. */
class AssessmentAnswer extends Model
{
    protected $fillable = ['founder_id', 'question_key', 'answer'];
}
