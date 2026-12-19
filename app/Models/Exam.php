<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['password_hash'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean', 'show_score' => 'boolean', 'require_number' => 'boolean', 'shuffle_questions' => 'boolean'];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function classes()
    {
        return $this->hasMany(ExamClass::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isLearning(): bool
    {
        return $this->mode === 'learning';
    }

    public function isGame(): bool
    {
        return $this->mode === 'game';
    }

    public function questionLimit(): ?int
    {
        return $this->question_limit ?? ($this->isGame() ? 20 : null);
    }

    public function playableQuestions()
    {
        $questions = $this->questions()->where('active', true);

        return $this->isGame() ? $questions->where('type', '!=', 'essay') : $questions;
    }

    public function status(): string
    {
        if (! $this->active) {
            return 'Nonaktif';
        }
        if (now()->lt($this->starts_at)) {
            return 'Terjadwal';
        }

        return now()->lt($this->ends_at) ? 'Berlangsung' : 'Berakhir';
    }
}
