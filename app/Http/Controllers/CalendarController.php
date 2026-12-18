<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Assignment;
use App\Models\Classess;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function getCalendar(Request $request)
    {
        $user = auth()->user();

        $query = Assignment::with([
            'class:id,class_name,teacher_id',
            'topic:id,topic_name'
        ])
            ->where('is_archived', 0)
            ->whereNotNull('due_date');

        // Filter by selected class
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        // Teacher: only assignments from their own classes
        if ($user->role->role_name === 'teacher') {

            $query->whereHas('class', function ($q) use ($user) {
                $q->where('teacher_id', $user->id);
            });
        }

        // Student: only assignments from approved enrolled classes
        if ($user->role->role_name === 'student') {

            $query->whereHas('class.students', function ($q) use ($user) {
                // wherePivot() does not work inside whereHas(), so name the pivot column directly
                $q->where('users.id', $user->id)
                    ->where('class_student.approval_status', 'Approved');
            });
        }

        $events = $query->get()->map(function ($assignment) {
            return [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'class_id' => $assignment->class_id,
                'class_name' => $assignment->class->class_name,
                'topic' => optional($assignment->topic)->topic_name,
                'due_date' => $assignment->due_date,
                'max_points' => $assignment->max_points,

                // FullCalendar
                'start' => $assignment->due_date,
                'end' => $assignment->due_date,
                'allDay' => true,
                'backgroundColor' => '#1a73e8',
                'borderColor' => '#1a73e8',
                'textColor' => '#ffffff',
            ];
        });

        return response()->json([
            'success' => true,
            'events' => $events,
        ]);
    }

    public function getCalendarClasses()
    {
        $user = auth()->user();

        if ($user->role->role_name === 'teacher') {

            $classes = Classess::where('teacher_id', $user->id)
                ->where('is_archived', 0)
                ->select('id', 'class_name')
                ->orderBy('class_name')
                ->get();
        } else {

            $classes = Classess::whereHas('students', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
                ->where('is_archived', 0)
                ->select('id', 'class_name')
                ->orderBy('class_name')
                ->get();
        }

        return response()->json([
            'success' => true,
            'classes' => $classes,
        ]);
    }
}
