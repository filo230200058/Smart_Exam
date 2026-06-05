<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheatingAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'exam_id',
        'violation_type',
        'confidence_score',
        'screenshot_url',
        'is_reviewed',
        'status',
    ];

    protected $casts = [
        'is_reviewed' => 'boolean',
        'confidence_score' => 'decimal:2',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }
}
