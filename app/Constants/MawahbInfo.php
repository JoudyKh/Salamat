<?php

namespace App\Constants;
use App\Models\Info;
use App\Models\Offer;
use App\Models\Section;
use App\Models\Comment;

use Illuminate\Validation\Rule;
use App\Http\Resources\OfferResource;
use App\Services\App\User\UserService;
use App\Services\General\Comment\CommentService;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\Section\CourseResource;
use App\Http\Resources\Section\SectionResource;
use App\Services\General\Teacher\TeacherService;

/**
 * @OA\Schema(
 *     schema="UpdateInfoRequest",
 *     type="object",
 *     title="Update Info Request",
 *     description="Request body for updating information",
 *     @OA\Property(property="contact-twitter", type="string", description="twitter link", nullable=true),
 *     @OA\Property(property="contact-x", type="string", description="x link", nullable=true),
 *     @OA\Property(property="contact-whatsapp", type="string", description="WhatsApp link", nullable=true),
 *     @OA\Property(property="contact-whatsapp_channel", type="string", description="WhatsApp link", nullable=true),
 *     @OA\Property(property="contact-linkedin", type="string", format="url", description="LinkedIn link", nullable=true),
 *     @OA\Property(property="contact-facebook", type="string", format="url", description="Facebook link", nullable=true),
 *     @OA\Property(property="contact-telegram", type="string", format="url", description="Telegram link", nullable=true),
 *     @OA\Property(property="contact-youtube", type="string", format="url", description="YouTube link", nullable=true),
 *     @OA\Property(property="contact-instagram", type="string", format="url", description="Instagram link", nullable=true),
 *     @OA\Property(property="contact-email", type="string", format="email", description="Contact email", nullable=true),
 *     @OA\Property(property="contact-phone", type="string", description="Contact phone number", nullable=true),
 *     @OA\Property(property="sections-header-ar", type="string", description="Sections header in Arabic", nullable=true),
 *     @OA\Property(property="sections-header-en", type="string", description="Sections header in English", nullable=true),
 *     @OA\Property(property="subjects-header-ar", type="string", description="Subjects header in Arabic", nullable=true),
 *     @OA\Property(property="subjects-header-en", type="string", description="Subjects header in English", nullable=true),
 *     @OA\Property(property="subjects-image1", type="string", format="binary", description="Subjects image (png, jpg, jpeg)", nullable=true),
 *     @OA\Property(property="courses-header-ar", type="string", description="Courses header in Arabic", nullable=true),
 *     @OA\Property(property="courses-header-en", type="string", description="Courses header in English", nullable=true),
  *     @OA\Property(property="library-description-ar", type="string", description="Library description in Arabic", nullable=true),
 *     @OA\Property(property="library-description-en", type="string", description="Library description in English", nullable=true),
 *     @OA\Property(property="library-image", type="string", format="binary", description="Library image (png, jpg, jpeg)", nullable=true),
 *     @OA\Property(property="home-library_image1", type="string", format="binary", description="home library image", nullable=true),
 *     @OA\Property(property="about_us-description", type="string", description="About us description", nullable=true),
 *     @OA\Property(property="privacy_policy-text", type="string", description="Privacy policy text", nullable=true),
 *     @OA\Property(property="info_points-text", type="string", description="info_points text", nullable=true),
 *     @OA\Property(property="features-text1", type="string", description="First feature text", nullable=true),
 *     @OA\Property(property="features-text2", type="string", description="Second feature text", nullable=true),
 *     @OA\Property(property="features-text3", type="string", description="Third feature text", nullable=true),
 *     @OA\Property(property="features-text4", type="string", description="4 feature text", nullable=true),
 *     @OA\Property(property="features-text5", type="string", description="5 feature text", nullable=true),
 *     @OA\Property(property="owner_teacher-show", type="string", description="Show owner teacher section (0 or 1)", nullable=true),
 *     @OA\Property(property="owner_teacher-name", type="string", description="Owner teacher name", nullable=true),
 *     @OA\Property(property="owner_teacher-description", type="string", description="Owner teacher description", nullable=true),
 *     @OA\Property(property="owner_teacher-image", type="string", format="binary", description="Owner teacher image", nullable=true),
 *     @OA\Property(property="owner_teacher-facebook", type="string", format="url", description="Owner teacher Facebook URL", nullable=true),
 *     @OA\Property(property="owner_teacher-instagram", type="string", format="url", description="Owner teacher Instagram URL", nullable=true),
 *     @OA\Property(property="owner_teacher-whatsapp", type="string", format="url", description="Owner teacher WhatsApp URL", nullable=true),
 *     @OA\Property(property="owner_teacher-telegram", type="string", format="url", description="Owner teacher Telegram URL", nullable=true),
 *     @OA\Property(property="owner_teacher-youtube", type="string", format="url", description="Owner teacher YouTube URL", nullable=true),
 *     @OA\Property(property="home_admin-header", type="string", description="Admin section header", example="مدير المنصة وصاحب الرؤية التعليمية."),
 *     @OA\Property(property="home_admin-video", type="string", format="url", description="Admin section video URL", example="/SiteFiles/overview.mp4"),
 *     @OA\Property(property="auth_exams-image1", type="string", format="binary", description="auth_exams image", nullable=true),
 * )
 *
 * @OA\Post(
 *     path="/admin/infos/update",
 *     operationId="post-update-info",
 *     tags={"Admin", "Admin - Info"},
 *     security={{ "bearerAuth": {} ,"lmsAuth": {} }},
 *     @OA\RequestBody(
 *         required=true,
 *         description="Site information data",
 *         @OA\MediaType(
 *             mediaType="multipart/form-data",
 *             @OA\Schema(ref="#/components/schemas/UpdateInfoRequest")
 *         )
 *     ),
 *     @OA\Response(
 *         response=422,
 *         description="Validation error",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="The given data was invalid.")
 *         )
 *     )
 * )
 */
