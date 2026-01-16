<?php

namespace App\Services\General\Home;

use App\Constants\MawahbInfo;
use App\Services\General\Info\InfoService;
use App\Services\General\Teacher\TeacherService;

class HomeService
{
    public function __construct(protected InfoService $infoService, protected TeacherService $teacherService)
    {
    }
    public function getHome()
    {
        $data = $this->infoService->getAll();
        return MawahbInfo::home($data);

        // $home_admin = $data['home_admin'] ?? [];
        // $dataToSend = ['home_admin' => $home_admin];
        // return MawahbInfo::home($dataToSend);
    }
}
