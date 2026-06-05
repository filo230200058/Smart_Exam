<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\Option;
use App\Models\Question;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $doctorRole = Role::create(['name' => 'Doctor', 'slug' => 'doctor']);
        $studentRole = Role::create(['name' => 'Student', 'slug' => 'student']);

        $department = Department::create(['name' => 'Computer Science', 'code' => 'CS']);

        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@university.test',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
            'department_id' => $department->id,
        ]);

        $doctor = User::create([
            'name' => 'Dr. Ahmed',
            'email' => 'doctor@university.test',
            'password' => Hash::make('password'),
            'role_id' => $doctorRole->id,
            'department_id' => $department->id,
        ]);

        User::factory(20)->create([
            'role_id' => $studentRole->id,
            'department_id' => $department->id,
        ]);

        $course = Course::create([
            'name' => 'Data Structures',
            'code' => 'CS201',
            'department_id' => $department->id,
            'doctor_id' => $doctor->id,
            'description' => 'Core data structures course.',
        ]);

        $exam = Exam::create([
            'course_id' => $course->id,
            'doctor_id' => $doctor->id,
            'title' => 'Midterm Examination',
            'description' => 'Covers arrays, linked lists and trees.',
            'subject' => 'Data Structures',
            'duration_minutes' => 60,
            'start_time' => now()->subHour(),
            'end_time' => now()->addDays(3),
            'total_marks' => 100,
            'instructions' => 'Read all questions carefully.',
            'randomize_questions' => true,
            'auto_grading' => true,
            'is_published' => true,
        ]);

        $q1 = Question::create([
            'exam_id' => $exam->id,
            'type' => 'mcq',
            'question_text' => 'Which data structure uses FIFO order?',
            'marks' => 5,
            'position' => 1,
        ]);

        Option::insert([
            ['question_id' => $q1->id, 'option_text' => 'Stack', 'is_correct' => false, 'position' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['question_id' => $q1->id, 'option_text' => 'Queue', 'is_correct' => true, 'position' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['question_id' => $q1->id, 'option_text' => 'Tree', 'is_correct' => false, 'position' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