class MawahbInfo
{
    /**
     * @INFO
     * @var array
     **/
    public static $infos = [

        'home' => [
            'library_image1' => '/SiteFiles/overview.jpeg',
           
        ],
        'home_admin' => [
            'header' => 'مدير المنصة وصاحب الرؤية التعليمية.',
            'video' => '/SiteFiles/overview.mp4',
           
        ],

        'library' => [
            'image' => '/SiteFiles/overview.jpeg',
            'description' => [
                'ar' => 'الكتب المدرسية',
                'en' => 'الكتب المدرسية'
            ],
        ],
        'privacy_policy' => [
            'text' => 'سياسة الخصوصية الخاصة بنا تضمن حماية معلوماتك الشخصية...',
        ],

        'info_points' => [
            'text' => 'الية جمع النقاط',
        ],

        'admin_contact' => [
            'email' => 'jalal@gmail.com',
            'phone' => '0987654321',
        ],
       
        'owner_teacher' => [
            'show' => true,
            'name' => 'الأستاذ مروان ابو شاهين',
            'description' => 'مدير المنصة وصاحب الرؤية التعليمية.',
            'image' => '/SiteFiles/about/owner.png',
            'facebook' => 'https://facebook.com/owner',
            'instagram' => 'https://instagram.com/owner',
            'whatsapp' => 'https://wa.me/123456789',
            'telegram' => 'https://t.me/owner',
            'youtube' => 'https://youtube.com/@owner',
        ],
        'contact' => [
            'whatsapp' => 'https://www.google.com',
            'whatsapp_channel' => 'https://chat.whatsapp.com/your-channel-link', 
            'linkedin' => 'https://www.google.com',
            'facebook' => 'https://www.google.com',
            'telegram' => 'https://www.google.com',
            'youtube' => 'https://www.google.com',
            'instagram' => 'https://www.google.com',
            'twitter'   => 'https://www.google.com',
            'x'         => 'https://www.google.com',
            'email' => 'jalal@gmail.com',
            'phone' => '0987654321',
        ],

        //new

       
        'sections' => [
            'header' => [
                'en' => 'Discover a new of learning',
                'ar' => 'اكشتف الطرائق الجديدة للتعليم',
            ]
        ],

        'auth_exams' => [
            'image1' => 'SiteFiles/image1.jpg',
        ],
        //subjects
        'subjects' => [
            'header' => [
                'ar' => 'تعرّف على موادنا التعليمية',
                'en' => 'Discover our educational subjects',
            ],
            'image1' => 'SiteFiles/image1.jpg',
        ],


        'courses' => [
            'header' => [
                'en' => 'Experience a new way of learning through our library of world-class university courses',
                'ar' => 'استمتع بتجربة جديدة للتعلم من خلال مكتبتنا التي تضم دورات عالية المستوى',
            ]
        ],
        // 'overview' => [

        //     'description' => [
        //         'en' => 'It\'s time to excel. This course includes all the essential information that will help you achieve excellence.',
        //         'ar' => 'حان الوقت لتتفوق. تتضمن هذه الدورة جميع المعلومات الأساسية التي ستساعدك على تحقيق التفوق.',
        //     ],

        //     'image1' => 'SiteFiles/image1.jpg',
        //     'image2' => 'SiteFiles/image2.jpg',
        //     'image3' => 'SiteFiles/image3.jpg',
        //     'image4' => 'SiteFiles/image4.jpg',
        //     'image5' => 'SiteFiles/image5.jpg',
        //     'image6' => 'SiteFiles/image6.jpg',
        //     'image7' => 'SiteFiles/image7.jpg',

        //     'online_degrees' => [
        //         'en' => 'Get reliable academic degrees from the Internet by taking exams in all scientific specializations, but practice and study well.',
        //         'ar' => 'احصل على درجات علمية موثوقة من الانترنت عبر اجراء امتحانات في جميع الاختصاصات العلمية و لكن ،تدرب وادرس جيداً',
        //     ],
        //     'short_courses' => [
        //         'en' => 'Get reliable academic degrees from the Internet by taking exams in all scientific specializations, but practice and study well.',
        //         'ar' => 'احصل على درجات علمية موثوقة من الانترنت عبر اجراء امتحانات في جميع الاختصاصات العلمية و لكن ،تدرب وادرس جيداً',
        //     ],
        //     'professional_instructors' => [
        //         'en' => 'A pool of trainers specialized in the most advanced fields ',
        //         'ar' => 'خامة من المدربين المختصين في افصل المجالات ',
        //     ],
        // ],
        // 'instructors' => [
        //     'header' => [
        //         'en' => 'Baccalaureate course trainees are students preparing to pass the baccalaureate examinations, an important educational stage that marks the end of secondary education and opens the door to higher education. Baccalaureate courses aim to provide students with the knowledge and skills necessary to achieve success in these examinations. Baccalaureate course trainees are students who prepare to pass the baccalaureate examinations, an important educational stage that marks the end of secondary education and opens the door to higher education. Baccalaureate courses aim to provide students with the knowledge and skills',
        //         'ar' => 'المتدربون في دورات البكالوريا هم الطلاب الذين يستعدون لاجتياز امتحانات شهادة البكالوريا، وهي مرحلة تعليمية مهمة تشكل نهاية التعليم الثانوي وتفتح الباب أمام التعليم العالي. تهدف دورات البكالوريا إلى تزويد الطلاب بالمعرفة والمهارات اللازمة لتحقيق النجاح في هذه الامتحانات.المتدربون في دورات البكالوريا هم الطلاب الذين يستعدون لاجتياز امتحانات شهادة البكالوريا، وهي مرحلة تعليمية مهمة تشكل نهاية التعليم الثانوي وتفتح الباب أمام التعليم العالي. تهدف دورات البكالوريا إلى تزويد الطلاب بالمعرفة والمهارات اللازمة لتحقيق النجاح في هذه الامتحانات.',
        //     ]
        // ],
        // 'application' => [
        //     'description' => [
        //         'en' => 'Start with us now and download the application',
        //         'ar' => 'ابدأ معنا الأن وقم بتحميل التطبيق',
        //     ],
        //     'app_store' => 'https://www.app.com',
        //     'google_play' => 'https://www.google.com',

        //     'file' => 'pdf.pdf',
        // ],

        // 'vision' => [
        //     'image' => '/SiteFiles/about/vision.png',
        //     'text' => 'رؤيتنا هي تحقيق التميز في مجال التعليم الإلكتروني.',
        // ],
        // 'mission' => [
        //     'image' => '/SiteFiles/about/mission.png',
        //     'text' => 'مهمتنا هي تسهيل الوصول إلى المعرفة لكافة الطلاب.',
        // ],
        'features' => [
            
                // 'icon1' => '/SiteFiles/about/features/icon1.png',
                'text1' => 'دروس تفاعلية',
            
                // 'icon2' => '/SiteFiles/about/features/icon2.png',
                'text2' => 'اختبارات تقييمية',
          
                // 'icon3' => '/SiteFiles/about/features/icon3.png',
                'text3' => 'فيديوهات تعليمية',

                // 'icon4' => '/SiteFiles/about/features/icon3.png',
                'text4' => ' مناهج متكاملة',

                // 'icon5' => '/SiteFiles/about/features/icon3.png',
                'text5' => 'مناهج متكاملة ',
        ],
        'about_us' => [
            // 'image' => 'image1.jpg',
            'description' => 'description'
        ],
    ];

