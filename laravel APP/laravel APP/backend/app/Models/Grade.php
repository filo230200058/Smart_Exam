<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = ['submission_id', 'score', 'max_score', 'percentage', 'letter_grade', 'remarks'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
