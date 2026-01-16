<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsExport implements FromCollection, WithHeadings
{
    protected Collection $students;

    public function __construct(Collection $students)
    {
        $this->students = $students;
    }

    public function collection(): Collection
    {
        return $this->students->map(function (User $student) {
            return [
                'ID' => $student->id,
                'Full Name' => $student->full_name,
                'Username' => $student->username,
                'Grade' => optional($student->grade)->name,
                'Phone Number' => $student->phone_number,
                'Family Phone Number' => $student->family_phone_number,
                'Email' => $student->email,
                'City' => optional($student->city)->name,
                'Location' => $student->location,
                'Gender' => $student->gender,
                'Father Name' => $student->father_name,
                'Mother Name' => $student->mother_name,
                'Birth Date' => $student->birth_date,
                'Points' => $student->points,
                'Is Active' => $student->is_active ? 'Yes' : 'No',
                'Is Banned' => $student->is_banned ? 'Yes' : 'No',
                'Email Verified At' => $student->email_verified_at,
                'Last Active At' => $student->last_active_at,
                'Registered At' => optional($student->created_at)->format('Y-m-d'),
                'Updated At' => optional($student->updated_at)->format('Y-m-d'),
                'Deleted At' => optional($student->deleted_at)->format('Y-m-d'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Full Name',
            'Username',
            'Grade',
            'Phone Number',
            'Family Phone Number',
            'Email',
            'City',
            'Location',
            'Gender',
            'Father Name',
            'Mother Name',
            'Birth Date',
            'Points',
            'Is Active',
            'Is Banned',
            'Email Verified At',
            'Last Active At',
            'Registered At',
            'Updated At',
            'Deleted At',
        ];
    }
}
