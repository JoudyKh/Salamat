<?php

namespace App\Services\Admin\Section;

use App\Models\Exam;
use App\Models\User;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\StudentExam;
use App\Constants\Constants;
use App\Models\LessonStudent;
use App\Models\SectionStudent;
use App\Constants\Notifications;
use App\Events\CourseSubscribed;
use PhpParser\Node\Stmt\ElseIf_;
use App\Models\CertificateRequest;
use Illuminate\Support\Facades\DB;
use App\Models\SubscriptionRequest;
use App\Events\CourseSubscribedEvent;
use App\Http\Resources\LessonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use App\Http\Resources\StudentExamResource;
use App\Http\Resources\Section\CourseResource;
use App\Http\Resources\Section\SectionResource;
use App\Notifications\CourseSubsribedNotification;
use App\Services\App\StudentExam\StudentExamService;
use App\Services\App\LessonStudent\LessonStudentService;
use App\Services\General\Notification\NotificationService;
use App\Http\Requests\Api\Admin\Section\OpenSectionRequest;
use App\Http\Requests\Api\Admin\Section\StoreSectionRequest;
use App\Http\Requests\Api\Admin\Section\CancelSectionRequest;
use App\Http\Requests\Api\Admin\Section\UpdateSectionRequest;
use App\Http\Requests\Api\General\Section\GetAllSectionRequest;
use Illuminate\Support\Facades\Log;

class SectionService
{
    public function __construct(
        protected LessonStudentService $lessonStudentService,
        protected StudentExamService $studentExamService,
        protected NotificationService $notificationService
    ) {
    }
    public function cancel(CancelSectionRequest &$request)
    {
        //the code is not completed
        //todo review
        return DB::transaction(function () use (&$request) {

            $filesToDelete = [];

            SectionStudent::where([
                'section_id' => $request->validated('section_id'),
                'student_id' => $request->validated('student_id'),
            ])->forceDelete();



            $section = Section::where('id', $request->validated('section_id'))->first();

            if ($section) {
                $childSectionIdsArray = $section->subSections()?->pluck('id')?->toArray();

                if ($childSectionIdsArray) {
                    $studentSection = SectionStudent::where([
                        'student_id' => $request->validated('student_id'),
                    ])
                        ->whereIn('section_id', $childSectionIdsArray)
                        ->forceDelete();
                }


                $lessonIds = DB::table('lessons')
                    ->whereIn('lessons.section_id', $childSectionIdsArray)
                    ->pluck('lessons.id')
                    ->toArray();

                LessonStudent::where('student_id', $request->validated('student_id'))
                    ->whereIn('lesson_id', $lessonIds)
                    ->forceDelete();

            }

            SubscriptionRequest::where([
                'section_id' => $request->validated('section_id'),
                'user_id' => $request->validated('student_id'),
            ])->forceDelete();

            $certificateRequests = CertificateRequest::where([
                'course_id' => $request->validated('section_id'),
                'student_id' => $request->validated('student_id'),
            ]);

            $filesToDelete = array_merge(
                $filesToDelete,
                $certificateRequests->pluck('file')
                    ->filter(function ($file) {
                        return $file && Storage::disk('public')->exists($file);
                    })
                    ->toArray()
            );

            $certificateRequests->forceDelete();



            $examIds = Exam::query()
                ->where(function ($exams) use (&$lessonIds) {
                    $exams->where('model_type', Lesson::class)
                        ->whereIn('model_id', $lessonIds);
                })
                ->orWhere(function ($q) use ($request) {
                    $q->where('model_type', Section::class)
                        ->where('model_id', $request->validated('section_id'));
                })
                ->pluck('exams.id')
                ->toArray();

            //this will cascade the student_answers
            StudentExam::where('student_id', $request->validated('student_id'))
                ->whereIn('exam_id', $examIds)
                ->forceDelete();



            DB::afterCommit(function () use (&$filesToDelete) {
                Storage::disk('public')->delete($filesToDelete);
            });

            return success();
        });
    }

    // public function open($sectionId, $studentId)
    // {
    //     return DB::transaction(function () use ($studentId, $sectionId) {
    //         $studentSection = SectionStudent::create([
    //             'section_id' => $sectionId,
    //             'student_id' => $studentId,
    //         ]);

