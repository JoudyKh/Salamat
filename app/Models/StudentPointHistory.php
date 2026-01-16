<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class StudentPointHistory extends Model
{
    use HasFactory;

    protected $table = 'students_point_history';

    protected $fillable = [
        'points',
        'points_after',
        'reason',
        'student_id',
    ];

   
    public function student()
    {
        return $this->belongsTo(User::class);
    }
}
