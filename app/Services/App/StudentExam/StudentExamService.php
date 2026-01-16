<?php

namespace App\Services\App\StudentExam;

use Exception;
use App\Models\Exam;
use App\Models\User;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\StudentExam;
use App\Constants\Constants;
use App\Models\LessonStudent;
use Illuminate\Support\Carbon;
use App\Jobs\WhatsAppMessageJob;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ExamResource;
use App\Http\Resources\StudentExamResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Services\App\LessonStudent\LessonStudentService;
use App\Services\App\StudentAnswer\StudentAnswerService;
use App\Services\App\SectionStudent\SectionStudentService;
use App\Http\Requests\Api\App\StudentExam\StoreStudentExamRequest;
use App\Http\Requests\Api\App\StudentExam\CreateStudentExamRequest;

use App\Events\ExamFailedEvent;
use App\Notifications\ExamFailedNotification;
use App\Events\ExamPassedEvent;
use App\Notifications\ExamPassedNotification;

class StudentExamService
{
    public function __construct(
        protected StudentAnswerService $studentAnswerService,
        protected ExamResultService $examResultService,
        protected LessonStudentService $lessonStudentService,
        protected SectionStudentService $sectionStudentService
    ) {
    }

    public static function statistics($studentId = null, $studentExamOrder = 'ASC', $allAttempts = false)
    {
        $query = StudentExam::with(['exam'])
            ->whereNotNull('total_degree')
            ->where('student_id', $studentId ?? auth('sanctum')->id())
            ->whereHas('exam');

        // If $allAttempts is false, only fetch the first attempt
        if (!$allAttempts) {
            $query->whereIn('id', function ($subQuery) {
                $subQuery->selectRaw('MIN(id)')
                    ->from('student_exams')
                    ->groupBy('student_id', 'exam_id');
            });
        }

        $studentExams = $query->orderBy('id', $studentExamOrder)->get();

        // Map statistics for the filtered exams
        $statistics = $studentExams->map(function ($studentExam) {
            $exam = $studentExam->exam;

            $degree = $studentExam?->degree ?? 0;
            $total_degree = $studentExam?->total_degree ?? 0;

            $studentPercentage = $total_degree ? round(($degree * 100) / $total_degree, 2) : 0;

            return [
                'id' => $exam?->id,
                'name' => $exam?->name,
                'pass' => $studentPercentage >= $exam?->pass_percentage,
                'degree' => $degree,
                'total_degree' => $total_degree,
                'student_percentage' => intval($studentPercentage ?? 0),
                'start_date' => $studentExam?->start_date ?? 0,
                'end_date' => $studentExam?->end_date ?? 0,
            ];
        });

        $totalAvg = $statistics->isNotEmpty()
            ? round($statistics->pluck('student_percentage')->avg(), 2)
            : 0;

        // Calculate success and failure counts
        $success_count = $statistics->filter(function ($stat) {
            return $stat['pass'];
        })->count();

        $faileure_count = $statistics->filter(function ($stat) {
            return !$stat['pass'];
        })->count();

        // Return the response
        return success($statistics->values(), 200, [
            'success_count' => $success_count,
            'faileure_count' => $faileure_count,
            'total_avg' => $totalAvg,
        ]);
    }

    public static function openFirstExam(string|int $sectionId, string|int|null $studentId = null, $depthSectionLevel = 0)
    {
        //todo depthSectionLevel is how many join i have to do to reach the exam
        //from the curr section , 0 been no join

        $exams = Exam::query();
        $student = User::findOrFail($studentId ?? auth('sanctum')->id());

        $firstExam = $exams->where([
            'model_id' => $sectionId,
            'model_type' => Section::class,
        ])
            ->orderBy('exam_order')
            ->first();

        if (!$firstExam) {
            return error(__('messages.section_has_no_exam'), null, 422);
        }

        $studentId = $studentId ?? auth('sanctum')->id();

        $studentExam = StudentExam::where([
            'student_id' => $studentId,
            'exam_id' => $firstExam->id,
        ])->first();

        if ($studentExam) {
            return error(__('messages.student_already_opened_the_exam'));
        }

        $studentExam = StudentExam::updateOrCreate(
            [
                'student_id' => $studentId,
                'exam_id' => $firstExam->id,
            ],
            [
                'exam_degree' => $firstExam->degree ?? 100,
                'exam_pass_percentage' => $firstExam->pass_percentage,
                'attempts_count' => 0
            ]
        );
    }