    //         $section = Section::with('children.lessons')->findOrFail($sectionId);
    //         Log::info('Full children objects for section ID ' . $sectionId, [
    //             'children' => $section->children->toArray()
    //         ]);
    //         // $firstChild = $section->children->first();

    //         // if ($firstChild && $firstChild->lessons->isNotEmpty()) {
    //         //     $this->lessonStudentService->openFirstLesson($firstChild->id, $studentId, 0);
    //         // } else {
    //         //     $this->lessonStudentService->openFirstLesson($sectionId, $studentId, 0);
    //         // }

    //         $user = User::findOrFail($studentId);

    //         DB::afterCommit(function () use ($user) {
    //             $data = [
    //                 'clickable' => false,
    //                 'params' => [],
    //                 'state' => CourseSubsribedNotification::STATE,
    //             ];
    //             event(new CourseSubscribedEvent($user, $data));
    //         });

    //         return success();
    //     });
    // }
    public function open(array $sectionIds, int $studentId)
    {
        return DB::transaction(function () use ($sectionIds, $studentId) {
            $user = User::findOrFail($studentId);

            foreach ($sectionIds as $sectionId) {
                $section = Section::with([
                    'subSections.lessons',
                    'subSections.subSections.lessons',
                    'subSections.subSections.subSections.lessons'
                ])->findOrFail($sectionId);

                if ($section->type === 'super') {
                    // SectionStudent::firstOrCreate([
                    //     'section_id' => $section->id,
                    //     'student_id' => $studentId,
                    // ]);

                    foreach ($section->subSections as $subject) {
                        if ($subject->type === 'subjects') {
                            // SectionStudent::firstOrCreate([
                            //     'section_id' => $subject->id,
                            //     'student_id' => $studentId,
                            // ]);

                            foreach ($subject->subSections as $course) {
                                SectionStudent::firstOrCreate([
                                    'section_id' => $course->id,
                                    'student_id' => $studentId,
                                ]);


                                foreach ($course->subSections as $unit) {
                                    SectionStudent::firstOrCreate([
                                        'section_id' => $unit->id,
                                        'student_id' => $studentId,
                                    ]);

                                    // $firstUnitWithLessons = $course->subSections->first(function ($unit) {
                                    //     return $unit->lessons->isNotEmpty();
                                    // });

                                    // echo "hello " . $unit->lessons->isNotEmpty();

                                    if ($unit->lessons->isNotEmpty()) {
                                        $this->lessonStudentService->openFirstLesson($unit->id, $studentId, 0);
                                    }
                                }


                            }
                        }
                    }
                } elseif ($section->type === 'subjects') {
                    // SectionStudent::firstOrCreate([
                    //     'section_id' => $section->id,
                    //     'student_id' => $studentId,
                    // ]);

                    foreach ($section->subSections as $course) {
                        SectionStudent::firstOrCreate([
                            'section_id' => $course->id,
                            'student_id' => $studentId,
                        ]);

                        foreach ($course->subSections as $unit) {
                            SectionStudent::firstOrCreate([
                                'section_id' => $unit->id,
                                'student_id' => $studentId,
                            ]);

                            if ($unit->lessons->isNotEmpty()) {
                                $this->lessonStudentService->openFirstLesson($unit->id, $studentId, 0);
                            }
                        }

                        // $firstUnitWithLessons = $course->subSections->first(function ($unit) {
                        //     return $unit->lessons->isNotEmpty();
                        // });

                        // if ($firstUnitWithLessons) {
                        //     $this->lessonStudentService->openFirstLesson($firstUnitWithLessons->id, $studentId, 0);
                        // }
                    }
                } elseif ($section->type === 'courses') {
                    SectionStudent::firstOrCreate([
                        'section_id' => $section->id,
                        'student_id' => $studentId,
                    ]);

                    foreach ($section->subSections as $child) {
                        SectionStudent::firstOrCreate([
                            'section_id' => $child->id,
                            'student_id' => $studentId,
                        ]);

                        if ($child->lessons->isNotEmpty()) {
                            $this->lessonStudentService->openFirstLesson($child->id, $studentId, 0);
                        }

                    }

                    // $firstWithLessons = $section->subSections->firstWhere(function ($child) {
                    //     return $child->lessons->isNotEmpty();
                    // });

                    // $targetSection = $firstWithLessons ?: $section;


                } else {

                    SectionStudent::firstOrCreate([
                        'section_id' => $section->id,
                        'student_id' => $studentId,
                    ]);

                    if ($section->lessons->isNotEmpty()) {
                        $this->lessonStudentService->openFirstLesson($section->id, $studentId, 0);
                    }

                }

                // DB::afterCommit(function () use ($user) {
                //     $data = [
                //         'clickable' => false,
                //         'params' => [],
                //         'state' => CourseSubsribedNotification::STATE,
                //     ];
                //      \Log::info('CourseSubscribedEvent is being dispatched', [
                //         'user_id' => $user->id,
                //         'data' => $data,
                //     ]);

                //     event(new CourseSubscribedEvent($user, $data));
                // });
                   $openedSections[] = [
                        'user' => $user,
                        'data' => [
                            'clickable' => false,
                            'params' => [],
                            'state' => \App\Notifications\CourseSubsribedNotification::STATE,
                        ]
                    ];
            }

            foreach ($openedSections as $info) {

                event(new \App\Events\CourseSubscribedEvent(
                    $info['user'],
                    $info['data']
                ));

                \Log::info('CourseSubscribedEvent is being dispatched', [
                    'user_id' => $info['user']->id,
                    'data' => $info['data'],
                ]);
            }


            return success();
        });
    }



