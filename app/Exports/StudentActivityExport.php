<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Carbon\Carbon;

class StudentActivityExport implements FromArray, WithHeadings
{
    protected User $student;
    protected $courses;
    protected $exams;
    protected $points;

    public function __construct(array $data)
    {
        $this->student = $data['student'];
        $this->courses = $data['courses'];
        $this->exams = $data['exams'];
        $this->points = $data['points'];
    }

    public function array(): array
    {
        $rows = [];

        $rows[] = ['معلومات الطالب الأساسية'];
        $rows[] = ['الاسم الكامل', $this->student->full_name];
        $rows[] = ['اسم المستخدم', $this->student->username];
        $rows[] = ['البريد الإلكتروني', $this->student->email];
        $rows[] = ['الهاتف', $this->student->phone_number];
        $rows[] = ['هاتف العائلة', $this->student->family_phone_number];
        $rows[] = ['الصف', optional($this->student->grade)->name];
        $rows[] = ['المدينة', optional($this->student->city)->name];
        $rows[] = ['تاريخ الميلاد', $this->student->birth_date ? Carbon::parse($this->student->birth_date)->format('Y-m-d') : ''];
        $rows[] = ['الجنس', $this->student->gender];
        $rows[] = ['الحالة (نشط/محظور)', $this->student->is_active ? 'نشط' : ($this->student->is_banned ? 'محظور' : 'غير نشط')];
        $rows[] = [
            'تاريخ التسجيل',
            ($this->student->created_at && strtotime($this->student->created_at) !== false)
                ? \Carbon\Carbon::parse($this->student->created_at)->format('Y-m-d H:i')
                : ''
        ];
        
        $rows[] = [
            'آخر نشاط',
            ($this->student->last_active_at && strtotime($this->student->last_active_at) !== false)
                ? \Carbon\Carbon::parse($this->student->last_active_at)->format('Y-m-d H:i')
                : ''
        ];
        
        $rows[] = ['وصف', $this->student->description ?? ''];
        $rows[] = ['اسم الأب', $this->student->father_name ?? ''];
        $rows[] = ['اسم الأم', $this->student->mother_name ?? ''];
        $rows[] = [];

        $rows[] = ['الكورسات المشترك بها'];
        $rows[] = [
            'اسم الكورس',
            'الوصف',
            'السعر',
            'هل مجاني؟',
            'هل مميز؟',
            'المتطلبات',
            'رابط الفيديو التعريفي',
            'عدد الدروس',
            'الوقت الكلي للدروس',
            'أسماء المعلمين'
        ];
           foreach ($this->courses as $course) {
            $teacherNames = $course->teachers->pluck('full_name')->implode(', ');
        
            $rows[] = [
                'اسم الكورس'           => $course->name,
                'الوصف'                => $course->description ?? '',
                'السعر'                => $course->price ?? '',
                'هل مجاني؟'            => $course->is_free ? 'نعم' : 'لا',
                'هل مميز؟'             => $course->is_special ? 'نعم' : 'لا',
                'المتطلبات'             => $course->requirements ?? '',
                'رابط الفيديو التعريفي' => $course->intro_video ?? '',
                'عدد الدروس'           => $course->lessons_count ?? $course->lessons->count(),
                'الوقت الكلي للدروس'    => $course->total_lessons_time ?? '',
                'أسماء المعلمين'       => $teacherNames,
            ];
        }
        
        $rows[] = [];

        $rows[] = ['سجل النقاط'];
        $rows[] = ['النقاط', 'النقاط بعد التحديث', 'السبب', 'التاريخ'];
        foreach ($this->points as $point) {
            $rows[] = [
                $point->points,
                $point->points_after,
                $point->reason,
                $point->created_at ? $point->created_at->format('Y-m-d H:i') : '',
            ];
        }
        $rows[] = [];

        $rows[] = ['نتائج الامتحانات'];
        $rows[] = ['اسم الامتحان', 'الوصف', 'الدرجة', 'الدرجة الكلية', 'نسبة النجاح', 'تاريخ البداية', 'تاريخ النهاية', 'اجتاز'];
        foreach ($this->exams as $exam) {
            $startDate = $exam->start_date;
            $endDate = $exam->end_date;
        
            $startFormatted = ($startDate && strtotime($startDate) !== false) ? Carbon::parse($startDate)->format('Y-m-d H:i') : '';
            $endFormatted = ($endDate && strtotime($endDate) !== false) ? Carbon::parse($endDate)->format('Y-m-d H:i') : '';
        
            $rows[] = [
                $exam->exam->name ?? $exam->name ?? '',
                $exam->exam->description ?? $exam->description ?? '',
                $exam->degree ?? '',
                $exam->total_degree ?? '',
                $exam->exam_pass_percentage ?? '',
                $startFormatted,
                $endFormatted,
                ($exam->degree !== null && $exam->total_degree > 0 && ($exam->degree / $exam->total_degree * 100) >= ($exam->exam_pass_percentage ?? 0)) ? 'نعم' : 'لا',
            ];
        }
        

        return $rows;
    }

    public function headings(): array
    {
        return [];
    }
}
