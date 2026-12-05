<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAnswer extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['value' => 'json', 'correct' => 'boolean'];
}
