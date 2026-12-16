<?php

namespace App\Http\Controllers;

use App\Models\Classess as ClassModel;
use App\Models\ClassNotification;
use App\Models\User;
use Illuminate\Http\Request;

class ClassessController extends Controller
{

    // Remove a student from a class
    public function removeStudent(Request $request, $classId, $studentId)
    {
        $user = auth()->user();

        $class = ClassModel::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        // Only the class teacher or an admin can remove students
        if (
            $class->teacher_id != $user->id &&
            strtolower($user->role->role_name ?? '') !== 'admin'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (!$class->students()->where('student_id', $studentId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Student is not enrolled in this class.',
            ], 404);
        }

        $class->students()->detach($studentId);

        return response()->json([
            'success' => true,
            'message' => 'Student removed from the class successfully.',
        ]);
    }

    // Leave a class
    public function leaveClass($classId)
    {
        $user = auth()->user();

        $class = ClassModel::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        if (!$class->students()->where('student_id', $user->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'You are not enrolled in this class.',
            ], 404);
        }

        $class->students()->detach($user->id);

        return response()->json([
            'success' => true,
            'message' => 'You have successfully left the class.',
        ]);
    }
    /**
     * List all active classes.
     */
    public function listActiveClasses()
    {
        $user = auth()->user();

        $user->load('role');

        $query = ClassModel::where('is_archived', 0)
            ->with([
                'teacher',

                // Load assigned topics
                'topics:id,topic_name',

                'assignments' => function ($q) {
                    $q->where('is_archived', 0)
                        ->with([
                            'topic:id,topic_name'
                        ])
                        ->select(
                            'id',
                            'class_id',
                            'title',
                            'due_date',
                            'max_points',
                            'topic_id'
                        )
                        ->orderBy('created_at', 'desc');
                },

                'quizzes' => function ($q) {
                    $q->where('is_archived', 0)
                        ->select(
                            'id',
                            'class_id',
                            'title',
                            'due_date'
                        )
                        ->orderBy('created_at', 'desc');
                }
            ])
            ->orderBy('id', 'asc');

        $role = strtolower($user->role->role_name ?? '');

        if ($role === 'teacher') {

            $query->where('teacher_id', $user->id);
        } elseif ($role === 'student') {

            // Check if the student has any pending join requests
            $pendingClasses = ClassModel::whereHas('students', function ($q) use ($user) {
                $q->where('student_id', $user->id)
                    ->where('class_student.approval_status', 'Pending');
            })->get(['id', 'class_name', 'class_code']);

            // Only show approved classes
            $query->whereHas('students', function ($q) use ($user) {
                $q->where('student_id', $user->id)
                    ->where('class_student.approval_status', 'Approved');
            });
        } elseif ($role !== 'admin') {

            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $classes = $query->get();

        return response()->json([
            'success' => true,
            'role_name' => $user->role->role_name ?? null,
            'message' => isset($pendingClasses) && $pendingClasses->isNotEmpty()
                ? 'You have class join request(s) waiting for teacher approval.'
                : null,
            'pending_classes' => $pendingClasses ?? [],
            'data' => $classes,
        ]);
    }

    public function listArchivedClasses()
    {
        $user = auth()->user();

        $user->load('role');

        $query = ClassModel::where('is_archived', 1)
            ->with([
                'teacher',

                // Load assigned topics
                'topics:id,topic_name',

                'assignments' => function ($q) {
                    $q->with([
                        'topic:id,topic_name'
                    ])
                        ->select(
                            'id',
                            'class_id',
                            'title',
                            'due_date',
                            'max_points',
                            'topic_id',
                            'is_archived'
                        )
                        ->orderBy('created_at', 'desc');
                },

                'quizzes' => function ($q) {
                    $q->select(
                        'id',
                        'class_id',
                        'title',
                        'due_date',
                        'is_archived'
                    )
                        ->orderBy('created_at', 'desc');
                }
            ])
            ->orderBy('id', 'asc');

        $role = strtolower($user->role->role_name ?? '');

        if ($role === 'teacher') {
            $query->where('teacher_id', $user->id);
        } elseif ($role === 'student') {
            $query->whereHas('students', function ($q) use ($user) {
                $q->where('student_id', $user->id);
            });
        } elseif ($role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $classes = $query->get();

        return response()->json([
            'success'   => true,
            'role_name' => $user->role->role_name ?? null,
            'data'      => $classes,
        ]);
    }


    public function getClassPeople($classId)
    {
        $class = ClassModel::with([
            'teacher:id,first_name,last_name,email',
            'students:id,first_name,last_name,email'
        ])->find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'teacher' => $class->teacher ? [
                    'full_name' => $class->teacher->first_name . ' ' . $class->teacher->last_name,
                    'email'     => $class->teacher->email
                ] : null,

                'students' => $class->students->map(function ($student) {
                    return [
                        'full_name' => $student->first_name . ' ' . $student->last_name,
                        'email'     => $student->email
                    ];
                })
            ]
        ]);
    }



    /**
     * Create a new class.
     */
    public function createClass(Request $request)
    {
        $request->validate([
            'class_name'  => 'required|string|max:150',
            'section'     => 'nullable|string|max:100',
            'subject'     => 'nullable|string|max:150',
            'room'        => 'nullable|string|max:50',
            'description' => 'nullable|string',

            // Topics
            'topics'      => 'nullable|array',
            'topics.*'    => 'exists:topics,id',
        ]);

        // Authenticated user = teacher
        $teacherId = auth()->id();

        // Block non-teachers
        if (auth()->user()->role->role_name !== 'teacher') {
            return response()->json([
                'success' => false,
                'message' => 'Only teachers can create classes.',
            ], 403);
        }

        // Auto-generate class code
        $classCode = $this->generateClassCode();

        // Ensure unique code
        while (ClassModel::where('class_code', $classCode)->exists()) {
            $classCode = $this->generateClassCode();
        }

        // Create class
        $class = ClassModel::create([
            'class_name'  => $request->class_name,
            'section'     => $request->section,
            'subject'     => $request->subject,
            'room'        => $request->room,
            'teacher_id'  => $teacherId,
            'description' => $request->description,
            'class_code'  => $classCode,
        ]);

        // Assign selected topics
        if ($request->filled('topics')) {
            $class->topics()->sync($request->topics);
        }

        // Load topics for the response
        $class->load('topics');

        return response()->json([
            'success' => true,
            'message' => 'Class created successfully.',
            'data' => $class,
        ], 201);
    }




    /**
     * Student joins a class using a class code.
     */
    public function joinClass(Request $request)
    {
        $request->validate([
            'class_code' => 'required|string|exists:classes,class_code',
        ]);

        // Authenticated student
        $student = auth()->user();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        // Find the class
        $class = ClassModel::where('class_code', $request->class_code)
            ->where('is_archived', 0)
            ->first();

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found or is archived.',
            ], 404);
        }

        // Check existing join request/enrollment
        $existing = $class->students()
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {

            switch ($existing->pivot->approval_status) {

                case 'Pending':
                    return response()->json([
                        'success' => false,
                        'message' => 'Your join request is still pending teacher approval.',
                    ], 409);

                case 'Approved':
                    return response()->json([
                        'success' => false,
                        'message' => 'You are already enrolled in this class.',
                    ], 409);

                case 'Rejected':
                    // Allow student to send another request
                    $class->students()->updateExistingPivot($student->id, [
                        'approval_status' => 'Pending',
                        'approved_by' => null,
                        'approved_at' => null,
                        'rejection_reason' => null,
                        'updated_at' => now(),
                    ]);

                    $this->notifyJoinRequest($class, $student);

                    return response()->json([
                        'success' => true,
                        'message' => 'Your join request has been resubmitted. Waiting for teacher approval.',
                    ]);
            }
        }

        // Create pending request
        $class->students()->attach($student->id, [
            'approval_status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->notifyJoinRequest($class, $student);

        return response()->json([
            'success' => true,
            'message' => 'Join request sent successfully. Waiting for teacher approval.',
        ]);
    }

    public function approveStudent($classId, $studentId)
    {
        $teacher = auth()->user();

        $class = ClassModel::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $updated = $class->students()->updateExistingPivot($studentId, [
            'approval_status' => 'Approved',
            'approved_by' => $teacher->id,
            'approved_at' => now(),
            'updated_at' => now(),
        ]);

        if ($updated) {
            ClassNotification::send(
                $class,
                [$studentId],
                'enrollment_approved',
                'You are now enrolled in ' . $class->class_name
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Student approved successfully.',
        ]);
    }

    public function getPendingStudents($classId)
    {
        $user = auth()->user();

        $class = ClassModel::find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        if ($user->role->role_name !== 'admin' && $class->teacher_id != $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }
        $pendingStudents = $class->students()
            ->wherePivot('approval_status', 'Pending')
            ->select(
                'users.id',
                'users.first_name',
                'users.last_name',
                'users.email',
                'users.avatar'
            )
            ->withPivot(
                'approval_status',
                'created_at'
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendingStudents,
        ]);
    }


    /**
     * Get class details by ID.
     */
    public function getClass($id)
    {
        $class = ClassModel::where('id', $id)
            ->where('is_archived', 0)
            ->with([
                'teacher',

                // Only approved students
                'students' => function ($q) {
                    $q->wherePivot('approval_status', 'Approved');
                },

                // Assigned topics
                'topics:id,topic_name',

                'assignments' => function ($q) {
                    $q->where('is_archived', 0)
                        ->with([
                            'topic:id,topic_name'
                        ])
                        ->select(
                            'id',
                            'class_id',
                            'title',
                            'due_date',
                            'max_points',
                            'topic_id'
                        )
                        ->orderBy('created_at', 'desc');
                },

                'quizzes' => function ($q) {
                    $q->where('is_archived', 0)
                        ->select(
                            'id',
                            'class_id',
                            'title',
                            'due_date'
                        )
                        ->orderBy('created_at', 'desc');
                },

                // Discussions with attachments and replies
                'discussions' => function ($q) {
                    $q->where('is_archived', 0)
                        ->with([
                            'attachments' => function ($a) {
                                $a->where('is_archived', 0)
                                    ->select(
                                        'id',
                                        'discussion_id',
                                        'file_name',
                                        'file_path'
                                    );
                            },

                            'replies' => function ($r) {
                                $r->where('is_archived', 0)
                                    ->with([
                                        'user:id,first_name,last_name,email'
                                    ])
                                    ->orderBy('created_at', 'asc');
                            }
                        ])
                        ->orderBy('created_at', 'desc');
                }
            ])
            ->first();

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $class,
        ]);
    }
    /**
     * Update an existing class.
     */
    public function updateClass(Request $request, $id)
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        $request->validate([
            'class_name' => 'required|string|max:150',
            'section'    => 'nullable|string|max:100',
            'subject'    => 'nullable|string|max:150',
            'room'       => 'nullable|string|max:50',
            'class_code' => 'required|string|max:12|unique:classes,class_code,' . $id,
            'teacher_id' => 'required|exists:users,id',
            'description' => 'nullable|string',
        ]);

        $class->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Class updated successfully.',
            'data' => $class,
        ]);
    }

    /**
     * Archive (soft delete) a class.
     */
    public function archiveClass($id)
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        $class->update(['is_archived' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'Class archived successfully.',
        ]);
    }

    /**
     * Restore an archived class.
     */
    public function restoreClass($id)
    {
        $class = ClassModel::find($id);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        $class->update(['is_archived' => 0]);

        return response()->json([
            'success' => true,
            'message' => 'Class restored successfully.',
            'data' => $class,
        ]);
    }


    public function getClassGrades($classId)
    {
        $class = ClassModel::with([
            'students:id,first_name,last_name,email',
            'assignments.submissions' => fn($q) => $q->where('is_archived', 0),
            'quizzes.submissions'     => fn($q) => $q->where('is_archived', 0),
        ])->find($classId);

        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found.',
            ], 404);
        }

        $students = $class->students->map(function ($student) use ($class) {

            $assignmentTotal = 0;
            $assignmentMax = 0;

            $assignments = $class->assignments->map(function ($assignment) use ($student, &$assignmentTotal, &$assignmentMax) {

                $submission = $assignment->submissions
                    ->firstWhere('student_id', $student->id);

                $score = $submission->grade ?? 0;

                $assignmentTotal += $score;
                $assignmentMax += $assignment->max_points;

                return [
                    'assignment_id' => $assignment->id,
                    'title' => $assignment->title,
                    'max_points' => $assignment->max_points,
                    'score' => $score,
                    'submitted' => $submission ? true : false,
                    'submission_id' => $submission?->id,
                ];
            });

            $quizTotal = 0;
            $quizMax = 0;

            $quizzes = $class->quizzes->map(function ($quiz) use ($student, &$quizTotal, &$quizMax) {

                $submission = $quiz->submissions
                    ->firstWhere('student_id', $student->id);

                $score = $submission->score ?? 0;

                $quizTotal += $score;
                $quizMax += $quiz->total_points;

                return [
                    'quiz_id' => $quiz->id,
                    'title' => $quiz->title,
                    'total_points' => $quiz->total_points,
                    'score' => $score,
                    'submitted' => $submission ? true : false,
                    'submission_id' => $submission?->id,
                ];
            });

            $overallPercentage = ($assignmentMax + $quizMax) > 0
                ? round((($assignmentTotal + $quizTotal) / ($assignmentMax + $quizMax)) * 100)
                : null;

            return [
                'student_id' => $student->id,
                'student_name' => trim($student->first_name . ' ' . $student->last_name),
                'email' => $student->email,

                // Detailed assignments
                'assignment_details' => $assignments,

                // Detailed quizzes
                'quiz_details' => $quizzes,

                // Totals
                'assignments' => "{$assignmentTotal}/{$assignmentMax}",
                'quizzes' => "{$quizTotal}/{$quizMax}",
                'average' => $overallPercentage !== null ? "{$overallPercentage}%" : '-',
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'class_name' => $class->class_name,
                'grades' => $students,
            ]
        ]);
    }


    /**
     * HELPERS
     */
    private function notifyJoinRequest(ClassModel $class, User $student)
    {
        ClassNotification::send(
            $class,
            [$class->teacher_id],
            'join_request',
            'New join request in ' . $class->class_name,
            "{$student->first_name} {$student->last_name} wants to join.",
            $student->id
        );
    }

    private function generateClassCode()
    {
        $prefix = strtoupper(substr(uniqid(), -4)); // 4 random chars
        $numbers = rand(100, 999);

        return $prefix . $numbers; // Example: A3FQ582
    }
}