    public function storeTransaction(StoreSectionRequest &$request, string $type, Section &$parentSection = null): Section
    {
        return DB::transaction(function () use (&$request, $type, $parentSection) {
            $data = $request->validated();

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->storePublicly('sections/images', 'public');
            }
            if ($request->hasFile('small_image')) {
                $data['small_image'] = $request->file('small_image')->storePublicly('sections/small-images', 'public');
            }
            if ($request->hasFile('intro_video')) {
                $data['intro_video'] = $request->file('intro_video')->storePublicly('sections/intro-videos', 'public');
            }

            if ($parentSection) {
                $data['parent_id'] = $parentSection->id;
                if (!in_array($type, Constants::CHILDREN_OF[$parentSection->type] ?? [])) {
                    throw new \Exception('section type error', 422);
                }
            } else {
                if (!in_array($type, Constants::PARENTS)) {
                    throw new \Exception('section type error', 422);
                }
            }

            $data['type'] = $type;

            $section = Section::create($data);

            return $section;
        });
    }

    public function updateTransaction(UpdateSectionRequest &$request, Section &$section): ?bool
    {
        $data = $request->except(['image', 'intro_video']);

        try {
            return DB::transaction(function () use (&$request, &$section, &$data) {

                if ($request->has('image')) {
                    $data['old_image'] = $section->image;
                    $data['image'] = null;
                    if ($request->hasFile('image')) {
                        $data['image'] = $request->file('image')->storePublicly('sections/images', 'public');
                    }
                }

                if ($request->has('small_image')) {
                    $data['old_small_image'] = $section->small_image;
                    $data['small_image'] = null;
                    if ($request->hasFile('small_image')) {
                        $data['small_image'] = $request->file('small_image')->storePublicly('sections/small-images', 'public');
                    }
                }
                if ($request->has('intro_video')) {
                    $data['old_intro_video'] = $section->intro_video;
                    $data['intro_video'] = null;
                    if ($request->hasFile('intro_video')) {
                        $data['intro_video'] = $request->file('intro_video')->storePublicly('sections/intro-videos', 'public');
                    }
                }

                DB::afterCommit(function () use (&$data) {
                    if (isset($data['old_image']) and Storage::exists($data['old_image'])) {
                        Storage::delete($data['old_image']);
                    }
                    if (isset($data['old_small_image']) and Storage::exists($data['old_small_image'])) {
                        Storage::delete($data['old_small_image']);
                    }
                    if (isset($data['old_intro_video']) and Storage::exists($data['old_intro_video'])) {
                        Storage::delete($data['old_intro_video']);
                    }
                });

                $section->update($data);
            });
        } catch (\Throwable $th) {
            if (isset($data['image']) and is_string($data['image']) and Storage::exists($data['image'])) {
                Storage::delete($data['image']);
            }
            if (isset($data['small_image']) and is_string($data['small_image']) and Storage::exists($data['small_image'])) {
                Storage::delete($data['small_image']);
            }
            if (isset($data['intro_video']) and is_string($data['intro_video']) and Storage::exists($data['intro_video'])) {
                Storage::delete($data['intro_video']);
            }
            throw $th;
        }

    }
}
