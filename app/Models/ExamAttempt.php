<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    public const LABELS = ['working' => 'Sedang mengerjakan', 'submitted' => 'Selesai', 'expired' => 'Waktu habis'];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['snapshot', 'identity_hash'];

    protected $casts = ['snapshot' => 'array', 'started_at' => 'datetime', 'deadline' => 'datetime', 'submitted_at' => 'datetime', 'late' => 'boolean'];

    public function answers()
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function durationSeconds(): int
    {
        return (int) $this->started_at->diffInSeconds($this->submitted_at ?? now(), true);
    }
}
