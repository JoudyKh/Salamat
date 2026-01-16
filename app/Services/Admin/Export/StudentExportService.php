<?php

namespace App\Services\Admin\Export;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use App\Exports\StudentsExport;
use App\Exports\StudentActivityExport;

class StudentExportService
{
    
    // public function exportStudents(Request $request): string
    // {
    //     $type = $request->input('type', 'pdf');
    //     $filename = 'students_export_' . now()->format('Ymd_His');

    //     $students = $this->filterStudentsFromRequest($request);

    //     if ($type === 'pdf') {
    //         $pdf = Pdf::loadView('exports.students', ['students' => $students]);
    //         Storage::put("public/reports/{$filename}.pdf", $pdf->output());
    //         return Storage::url("public/reports/{$filename}.pdf");
    //     }

    //     Excel::store(new StudentsExport($students), "public/reports/{$filename}.xlsx");
    //     return Storage::url("public/reports/{$filename}.xlsx");
    // }

   
    protected function filterStudentsFromRequest(Request $request): Collection
    {
        if ($request->boolean('all_students')) {
            return User::filterStudents([])->get();
        }

        if ($request->filled('section_id')) {
            return User::whereHas('studentCourses', function ($q) use ($request) {
                $q->where('section_id', $request->section_id);
            })->get();
        }

        if ($request->filled('grade_id')) {
            return User::filterStudents(['grade_id' => $request->grade_id])->get();
        }

        return User::filterStudents($request->only([
            'full_name', 'username', 'father_name', 'mother_name',
            'phone_number', 'city_id', 'gender', 'grade_id'
        ]))->get();
    }

    // public function exportStudentActivity(User $student, string $type = 'pdf'): string
    // {
    //     $data = [
    //         'student' => $student,
    //         'courses' => $student->studentCourses()->with('parent')->get(),
    //         'exams' => $student->studentExams()->with('exam')->get(),
    //         'points' => $student->studentPointHistory()->latest()->get(),
    //     ];

    //     if ($type === 'pdf') {
    //         $pdf = Pdf::loadView('exports.student_activity', $data);
    //         $fileName = 'activity_report_' . $student->id . '.pdf';
    //         Storage::put('public/reports/' . $fileName, $pdf->output());
    //         return Storage::url('public/reports/' . $fileName);
    //     }

    //     $fileName = 'activity_report_' . $student->id . '.xlsx';
    //     Excel::store(new StudentActivityExport($data), 'public/reports/' . $fileName);
    //     return Storage::url('public/reports/' . $fileName);
    // }




    
    public function downloadStudents(Request $request)
    {
        $type = $request->input('type', 'pdf');
        $students = $this->filterStudentsFromRequest($request);

        if ($type === 'pdf') {
            $pdf = Pdf::loadView('exports.students', ['students' => $students]);
            return response()->streamDownload(
                fn() => print($pdf->output()),
                'students_export_' . now()->format('Ymd_His') . '.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }

        return Excel::download(new StudentsExport($students), 'students_export_' . now()->format('Ymd_His') . '.xlsx');
    }

   
    public function downloadStudentActivity(User $student, string $type = 'pdf')
    {
        $student->load([
            'grade',
            'studentCourses.lessons',    
            'studentCourses.teachers',     
            'studentExams.exam',         
            'studentPointHistory',
        ]);
    
        $data = [
            'student' => $student,
            'courses' => $student->studentCourses,
            'exams' => $student->studentExams,
            'points' => $student->studentPointHistory->sortByDesc('created_at'),
        ];
    
        if ($type === 'pdf') {
            $pdf = Pdf::loadView('exports.student_activity', $data);
            return response()->streamDownload(
                fn() => print($pdf->output()),
                'activity_report_' . $student->id . '_' . now()->format('Ymd_His') . '.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }
    
        return Excel::download(new StudentActivityExport($data), 'activity_report_' . $student->id . '_' . now()->format('Ymd_His') . '.xlsx');
    }
    

}