    /**
     * @RULES
     * @var array
     **/

    public static $rules = [

        'contact-whatsapp' => ['string'],
        'contact-whatsapp_channel' => ['string'],

        'contact-linkedin' => ['string', 'url'],
        'contact-facebook' => ['string', 'url'],
        'contact-telegram' => ['string', 'url'],
        'contact-youtube' => ['string', 'url'],
        'contact-instagram' => ['string', 'url'],
        'contact-twitter' => ['string', 'url'],
        'contact-x' => ['string', 'url'],

        'contact-email' => ['string', 'email'],
        'contact-phone' => ['string'],

        'admin_contact-email' => ['string', 'email'],
        'admin_contact-phone' => ['string'],

        // 'cash-info-ar' => ['string'],
        // 'cash-info-en' => ['string'],

        // 'home-library_image' => ['image' , 'mimes:png,jpg,jpeg'],
        'home-library_image1' => ['image' , 'mimes:png,jpg,jpeg'],

        // 'auth_exams-image' => ['image' , 'mimes:png,jpg,jpeg'],

        'auth_exams-image1' => ['image' , 'mimes:png,jpg,jpeg'],

        // 'hero-description-ar' => ['string'],
        // 'hero-description-en' => ['string'],
        // 'hero-hours_count' => ['string'],
        // 'hero-students_count' => ['string'],
        // 'hero-courses_count' => ['string'],

        // 'hero-video' => ['nullable' ,'file' , 'mimes:mp4'],
        // 'hero-image' => ['nullable' ,'image' , 'mimes:png,jpg,jpeg'],

        'sections-header-ar' => ['string'],
        'sections-header-en' => ['string'],

        'courses-header-ar' => ['string'],
        'courses-header-en' => ['string'],

        'subjects-header-ar' => ['string'],
        'subjects-header-en' => ['string'],

        'home_admin-header' => ['string'],
        'home_admin-video' => ['nullable' ,'file' , 'mimes:mp4'],


        // 'overview-description-en' => ['string'],
        // 'overview-description-ar' => ['string'],
        // 'overview-online_degrees-en' => ['string'],
        // 'overview-online_degrees-ar' => ['string'],
        // 'overview-short_courses-en' => ['string'],
        // 'overview-short_courses-ar' => ['string'],
        // 'overview-professional_instructors-en' => ['string'],
        // 'overview-professional_instructors-ar' => ['string'],

        // 'overview-image1' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image2' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image3' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image4' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image5' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image6' => ['image', 'mimes:png,jpg,jpeg'],
        // 'overview-image7' => ['image', 'mimes:png,jpg,jpeg'],

        'subjects-image1' => ['image', 'mimes:png,jpg,jpeg'],

        // 'instructors-header-ar' => ['string'],
        // 'instructors-header-en' => ['string'],

        // 'application-description-en' => ['string'],
        // 'application-description-ar' => ['string'],
        // 'application-app_store' => ['string', 'url'],
        // 'application-google_play' => ['string', 'url'],
        // 'application-file' => ['file'],

        'library-description-ar' => ['string'],
        'library-description-en' => ['string'],
        'library-image' => ['image', 'mimes:png,jpg,jpeg'],

        // 'about_us-image' => ['image', 'mimes:png,jpg,jpeg'],
        'about_us-description' => ['string'],
        

        // 'vision-image' => ['image', 'mimes:png,jpg,jpeg'],
        // 'vision-text' => ['string'],
    
        // 'mission-image' => ['string'],
        // 'mission-text' => ['string'],
    
        // 'features-icon1' => ['image', 'mimes:png,jpg,jpeg'],
        // 'features-icon2' => ['image', 'mimes:png,jpg,jpeg'],
        // 'features-icon3' => ['image', 'mimes:png,jpg,jpeg'],

        'features-text1' => ['string'],
        'features-text2' => ['string'],
        'features-text3' => ['string'],
        'features-text4' => ['string'],
        'features-text5' => ['string'],

        'owner_teacher-show' => ['boolean'],
        'owner_teacher-name' => ['string'],
        'owner_teacher-description' => ['string'],
        'owner_teacher-image' => ['image', 'mimes:png,jpg,jpeg'], 
        'owner_teacher-facebook' => ['string', 'url'],
        'owner_teacher-instagram' => ['string', 'url'],
        'owner_teacher-whatsapp' => ['string', 'url'],
        'owner_teacher-telegram' =>['string', 'url'],
        'owner_teacher-youtube' => ['string', 'url'],



        // 'privacy_policy-image' => ['image', 'mimes:png,jpg,jpeg'],
        'privacy_policy-text' => ['string'],
        'info_points-text' => ['string'],


        // 'terms-image' => ['image', 'mimes:png,jpg,jpeg'],
        // 'terms-text' => ['string'],

    
    ];


