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
            'class:id,class_name',
            'topic:id,topic_name'
        ])
            ->where('is_archived', 0)
            ->whereNotNull('due_date');

        /*
        Filter by class
        */
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        /*
        Teachers only see their classes
        */
        if ($user->role == 'Teacher') {

            $query->whereHas('class', function ($q) use ($user) {
                $q->where('teacher_id', $user->id);
            });
        }

        /*
        Students only see enrolled classes
        */
        if ($user->role == 'Student') {

            $query->whereHas('class.students', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        $assignments = $query->get();

        $events = $assignments->map(function ($assignment) {

            return [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'class_id' => $assignment->class_id,
                'class_name' => $assignment->class->class_name,
                'topic' => $assignment->topic?->topic_name,
                'due_date' => $assignment->due_date,
                'max_points' => $assignment->max_points,

                // FullCalendar fields
                'start' => $assignment->due_date,
                'end' => $assignment->due_date,
                'allDay' => true,
                'color' => '#1a73e8'
            ];
        });

        return response()->json([
            'success' => true,
            'events' => $events
        ]);
    }

    public function getCalendarClasses()
    {
        $user = auth()->user();

        if ($user->role == 'Teacher') {

            $classes = Classess::where('teacher_id', $user->id)
                ->select('id', 'class_name')
                ->orderBy('class_name')
                ->get();
        } else {

            $classes = $user->classes()
                ->select('classes.id', 'class_name')
                ->orderBy('class_name')
                ->get();
        }

        return response()->json([
            'success' => true,
            'classes' => $classes
        ]);
    }
}
