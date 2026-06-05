<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ExamAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
    
    protected static function boot()
    {
        parent::boot();
        
        static::deleting(function ($attachment) {
            if ($attachment->file_path && Storage::disk('public')->exists($attachment->file_path)) {
                Storage::disk('public')->delete($attachment->file_path);
            }
        });
    }
}
