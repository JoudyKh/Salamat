<?php

namespace App\Services\General\Lesson;

use Carbon\Carbon;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Models\Lesson;
use App\Models\Section;
use App\DTOs\ExamResultDto;
use App\Models\StudentExam;
use App\Constants\Constants;
use Illuminate\Http\Request;
use App\Models\LessonStudent;
use App\Models\SectionStudent;
use App\Models\CertificateRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ExamResource;
use App\Http\Resources\LessonResource;
use App\Http\Resources\Section\CourseResource;
use App\Http\Resources\Section\SectionResource;
use App\Http\Resources\CertificateRequestResource;
use App\Services\General\Storage\File\FileService;
use App\Services\App\StudentExam\ExamResultService;
use App\Http\Requests\Api\General\Lesson\GetLessonRequest;

class LessonService
{
    public function __construct(
        protected FileService $filesService,
        protected ExamResultService $examResultService
    ) {
    }

    public function getFreeLessons(Section &$parentSection)
    {
        if ($parentSection->type != Constants::SECTION_TYPE_COURSES) {
            throw new \Exception('section is not courses , type error');
        }

        $lessons = Lesson::query();

        $lessons
            ->join('lesson_section', 'lessons.id', '=', 'lesson_section.lesson_id')
            ->join('sections', 'sections.id', '=', 'lesson_section.section_id')
            ->where('sections.parent_id', $parentSection->id)
            ->where('lessons.is_free', request()->boolean('is_free', true))
            ->select(['lessons.*', DB::raw('1 as is_open')]);

        return success(LessonResource::collection($lessons->paginate(config('app.pagination_limit'))));
    }

    public function getAll(Request &$request, string|int $parentSectionId)
    {
        $studentId = auth('sanctum')->id();
        $extraData = [];
        $lessons = Lesson::with(['exam']);

        $lessons
            ->where('lessons.section_id', $parentSectionId)
            ->orderBy('lessons.lesson_order')
            ->orderByDesc('lessons.created_at');


        $section = Section::with([
            'teachers',
            'parentSection.parentSection'
        ])
            ->withSubSectionLessonTimes()
            ->findOrFail($parentSectionId);

        $extraData['parent_section'] = CourseResource::make($section);

        if ($studentId and !request()->is('*admin*')) {

            $certificate = CertificateRequest::where([
                'student_id' => $studentId,
                'course_id' => $parentSectionId,
            ])
                ->first();

            $extraData['certificate'] = $certificate ? CertificateRequestResource::make($certificate) : null;

            $extraData['final_exam_id'] = null;

            $extraData['can_solve_final_exam'] =
                $extraData['can_apply_for_certificate'] = false;

            $lastLessonIsOpen =
                $lastLessonIsSolved =
                $lastExamIsSolved = false;

            $final_exam = Exam::with([
                // 'questions',
                'studentExams' => function ($query) use ($studentId) {
                    $query->where('student_exams.student_id', $studentId)
                        ->orderByDesc('created_at');
                }
            ])->where([
                        'model_id' => $parentSectionId,
                        'model_type' => Section::class,
                    ])->first();


            $lastLesson = Lesson::with([
                'exam',
                'exam.studentExams' => function ($query) use ($studentId) {
                    $query->where('student_exams.student_id', $studentId)
                        ->orderByDesc('created_at');
                },
                'lessonStudents' => function ($query) use ($studentId) {
                    $query->where('lesson_student.student_id', $studentId);
                }
            ])
                ->where('lessons.section_id', $section?->id)
                ->orderByDesc('lessons.lesson_order')//the orders in reverse because i use first method
                ->orderByDesc('lessons.created_at')
                ->first();

            if ($lastLesson) {
                if ($lastLesson?->lessonStudents?->count() > 0) {
                    $lastLessonIsOpen = true;
                }
                if ($lastLessonIsOpen) {
                    if (Lesson::isPassedLesson($lastLesson)) {
                        $lastLessonIsSolved = true;
                    }
                }

                if ($lastLessonIsSolved and $final_exam) {
                    $studentExam = $final_exam->studentExams->where('student_id', $studentId)->first();

                    $lastExamIsSolved = StudentExam::isPassedTheExam($studentExam);
                }

                $extraData['final_exam'] = $final_exam ? ExamResource::make($final_exam) : null;
                $extraData['final_exam_id'] = $final_exam?->id;
                $extraData['can_solve_final_exam'] = $lastLessonIsSolved;
                $extraData['can_apply_for_certificate'] =
                    (
                        $lastLessonIsOpen
                        and $lastLessonIsSolved
                        and (!$final_exam or ($final_exam?->questions?->count() === 0) or $lastExamIsSolved)
                    );
            }
        }

        $getFun = $request->boolean('get') ? 'get' : 'paginate';

        // Lesson::loadLessonStudentArray();
        $lessonIds = Lesson::loadLessonStudentArray();
        // \Log::info('Loaded lessonStudentArray:', $lessonIds);


        if (Section::isSubscribed($section->id)) {
            app()->instance('first_lesson_id', instance: Section::getFirstLesson($section)?->id);
            app()->instance('subscribed', true);

        }

        if ($request->boolean('separated')) {
            $lessonsQueryClone = clone $lessons;

            if ($getFun == 'get') {
                $data['free_lessons'] = $lessons->where('is_free', 1)->$getFun();
                $data['paid_lessons'] = $lessonsQueryClone->where('is_free', 0)->$getFun();
            } else {
                $data['free_lessons'] = $lessons->where('is_free', 1)->$getFun(config('app.pagination_limit'));
                $data['paid_lessons'] = $lessonsQueryClone->where('is_free', 0)->$getFun(config('app.pagination_limit'));
            }
        } else {
            if ($getFun == 'get') {
                $lessons = $lessons->$getFun();
            } else {
                $lessons = $lessons->$getFun(config('app.pagination_limit'));
            }
            
            $data = LessonResource::collection($lessons);
        }

        return success($data, 200, $extraData ?? []);
    }

