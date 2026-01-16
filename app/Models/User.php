<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Constants\Constants;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [

        'username',
        'email',
        'father_name',
        'mother_name',
        'description',

        'phone_number',
        'family_phone_number',
          'points',
        // 'phone_number_country_code',
        // 'family_phone_number_country_code',

        'email_verified_at',
        'password',
        'last_active_at',

        'location',
        'full_name',
        'birth_date',

        'city_id',
        'grade_id',
        'is_active',
        'is_banned',
        //new
        'gender',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'pivot',
        'images',

    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected $appends = [
        'image','devices_count'
    ];


    public function getDevicesCountAttribute()
    {
        if ($this->relationLoaded('devices')) {
            return $this->devices->count();
        }

        return $this->devices()->count();
    }


    public function getImageAttribute()
    {
        if (!$this->relationLoaded('images')) {
            return null;
        }
        $firstImage = $this->images()->first();
        return $firstImage ? $firstImage->image : null;
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function images()
    {
        return $this->hasMany(UserImage::class);
    }

    public function fcmTokens()
    {
        return $this->hasMany(UserFcmToken::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function isStudent()
    {
        return $this->hasRole(Constants::STUDENT_ROLE);
    }

    // public function isTeacher()
    // {
    //     return $this->hasRole(Constants::TEACHER_ROLE);
    // }

    public function teacherCourses(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'course_teacher', 'teacher_id', 'course_id');
    }

    public function studentExams(): HasMany
    {
        return $this->hasMany(StudentExam::class, 'student_id');
    }
    public function studentSectionsPivotTable(): HasMany
    {
        return $this->hasMany(SectionStudent::class, 'student_id');
    }
    public function studentLessonsPivotTable(): HasMany
    {
        return $this->hasMany(LessonStudent::class, 'student_id');
    }

    public function studentCourses(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'section_student', 'student_id', 'section_id')
            ->withPivot(['created_at']);

    }

    //this didnt work with eager loading ->load('courses') ;
    public function courses(): BelongsToMany
    {
        if ($this->isTeacher()) {
            return $this->teacherCourses();
        } elseif ($this->isStudent()) {
            return $this->studentCourses();
        }

        throw new \Exception('User is neither a student nor a teacher.');
    }

    public function subscriptionRequests()
    {
        return $this->hasMany(SubscriptionRequest::class);
    }
    public function sections()
    {
        return $this->belongsToMany(Section::class, 'section_student', 'student_id', 'section_id')->withTimestamps();
    }
    public function scopeWithTopStudentsQuery($builder, $orderBy = [], $studentExamOrder = 'ASC', $allAttempts = false)
    {
        $builder
            ->leftJoinSub(
                DB::table('student_exams as last_student_exams')
                    ->join('exams', 'last_student_exams.exam_id', '=', 'exams.id')
                    ->selectRaw("
                last_student_exams.*,
                ROW_NUMBER() OVER (
                    PARTITION BY last_student_exams.student_id, last_student_exams.exam_id
                    ORDER BY last_student_exams.created_at $studentExamOrder
                ) AS row_num
            ")->whereNull('exams.deleted_at'),
                'RankedStudentExams',
                function ($join) use ($allAttempts) {
                    $join->on('RankedStudentExams.student_id', '=', 'users.id')
                        ->when(!$allAttempts, function ($query) {
                            $query->where('RankedStudentExams.row_num', '=', 1);
                        });
                }
            )
            ->whereNull('users.deleted_at')
            ->selectRaw('
            users.id,
            users.is_banned,
            users.location,
            users.full_name,
            users.description,
            users.birth_date,
            grade_id,
            users.username,
            users.email,
            users.city_id,
            users.phone_number,
            users.family_phone_number,
            users.email_verified_at,
            users.password,
            users.is_active,
            users.last_active_at,
            users.father_name,
            users.mother_name,
            users.is_hidden,
            users.created_at,
            users.updated_at,
            users.deleted_at,
            CASE
                WHEN COUNT(RankedStudentExams.id) = 0 THEN 0
                ELSE (
                    AVG(
                        CASE
                            WHEN RankedStudentExams.total_degree = 0 THEN 0
                            ELSE (
                                (RankedStudentExams.degree / RankedStudentExams.total_degree)
                            )
                        END
                    ) * 100
                )
            END  AS total_avg,

            SUM(
                CASE
                    WHEN RankedStudentExams.total_degree > 0
                      AND RankedStudentExams.degree IS NOT NULL
                      AND RankedStudentExams.start_date IS NOT NULL
                      AND RankedStudentExams.end_date IS NOT NULL
                      AND ((RankedStudentExams.degree * 100) / RankedStudentExams.total_degree) >= RankedStudentExams.exam_pass_percentage
                    THEN 1
                    ELSE 0
                END
            ) AS solved_exams_count,

            SUM(
                CASE
                    WHEN
                        (
                            RankedStudentExams.total_degree IS NOT NULL
                            AND RankedStudentExams.start_date IS NOT NULL
                            AND ((RankedStudentExams.degree * 100) / RankedStudentExams.total_degree) < RankedStudentExams.exam_pass_percentage
                        )

                    THEN 1
                    ELSE 0
                END
            ) AS failed_exams_count,

            (
                SELECT COUNT(*) FROM student_exams t_student_exams
                WHERE t_student_exams.student_id = users.id
            ) AS attempts_count_sum,

            ROW_NUMBER() OVER (
                ORDER BY
                    COUNT(
                        CASE
                            WHEN RankedStudentExams.total_degree > 0
                              AND RankedStudentExams.degree IS NOT NULL
                              AND RankedStudentExams.start_date IS NOT NULL
                              AND RankedStudentExams.end_date IS NOT NULL
                              AND ((RankedStudentExams.degree * 100) / RankedStudentExams.total_degree) >= RankedStudentExams.exam_pass_percentage
                            THEN 1
                            ELSE NULL
                        END
                    ) DESC,
                    CASE
                        WHEN COUNT(RankedStudentExams.id) = 0 THEN 0
                        ELSE (
                            AVG(
                                CASE
                                    WHEN RankedStudentExams.total_degree = 0 THEN 0
                                    ELSE (
                                        (RankedStudentExams.degree / RankedStudentExams.total_degree)
                                    )
                                END
                            )
                        )
                    END DESC,
                    (
                        SELECT COUNT(*) FROM student_exams last_student_exams
                        WHERE last_student_exams.student_id = users.id
                    ) ASC
            ) AS top_rank
        ')
            ->groupBy(
                'users.id',
                'users.location',
                'users.full_name',
                'users.description',
                'users.birth_date',
                'users.username',
                'users.email',
                'users.city_id',
                'users.father_name',
                'users.mother_name',
                'users.phone_number',
                'users.family_phone_number',
                'users.email_verified_at',
                'users.password',
                'users.is_active',
                'users.last_active_at',
                'users.is_hidden',
                'users.is_banned',
                'grade_id',
                'users.created_at',
                'users.updated_at',
                'users.deleted_at',
            );

        order_by_fields($builder, $orderBy);
    }


    public function studentPointHistory(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentPointHistory::class, 'student_id');
    }


    public function scopeFilterStudents($query, array $filters)
    {
        // Log::info('Applying student filters', $filters); 
    
        $query->whereHas('roles', function ($q) {
            $q->where('name', \App\Constants\Constants::STUDENT_ROLE);
        });


        if (!empty($filters['birth_day']) || !empty($filters['birth_month']) || !empty($filters['birth_year'])) {
            $query->whereNotNull('birth_date');
        
            if (!empty($filters['birth_day']) && is_numeric($filters['birth_day'])) {
                $query->whereDay('birth_date', $filters['birth_day']);
                Log::debug('Filter: birth_day', ['value' => $filters['birth_day']]);
            }
        
            if (!empty($filters['birth_month']) && is_numeric($filters['birth_month'])) {
                $query->whereMonth('birth_date', $filters['birth_month']);
                Log::debug('Filter: birth_month', ['value' => $filters['birth_month']]);
            }
        
            if (!empty($filters['birth_year']) && is_numeric($filters['birth_year'])) {
                $query->whereYear('birth_date', $filters['birth_year']);
                Log::debug('Filter: birth_year', ['value' => $filters['birth_year']]);
            }
        }
    
        if (!empty($filters['full_name'])) {
            $query->where('full_name', 'like', '%' . $filters['full_name'] . '%');
            // Log::debug('Filter: full_name', ['value' => $filters['full_name']]);
        }
    
        if (!empty($filters['father_name'])) {
            $query->where('father_name', 'like', '%' . $filters['father_name'] . '%');
            // Log::debug('Filter: father_name', ['value' => $filters['father_name']]);
        }
    
        if (!empty($filters['mother_name'])) {
            $query->where('mother_name', 'like', '%' . $filters['mother_name'] . '%');
            // Log::debug('Filter: mother_name', ['value' => $filters['mother_name']]);
        }
    
        if (!empty($filters['username'])) {
            $query->where('username', 'like', '%' . $filters['username'] . '%');
            // Log::debug('Filter: username', ['value' => $filters['username']]);
        }
    
        if (!empty($filters['city_id'])) {
            $query->where('city_id', $filters['city_id']);
            // Log::debug('Filter: city_id', ['value' => $filters['city_id']]);
        }

        if (!empty($filters['gender'])) {
            $query->where('gender', $filters['gender']); 
        }
    
        if (!empty($filters['phone_number'])) {
            $query->where('phone_number', 'like', '%' . $filters['phone_number'] . '%');
            // Log::debug('Filter: phone_number', ['value' => $filters['phone_number']]);
        }
    
        if (!empty($filters['grade_id'])) {
            $query->where('grade_id', $filters['grade_id']);
            // Log::debug('Filter: grade_id', ['value' => $filters['grade_id']]);
        }
    
        return $query;
    }
    

    
}