    public static function getValidationRules(): array
    {
        return [
            'signup' => [
                'phone_number_country_code' => ['required', 'string', 'min:1', 'max:255'],

                'username' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('users', 'username')->whereNull('deleted_at'),
                ],
                'email' => [
                    'nullable',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->whereNull('deleted_at'),
                ],

                'full_name' => ['required', 'string', 'min:5', 'max:255'],
                'location' => 'string|max:255',
                'birth_date' => 'string|date_format:Y-m-d',
                'phone_number' => 'required|string|min:8|max:20',
                'password' => 'required|string|min:8',
                'image' => 'image|mimes:png,jpg,jpeg',
                'fcm_token' => 'string',
            ],
        ];
    }

    /**
     * @IMAGE-KEYS
     * @var array
     */
    public static $imageKeys = [
        'hero-image',
        'subjects-image1',
        'overview-image1',
        'overview-image2',
        'overview-image3',
        'overview-image4',
        'overview-image5',
        'overview-image6',
        'overview-image7',
        'library-image',
        // 'about_us-image',
        'owner_teacher-image',
        'terms-image',
        // 'privacy_policy-image',
        // 'features-icon1',
        // 'features-icon2',
        // 'features-icon3',
        'home-library_image1',
        'auth_exams-image1',

    ];

    /**
     * @VEDIOS-KEYS
     * @var array
     */
    public static $videoKeys = [
        'hero-video',
        'home_admin-video',
    ];

    /**
     * @FILE-KEYS
     * @var array
     */
    public static $fileKeys = [
        'application-file',
    ];

    /**
     * @TRANSLATION-KEYS
     * @var array
     */
    public static array $translatableKeys = [
        // 'cash-info',
        // 'hero-description',
        'sections-header',
        'courses-header',
        'subjects-header',

        // 'overview-description',
        // 'overview-online_degrees',
        // 'overview-short_courses',
        // 'overview-professional_instructors',

        // 'instructors-header',

        'application-description',

        'library-description',
    ];
    /**
     * @COMMA-SEPARATED-KEYS
     * @var array
     */
    public static array $commaSepratadKeys = [];
    public static function home(&$data = [])
    {
        $teacherService = new TeacherService(new UserService());
        $offers = Offer::latest()->limit(5)->get();

        $supers = Section::where('type', 'super')->latest()->get();
        $courses = Section::with('teachers')->where('type', Constants::SECTION_TYPE_COURSES)
            ->withSubSectionLessonTimes()->with(['teachers'])
            ->orderByDesc('sections.created_at')->limit(4)->get();

       
        $data['sections']['data'] = SectionResource::collection($supers);
        $data['courses']['data'] = CourseResource::collection($courses);
        $data['offers']['data'] = OfferResource::collection($offers);

        return $data;
    }

    public static function mobileHome(&$data = [])
    {
        $teacherService = new TeacherService(new UserService());
        // $commentService = new CommentService();

        $supers = Section::where('type', 'super')->latest()->get();

        $offers = Offer::latest()->limit(5)->get();
        $comments = Comment::where('commentable_type', 'platform')
                    ->with(['user:id,username', 'user.images'])
                    ->latest() 
                    ->limit(5) 
                    ->get();
        $courses = Section::with(['teachers', 'sectionStudents'])->where('type', Constants::SECTION_TYPE_COURSES)
            ->withSubSectionLessonTimes()->with(['teachers'])
            ->orderByDesc('sections.created_at')->limit(4)->get();

        Section::mergeSubscribed();

        // $canShowTeachers = Info::where('key', 'show_teachers_section')->first();
        // Log::info('عرض العروض:', ['offers' => $offers]);

        // $data['instructors']['data'] = $canShowTeachers?->value == 'true' ? $teacherService->getAll(Constants::TEACHER_ROLE, false, false, 4, true)->getData()?->data ?? [] : [];
        $data['sections']['data'] = SectionResource::collection($supers);
        $data['offers']['data'] = OfferResource::collection($offers);
        $data['courses']['data'] = CourseResource::collection($courses);
        $data['platform_comments'] = $comments;

        return $data;
    }
}
