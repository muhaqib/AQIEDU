<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public const TYPES = ['choice' => 'Pilihan ganda', 'multiple' => 'Pilihan ganda kompleks', 'boolean' => 'Benar atau salah', 'short' => 'Isian singkat', 'essay' => 'Esai'];

    public const DIFFICULTIES = ['basic' => 'Dasar', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];

    protected $guarded = ['id'];

    protected $hidden = ['answer_key'];

    protected $casts = ['answer_key' => 'array', 'active' => 'boolean'];

    public function options()
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }
}
