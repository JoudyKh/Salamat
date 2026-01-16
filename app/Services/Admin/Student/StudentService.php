<?php

namespace App\Services\Admin\Student;

use DB;
use App\Models\User;
use App\Models\StudentExam;
use App\Services\Admin\User\UserService;
use App\Http\Requests\Api\Admin\Student\BulkDeleteStudentRequest;


class StudentService extends UserService
{
        public function bulkDelete(BulkDeleteStudentRequest &$request)
        {
                DB::transaction(function()use(&$request){
                        StudentExam::whereIn('student_id' , $request->validated('trash_students'))->delete();
                        User::whereIn('id' , $request->validated('trash_students'))->delete();
                }) ; 
        }

        
        public function activateStudentAccountById($id)
        {
            $user = User::find($id);
        
            if (!$user) {
                throw new \Exception(__('messages.account_not_found'), 404);
            }
        
            if ($user->is_active == 1) {
                throw new \Exception(__('messages.account_already_active'), 400);
            }
        
            $user->is_active = 1;
            $user->save();
        
            return [
                'message' => __('messages.account_activated_successfully')
            ];
        }
        

        public function deactivateStudentAccountById($id)
        {
        $user = User::find($id);

        if (!$user) {
                throw new \Exception(__('messages.account_not_found'), 404);
        }

        if ($user->is_active == 0) {
                throw new \Exception(__('messages.account_already_deactivated'), 400);
        }

        $user->is_active = 0;
        $user->save();

        return [
                'message' => __('messages.account_deactivated_successfully')
            ];
        }

}
