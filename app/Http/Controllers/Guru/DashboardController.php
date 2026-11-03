<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Get classrooms where this user is the homeroom teacher
        $classrooms = Classroom::with(['students.sppBills'])
            ->where('homeroom_teacher_id', $user->id)
            ->get();

        $totalStudents = $classrooms->sum(fn($c) => $c->students->count());

        $today = Carbon::today();
        $totalArrears = 0;
        foreach ($classrooms as $classroom) {
            foreach ($classroom->students as $student) {
                $totalArrears += $student->sppBills
                    ->where('status', 'unpaid')
                    ->where('due_date', '<', $today)
                    ->sum('amount');
            }
        }

        return view('guru.dashboard', compact('classrooms', 'totalStudents', 'totalArrears'));
    }
}