    public function get(Section &$parentSection, Lesson &$lesson, GetLessonRequest &$request)
    {

        $extraData = [];
        $user = User::with(['roles'])->where('id', auth('sanctum')->id())->first();


        $parentSection->loadMissing(['parentSection.parentSection']);


        $extraData['parent_section'] = SectionResource::make($parentSection);


        $subscribed = Section::isSubscribed($lesson->section->id, $user?->id);
        app()->instance('subscribed', $subscribed);
        // if (
        //     $user?->hasRole(Constants::STUDENT_ROLE) &&
        //     !$subscribed &&
        //     !$lesson->is_free
        // ) {
        //     abort(403, 'هذا الدرس غير متاح  ');
        // }

        if (
            !$lesson->is_free &&  
            (
                !$user || 
                ($user->hasRole(Constants::STUDENT_ROLE) && !$subscribed)
            )
        ) {
            abort(403, 'هذا الدرس غير متاح');
        }

        
        $lesson->loadMissing([
            // 'exam' => function ($exam) use ($lesson, $subscribed) {
            //     if (request()->is('*admin*') || $subscribed || $lesson->is_free) {
            //         $exam->with('questions.options');
            //     }
            // },
            'exam',
            'files'
        ]);
        // if ($user) {
        //     $currentRole = $user->getRoleNames()->first(); 
        //     Log::info('Current user role: ' . $currentRole);
        // }
        if ($user?->hasRole(Constants::ADMIN_ROLE) or $user?->hasRole(Constants::SUPER_ADMIN_ROLE) or ($lesson->is_free or $subscribed)) {
            app()->instance('allow_video_and_files', 1);
            // Log::info('allow_video_and_files set to', ['value' => app('allow_video_and_files')]);

        }


        if ($user != null and $user->hasRole(Constants::STUDENT_ROLE)) {
            // Log::info('User is a student');

            //check curr lesson status
            if (Section::isSubscribed($parentSection->id)) {
                app()->instance('subscribed', true);
            }
            $lessonStudent = LessonStudent::where([
                'student_id' => $user->id,
                'lesson_id' => $lesson->id,
            ])->first();

            if ($lessonStudent) {
                app()->instance('allow_video_and_files', 1);
            
                if ($lesson->section_id) {
                    $nextLessonId = $lesson::getNextLessonId($lesson, false);
            
                    if (
                        $nextLessonId === -1 || (
                            $nextLessonId !== null &&
                            LessonStudent::where([
                                'lesson_id' => $nextLessonId,
                                'student_id' => $user->id,
                            ])->exists()
                        )
                    ) {
                        app()->instance('next_lesson_id', $nextLessonId);
                    }
                                  

                    $previousLessonId = $lesson::getPreviousLessonId($lesson, false);
                    logger()->info('Previous lesson ID:', ['id' => $previousLessonId]);
                    if ($previousLessonId !== null) {
                        app()->instance('previous_lesson_id', $previousLessonId);
                    }
            
                    if (
                        $nextLessonId == -1 or ($nextLessonId and LessonStudent::where([
                            'lesson_id' => $nextLessonId,
                            'student_id' => $user->id,
                        ])->exists())
                    ) {
                        $nextSection = Section::getNextSection($parentSection);
                        // logger()->info('nextSection ID:', ['id' => $nextSection]);

                        if ($nextSection === -1) {
                            app()->instance('next_section_id', -1);
                        } elseif ($nextSection) {
                            app()->instance('next_section_id', $nextSection->id);
                        }
                    }
                }
            }
            

            //check curr lesson exam status

            $exam = $lesson->exam;


            if ($exam) {

                $studentExam = StudentExam::where([
                    'student_id' => $user->id,
                    'exam_id' => $exam->id,
                ])
                    ->orderByDesc('created_at')
                    ->first();

                if ($studentExam) {
                    $exam->is_subscribed = true;
                } elseif ($exam->model_type == Section::class) {
                    $exam->is_subscribed = Section::isSubscribed($exam->model_id);
                }elseif ($exam->model_type == lesson::class ){
                    $lesson = Lesson::find($exam->model_id);
                    $exam->is_subscribed = $lesson ? Section::isSubscribed($lesson->section_id) : false;
                }
                if (!is_null($studentExam?->degree)) {

                    $resultDto = $this->getResultDtoForStudent($user, $exam);

                    if ($resultDto) {
                        // Log::debug('📊 Result DTO lesson generated', [
                        //     'resultDto' => $resultDto ? $resultDto->toArray() : null
                        // ]);
                        app()->instance('examResultDto', $resultDto->toArray());
                    }

                } elseif ($studentExam and !$studentExam?->end_date and $studentExam?->start_date) {
                    app()->instance('is_solving', true);
                    app()->instance('start_date', $studentExam->start_date);
                    app()->instance('curr_date', now()->toDateTimeString());
                    app()->instance('remaining_time', Carbon::now()->diffInSeconds(Carbon::parse($studentExam->start_date)->addMinutes($exam->minutes)));
                }
            }

        }//end of (if user is student)

        $lesson->select(['lessons.*', DB::raw($parentSection->id . ' as parent_section_id')]);

        if (request()->is('*admin*')) {
            $lessons = Lesson::where('section_id', $lesson->section_id)
                ->where('id', '!=', $lesson->id)
                ->select(['id', 'lesson_order', 'section_id', 'name'])
                ->get();

            $extraData['extra_lessons'] = $lessons;

        }
        // $videoId = explode('/', $lesson->video_url);
        // $videoId = end($videoId);

        // if($lesson->video_url){
        //     $videoId = extractYouTubeVideoId($lesson->video_url);
        //     $lesson->video_streams = $videoId ? getVideoStreams($videoId) : [];
        // }

        return success(LessonResource::make($lesson), 200, $extraData ?? []);
    }

    public function getResultDtoForStudent(User &$student, ?Exam $exam = null, $last = true): ?ExamResultDto
    {
        //i am student here

        if (!$exam)
            return null;

        $result = [];

        $student_exam = StudentExam::with(['student_answers'])->where([
            'student_id' => $student->id,
            'exam_id' => $exam->id,
        ])
            ->orderBy('created_at', $last ? 'desc' : 'asc')
            ->first();

        //i didnt try to solve the lesson_section
        if ($student_exam == null) {
            return null;
        }

        $resultDto = $this->examResultService->resultFromExam($student_exam, $exam);

        return $resultDto;
    }
}