    public function openNextExam(Exam &$exam)
    {
        $student = User::with(['studentExams'])->where('id', auth('sanctum')->id())
            ->whereHas('roles', function ($role) {
                $role->where('name', Constants::STUDENT_ROLE);
            })
            ->firstOrFail();

        $currStudentExam = $student->studentExams()->where('exam_id', $exam->id)
            ->orderByDesc('student_exams.created_at')
            ->first();

        if (!$currStudentExam) {
            throw new Exception('current exam is not open');
        }
        if ($exam->questions()->count() > 0 and !StudentExam::isPassedTheExam($currStudentExam)) {
            throw new Exception('current exam is not solved');
        }

        $nextExamId = Exam::getNextExamId($exam, false);

        if ($nextExamId == -1)
            return -1;

        $nextExam = Exam::findOrFail($nextExamId);

        StudentExam::firstOrCreate([
            'exam_id' => $nextExamId,
            'student_id' => $student->id,
        ], [
            'exam_degree' => $nextExam->degree ?? 100,
            'exam_pass_percentage' => $nextExam->pass_percentage
        ]);

        return $nextExamId;
    }

    public function getAll()
    {
        $exams = StudentExam::where('student_id', auth('sanctum')->id());

        return StudentExamResource::collection($exams->paginate(config('app.pagination_limit')));
    }

    public function show(StudentExam &$studentExam)
    {
        return StudentExamResource::make($studentExam->load('student_answers'));
    }

