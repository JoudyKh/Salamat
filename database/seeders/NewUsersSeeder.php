<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\User;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Constants\Constants;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class NewUsersSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
    //Role::truncate() ;

       
        

      

        // $student = User::create([
        //     'username' => 'student',
        //     'email' => 'abeer1@gmail.com',
        //     'father_name' => 'student',
        //     'mother_name' => 'student',
        //     'phone_number' => '+963967213544',
        //     'email_verified_at' => Carbon::now(),
        //     'password' => Hash::make('12345678'),
        //     'is_active' => '1',
        // ]);

        // $student->assignRole(Constants::STUDENT_ROLE);

        
        // $student = User::create([
        //     'username' => 'student',
        //     'email' => 'abeer2@gmail.com',
        //     'father_name' => 'student',
        //     'mother_name' => 'student',
        //     'phone_number' => '+963967213544',
        //     'email_verified_at' => Carbon::now(),
        //     'password' => Hash::make('12345678'),
        //     'is_active' => '1',
        // ]);

        // $student->assignRole(Constants::STUDENT_ROLE);

           User::factory()
            ->count(80)
            ->create()
            ->each(fn($user) => $user->assignRole(Constants::STUDENT_ROLE));
    }
}
