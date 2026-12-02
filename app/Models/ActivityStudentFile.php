<?php

namespace App\Models;

use App\Models\Concerns\HasPreviewableFile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['activity_student_id', 'original_name', 'path', 'mime', 'size'])]
class ActivityStudentFile extends Model
{
    use HasPreviewableFile;

    public const DISK = 'local';

    public function activityStudent(): BelongsTo
    {
        return $this->belongsTo(ActivityStudent::class);
    }
}