    public static function createNewStudentExam(Exam $exam, User|Authenticatable|null $user): StudentExam
    {
        return $studentExam = StudentExam::create([
            'student_id' => $user?->id,
            'exam_id' => $exam->id,
            'exam_degree' => $exam->degree ?? 100,
            'exam_pass_percentage' => $exam->pass_percentage,
            'start_date' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Student whom did not pass this exam can start another attempt here if not first
     * @param \App\Http\Requests\Api\App\StudentExam\CreateStudentExamRequest $request
     */
    public function createTransaction(CreateStudentExamRequest &$request, Exam $exam)
    {
        return DB::transaction(function () use (&$request, $exam) {

            $user = auth('sanctum')->user();
            $userId = $user?->id;
            //make rule so we can easily extract them into config
            $createifNotFound = false;
            $createIfFinished = true;
            $stopAfterSuccess = true;

            $setCurrStudentExamToFailIfCreate = true;

            $createBeforeTimeIsPassed = true;
            $resetBeforeTimeIsPassed = false;
            $restrictBeforeTimeIsPassed = false;

            $createAfterTimeIsPassed = true;
            $resetAfterTimeIsPassed = false;
            $restrictAfterTimeIsPassed = false;



            //collect data
            if (!$exam->model_id) {
                return error('you cant solve exam without model', [], 422);
            }

            $isSubscribed = null;
            $currLesson = null;

            if ($exam->model_type == Section::class) {
                $isSubscribed = Section::isSubscribed($exam->model_id);
            } elseif ($exam->model_type == Lesson::class) {
                // $currLesson = Lesson::findOrFail($exam->model_id);
                // $isSubscribed = Section::isSubscribed($currLesson->section_id);

                $currLesson = Lesson::with('section')->findOrFail($exam->model_id);
                $isSubscribed = Section::isSubscribed($currLesson->section_id);
                $isFree = $currLesson->is_free || $currLesson->section?->is_free;
            }

            // if (!$isSubscribed && !$currLesson?->is_free and $exam->student_id != $userId  && $exam->type !== 'GENERATED') {
            //     return error('user is not subscribed', [], 403);
            // }

            if (
                !$isSubscribed &&
                !$isFree &&
                $exam->student_id != $userId &&
                $exam->type !== 'GENERATED'
            ) {
                return error('user is not subscribed', [], 403);
            }

            if ($exam->type === 'GENERATED' && $exam->student_id && $exam->student_id != $user->id) {
                return error('you are not allowed to solve this exam', [], 403);
            }

            //handle case admin deleted first exam or lesson

            $studentExam = StudentExam::with(['student_answers'])->where([
                'student_id' => $userId,
                'exam_id' => $exam->id,
            ])->orderByDesc('created_at')->first();

            if ($studentExam and $studentExam?->start_date === null) {
                $studentExam->update([
                    'exam_degree' => $exam->degree ?? 100,
                    'exam_pass_percentage' => $exam->pass_percentage,
                    'start_date' => now()->toDateTimeString(),
                    'updated_at' => now()->toDateTimeString(),
                ]);

                return StudentExamResource::make($studentExam);
            }

            if ($studentExam?->end_date and $createIfFinished) {
                $studentExam = $this->createNewStudentExam($exam, $user);
                return StudentExamResource::make($studentExam);
            }


            if (!$studentExam and $createifNotFound) {
                $studentExam = $this->createNewStudentExam($exam, $user);
                return StudentExamResource::make($studentExam);
            }

            //validate data
            if ($stopAfterSuccess and $studentExam) {
                throw_if($studentExam->degree, new Exception(__('messages.you_passed_this_exam'), 422));
            }

            if ($studentExam and $studentExam?->start_date !== null and $studentExam?->end_date === null) {
                $haveTime = Carbon::now()->diffInSeconds(Carbon::parse($studentExam->start_date)->addMinutes($exam->minutes)) > 0;

                if ($haveTime) {
                    throw_if(
                        $restrictBeforeTimeIsPassed,
                        new Exception(__('messages.you_still_solving'), 422)
                    );

                    if ($resetBeforeTimeIsPassed) {
                        $studentExam->update([
                            'start_date' => now()->toDateTimeString(),
                            'attempts_count' => ($studentExam->attempts_count ?? 0) + 1,
                            'updated_at' => now()->toDateTimeString(),
                        ]);
                        $studentExam->refresh();
                    }

                    if ($createBeforeTimeIsPassed) {
                        if ($setCurrStudentExamToFailIfCreate) {
                            $studentExam->update([
                                'end_date' => now()->toDateTimeString(),
                                'updated_at' => now()->toDateTimeString(),
                                'degree' => 0,
                                'total_degree' => $studentExam->student_answers->count() > 0 ? $studentExam->student_answers->count() : $exam->questions()->count(),
                                'on_time' => true,
                            ]);
                        }
                        $studentExam = $this->createNewStudentExam($exam, $user);
                        return StudentExamResource::make($studentExam);
                    }

                    //before time is passed
                } else {

                    throw_if(
                        $restrictAfterTimeIsPassed,
                        new Exception(__('messages.time_is_over'), 422)
                    );

                    //after time is passed
                    if ($resetAfterTimeIsPassed) {
                        $studentExam->update([
                            'start_date' => now()->toDateTimeString(),
                            'attempts_count' => ($studentExam->attempts_count ?? 0) + 1,
                            'updated_at' => now()->toDateTimeString(),
                        ]);
                        $studentExam->refresh();
                    }

                    if ($createAfterTimeIsPassed) {
                        if ($setCurrStudentExamToFailIfCreate) {
                            $studentExam->update([
                                'end_date' => now()->toDateTimeString(),
                                'updated_at' => now()->toDateTimeString(),
                                'degree' => 0,
                                'total_degree' => $studentExam->student_answers->count() > 0 ? $studentExam->student_answers->count() : $exam->questions()->count(),
                                'on_time' => false,
                            ]);
                        }
                        $studentExam = $this->createNewStudentExam($exam, $user);
                        return StudentExamResource::make($studentExam);
                    }
                }
            }


          

            if (!$studentExam and $exam->model_type == Section::class) {

                $lastLesson = Lesson::with([
                    'exam.questions',
                    'lessonStudents' => function ($query) use ($user) {
                        $query->where('lesson_student.student_id', $user->id);
                    }
                ])
                    ->where('lessons.section_id', $exam->model_id)
                    ->orderByDesc('lesson_order')
                    ->first();

                if ($lastLesson) {
                    if (!$lastLesson->lessonStudents->contains('student_id', $user->id)) {
                        return error('you didnt open the last lesson in the course yet', [
                            'lesson_id' => $lastLesson->id
                        ], 403);
                    }

                    if (!Lesson::isPassedLesson($lastLesson)) {
                        return error('you didnt solve the last lesson in the course yet', [
                            'lesson_id' => $lastLesson->id
                        ], 403);
                    } else {
                        //the last lesson is open and solve but the creation or student exam failed somehow
                        //maybe the admin created the final exam after
                        $studentExam = $this->createNewStudentExam($exam, $user);
                        return StudentExamResource::make($studentExam);
                    }

                } else {
                    //section has only final exam
                    $studentExam = $this->createNewStudentExam($exam, $user);
                    return StudentExamResource::make($studentExam);
                }
            }

            if (!$studentExam and $exam->model_type == Lesson::class) {
                $lesson = Lesson::findOrFail($exam->model_id);

                $lessonStudent = LessonStudent::where([
                    'lesson_id' => $exam->model_id,
                    'student_id' => $user->id,
                ])->first();

                if (!$lessonStudent) {
                    $section = Section::find($lesson->section_id);
                    if (Section::getFirstLesson($section)) {
                        LessonStudent::create([
                            'lesson_id' => $exam->model_id,
                            'student_id' => $user->id,
                        ]);
                        $studentExam = $this->createNewStudentExam($exam, $user);
                        return StudentExamResource::make($studentExam);
                    } else {
                        return error('you didnt open the lesson with id : ' . $exam->model_id . ' yet', [], 403);
                    }
                } else {
                    $studentExam = $this->createNewStudentExam($exam, $user);
                    return StudentExamResource::make($studentExam);
                }
            }

            if (!$studentExam) {
                return error('exam is not open yet', [], 403);
            }

            return StudentExamResource::make($studentExam);
        });
    }

    /**
     * Student will store his/her answers for a giving exam
     * @param \App\Models\StudentExam $studentExam
     * @param \App\Http\Requests\Api\App\StudentExam\StoreStudentExamRequest $request
     * @return \App\Models\StudentExam
     */
    public function storeOrUpdateAnswersTransaction(StudentExam &$studentExam, StoreStudentExamRequest &$request): StudentExam
    {
        return DB::transaction(function () use (&$studentExam, &$request) {

            $this->studentAnswerService->BulkUpsert($studentExam, $request->validated());

            return $studentExam;
        });
    }

    public function solve(Exam &$exam, StoreStudentExamRequest &$request)
    {

        $allowAfterSuccess = false;
        $showAnswersAfterFail = false;
        $end_date = Carbon::now()->toDateTimeString();

        $extraData = [];

        if ($request->student_state == 'testing') {
            return $this->test($exam, $request);
        }

        $allStudentExams = StudentExam::where([
            'exam_id' => $exam->id,
            'student_id' => auth('sanctum')->id(),
        ])->orderByDesc('created_at')->get();

        $lastStudentExam = $allStudentExams->first();

        if (!$lastStudentExam) {//must have a student exam
            throw new Exception('student exam not found', 404);
        }

        $user = auth('sanctum')->user();

        if ($lastStudentExam->start_date === null) {
            throw new Exception('create student exam first', 422);
        }

        if ($lastStudentExam->end_date != null) {//cant solve it if you did it in the past
            throw new Exception('cant add answer to an old exam , create a new exam and try again', 422);
        }

        if (!$allowAfterSuccess and $lastStudentExam->degree) {
            throw new Exception('exam already solved', 403);
        }

        $examResultDto = $this->examResultService->result($lastStudentExam, $request->validated(), $exam, false);

        $examDegree = $lastStudentExam->exam_degree;
        $examPassPercentage = $lastStudentExam->exam_pass_percentage;

        $percentage = $examResultDto->result['total_degree'] ? round((($examResultDto->result['student_degree'] ?? 0) * 100) / $examResultDto->result['total_degree'], 2) : null;
        $examStudentDegree = round(($percentage * $examDegree) / 100, 2);

     

        //get the json ready
        $lastStudentExam->update(array_merge([
            'degree' => $examResultDto->result['student_degree'],
            'total_degree' => $examResultDto->result['total_degree'],
            'end_date' => $end_date,
        ], [
            'on_time' => Carbon::parse($lastStudentExam->start_date)->diffInMinutes($end_date) <= $exam->minutes,
        ]));

        $lastStudentExam = $this->storeOrUpdateAnswersTransaction($lastStudentExam, $request);
        // $attemptsCount = $allStudentExams->count();
        // \Log::info('Exam result pass status:', ['pass' => $examResultDto->result['pass']]);
        // \Log::info('Student exam attempts count:', ['attempts_count' => $attemptsCount]);
        // \Log::info('Student degree:', ['student_degree' => $examResultDto->result['student_degree']]);
        if (!$showAnswersAfterFail and !$examResultDto->result['pass']) {

            $data = [
                'clickable' => false,
                'params' => [
                    'exam_id' => $exam->id,
                    'score' => $examResultDto->result['student_degree'],
                ],
                'state' => ExamFailedNotification::STATE,
            ];
            
            event(new ExamFailedEvent($user, $data));
            
            return success([
                'pass' => false,
                'pass_percentage' => $examResultDto->result['pass_percentage'],
                'student_percentage' => $examResultDto->result['student_percentage'],
                'message' => __('messages.you_failed'),
                'exam_degree' => $examDegree,
                'exam_pass_percentage' => $examPassPercentage,
                'exam_student_degree' => $examStudentDegree,
                'student_degree' => $examResultDto->result['student_degree'],
                'total_degree' => $examResultDto->result['total_degree'],
                // 'questions' => $examResultDto->exam['questions'],
                'resault' => $percentage,

            ]);
        }

        // the student passed and in time so we store the answers
        $examResultDto->studentExam = $lastStudentExam;

        if (!app()->bound('examResultDto')) {
            app()->instance('examResultDto', $examResultDto->toArray());
        }

        if (!app()->bound('lastStudentExam')) {
            app()->instance('lastStudentExam', $lastStudentExam->toArray());
        }

        $nextExamId = null;

        $exam->loadCount([
            'studentExams' => function ($studentExam) use ($user) {
                $studentExam->where('student_id', $user->id);
            }
        ]);

        // $attemptsCount = $allStudentExams->count();
        $attemptsCount = $exam->student_exams_count;

        // \Log::info('Exam result pass status:', ['pass' => $examResultDto->result['pass']]);
        // \Log::info('Student exam attempts count:', ['attempts_count' => $attemptsCount]);
        // \Log::info('Student degree:', ['student_degree' => $examResultDto->result['student_degree']]);

        if ($examResultDto->result['pass']) {
            if ($attemptsCount == 1) {
                addPoints(
                    $examResultDto->result['student_degree'], 
                    $user,
                    'اجتياز الامتحان رقم ' . $examResultDto->exam['id'] . ' من أول مرة'
                );
            }

            $data = [
                'clickable' => true,
                'params'    => [
                    'exam_id' => $exam->id,
                    'score'   => $examResultDto->result['student_degree'],
                ],
                'state'     => ExamPassedNotification::STATE,
            ];
        
            event(new ExamPassedEvent($user, $data));
        }
        
        return success(ExamResource::make($exam), 200, $extraData ?? []);
    }

    private function generateExamMessage($percentage, $student_name, $exam_name, $student_degree, $exam_degree)
    {
        // Select the appropriate translation key based on the percentage
        if ($percentage == 100) {
            $key = 'whatsapp.percentage_100';
        } elseif ($percentage >= 75) {
            $key = 'whatsapp.percentage_75';
        } elseif ($percentage >= 40) {
            $key = 'whatsapp.percentage_40';
        } else {
            $key = 'whatsapp.percentage_below_40';
        }

        // Pass dynamic values to the translation
        return $message = __($key, [
            'full_name' => $student_name,
            'exam_name' => $exam_name,
            'student_degree' => $student_degree,
            'exam_degree' => $exam_degree,
        ]);
    }

    public function test(Exam &$exam, StoreStudentExamRequest &$request)
    {
        $examResultDto = $this->examResultService->result(null, $request->validated(), $exam, true);

        if (!$examResultDto->result['pass']) {

            $res = $examResultDto->result['total_degree'] ? round((($examResultDto->result['student_degree'] ?? 0) * 100) / $examResultDto->result['total_degree'], 2) : null;
            $examRes = $examResultDto->result['total_degree'] ? round(($examResultDto->result['student_degree'] / ($examResultDto->result['total_degree'])) * $exam->degree, 2) : null;

            return success([
                'pass' => false,
                'message' => __('messages.you_failed'),
                'exam_degree' => $exam->degree,
                'exam_pass_percentage' => $exam->pass_percentage,
                'exam_student_degree' => $examRes,
                'student_degree' => $examResultDto->result['student_degree'],
                'total_degree' => $examResultDto->result['total_degree'],
                'resault' => $res,
            ]);
        }

        if (!app()->bound('examResultDto')) {
            app()->instance('examResultDto', $examResultDto->toArray());
        }

        $exam->is_subscribed = false;

        return success(ExamResource::make($exam));
    }




    public function skipExamAndReturnAnswers(Exam $exam)
{
    $user = auth('sanctum')->user();
    $studentId = $user->id;

    $studentExam = StudentExam::where([
        'student_id' => $studentId,
        'exam_id' => $exam->id,
    ])->latest()->first();

    if (!$studentExam) {
        $studentExam = StudentExam::create([
            'student_id' => $studentId,
            'exam_id' => $exam->id,
            'start_date' => now(),
            'exam_pass_percentage' => $exam->pass_percentage,
            'exam_degree' => $exam->degree,
        ]);
    }

    $endDate = now();

    // $examResultDto = $this->examResultService->result($studentExam, [], $exam, true);
    $examResultDto = $this->examResultService->result($studentExam, ['answers' => []], $exam, true);
    $exam->load(['questions.options']);
    $questions = $exam->questions->each->makeHidden(['pivot']);

    $examDegree = $studentExam->exam_degree ?? $exam->degree;
    $examPassPercentage = $studentExam->exam_pass_percentage ?? $exam->pass_percentage;

    $percentage = $examResultDto->result['total_degree']
        ? round((0 * 100) / $examResultDto->result['total_degree'], 2)
        : 0;

    $examStudentDegree = round(($percentage * $examDegree) / 100, 2);

    $studentExam->update([
        'end_date' => $endDate,
        'degree' => 0,
        'total_degree' => $examResultDto->result['total_degree'],
        'skipped' => true,
        'on_time' => Carbon::parse($studentExam->start_date)->diffInMinutes($endDate) <= $exam->minutes,
    ]);

    return success([
        'pass' => false,
        'message' => __('messages.you_failed'),
        'pass_percentage' => $examResultDto->result['pass_percentage'],
        'student_percentage' => $examResultDto->result['student_percentage'],
        'exam_degree' => $examDegree,
        'exam_pass_percentage' => $examPassPercentage,
        'exam_student_degree' => $examStudentDegree,
        'student_degree' => 0,
        'total_degree' => $examResultDto->result['total_degree'],
        'questions' => $questions,
        'resault' => $percentage,
    ]);
}

}
