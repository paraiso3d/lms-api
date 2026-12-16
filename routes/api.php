<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ClassessController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ClassCommentController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
*/

//TEST




Route::middleware('auth:sanctum')->prefix('admin')->group(function () {

    // User Listings
    Route::get('/users', [AdminController::class, 'getUsers']);
    Route::get('/users/pending', [AdminController::class, 'pendingUsers']);
    Route::get('/users/approved', [AdminController::class, 'approvedUsers']);
    Route::get('/users/rejected', [AdminController::class, 'rejectedUsers']);
    Route::get('/users/blocked', [AdminController::class, 'blockedUsers']);

    // User Actions
    Route::post('/users/{id}/approve', [AdminController::class, 'approveUser']);
    Route::post('/users/{id}/reject', [AdminController::class, 'rejectUser']);
    Route::post('/users/{id}/block', [AdminController::class, 'blockUser']);
    Route::post('/users/{id}/unblock', [AdminController::class, 'unblockUser']);
});

//AUTH
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword']);
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);
});

//PROFILE (logged-in user)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'getProfile']);
    Route::post('update/profile', [ProfileController::class, 'updateProfile']);
});

//ROLES
Route::get('/roles', [RoleController::class, 'listActiveRoles']);
Route::get('/roles/{id}', [RoleController::class, 'getRole']);
Route::post('create/roles', [RoleController::class, 'createRole']);
Route::post('update/roles/{id}', [RoleController::class, 'updateRole']);
Route::post('archive/roles/{id}', [RoleController::class, 'archiveRole']);
Route::post('restore/roles/{id}', [RoleController::class, 'restoreRole']);


//USERS
Route::get('/users', [UserController::class, 'listActiveUsers']);
Route::get('/users/{id}', [UserController::class, 'getUser']);
Route::post('create/users', [UserController::class, 'createUser']);
Route::post('update/users/{id}', [UserController::class, 'updateUser']);
Route::post('archive/users/{id}', [UserController::class, 'archiveUser']);


//CLASSES
Route::middleware('auth:sanctum')->get('/classes', [ClassessController::class, 'listActiveClasses']);
Route::middleware('auth:sanctum')->get('/archive/classes', [ClassessController::class, 'listArchivedClasses']);
Route::get('/classes/{classId}/people', [ClassessController::class, 'getClassPeople']);
Route::get('/classes/{classId}/grades', [ClassessController::class, 'getClassGrades']);
Route::get('/classes/{id}', [ClassessController::class, 'getClass']);
Route::middleware('auth:sanctum')->post('create/classes', [ClassessController::class, 'createClass']);
Route::middleware('auth:sanctum')->post('join/classes', [ClassessController::class, 'joinClass']);
Route::post('update/classes/{id}', [ClassessController::class, 'updateClass']);
Route::post('archive/classes/{id}', [ClassessController::class, 'archiveClass']);
Route::post('restore/classes/{id}', [ClassessController::class, 'restoreClass']);
Route::post('leave/classes/{id}', [ClassessController::class, 'leaveClass'])->middleware('auth:sanctum');
Route::post('remove/classes/{classId}/{studentId}', [ClassessController::class, 'removeStudent'])->middleware('auth:sanctum');

Route::get('/classes/{classId}/pending-students', [ClassessController::class, 'getPendingStudents'])->middleware('auth:sanctum');
Route::post('approve/classes/{classId}/{studentId}', [ClassessController::class, 'approveStudent'])->middleware('auth:sanctum');

// ASSIGNMENTS
Route::middleware('auth:sanctum')->post('create/assignments', [AssignmentController::class, 'createAssignment']);
Route::get('/classes/{class_id}/assignments', [AssignmentController::class, 'getAssignments'])->middleware(['auth:sanctum']);
Route::get('/assignments/{id}', [AssignmentController::class, 'getAssignment']);
Route::post('update/assignments/{id}', [AssignmentController::class, 'updateAssignment']);
Route::delete('delete/assignments/{id}', [AssignmentController::class, 'deleteAssignment']);
Route::get(
    '/assignments/{assignmentId}/students/{studentId}/details',
    [AssignmentController::class, 'getStudentAssignmentSubmission']
);
Route::post('/submissions/{submissionId}/private-comment', [AssignmentController::class, 'sendPrivateComment'])
    ->middleware('auth:sanctum');
// SUBMISSIONS
Route::middleware('auth:sanctum')->post('/assignments/{assignment_id}/submit', [AssignmentController::class, 'submit']);
Route::post('/submissions/{submission_id}/grade', [AssignmentController::class, 'gradeSubmission']);
Route::post('/submissions/{submissionId}/comments', [AssignmentController::class, 'sendComment'])
    ->middleware('auth:sanctum');
Route::get('/getsubmissions/{submissionId}/comments', [AssignmentController::class, 'getSubmissionComments'])
    ->middleware('auth:sanctum');


// QUIZZES
Route::post('/quizzes', [QuizController::class, 'createQuiz'])->middleware('auth:sanctum');
Route::get('/quizzes/{quizId}', [QuizController::class, 'getQuiz']);
Route::post('/quizzes/{quizId}/questions', [QuizController::class, 'addQuestion'])->middleware('auth:sanctum');
Route::post('/quizzes/{quizId}/submit', [QuizController::class, 'submitQuiz']);
Route::post('/quizzes/{quizId}/archive', [QuizController::class, 'archiveQuiz']);
Route::get('/quizzes/{quizId}/results', [QuizController::class, 'getQuizResults']);

// ANNOUNCEMENTS, CLASS COMMENTS, CLASS NOTIFICATIONS
Route::middleware('auth:sanctum')->group(function () {
    Route::post('create/announcements', [AnnouncementController::class, 'createAnnouncement']);
    Route::get('/classes/{classId}/announcements', [AnnouncementController::class, 'getAnnouncements']);
    Route::get('/announcements/{id}', [AnnouncementController::class, 'getAnnouncement']);
    Route::post('update/announcements/{id}', [AnnouncementController::class, 'updateAnnouncement']);
    Route::post('archive/announcements/{id}', [AnnouncementController::class, 'archiveAnnouncement']);

    // {type} is assignments or announcements
    Route::get('/{type}/{id}/comments', [ClassCommentController::class, 'getComments'])
        ->where('type', 'assignments|announcements');
    Route::post('/{type}/{id}/comments', [ClassCommentController::class, 'addComment'])
        ->where('type', 'assignments|announcements');
    Route::post('archive/{type}/{id}/comments/{commentId}', [ClassCommentController::class, 'archiveComment'])
        ->where('type', 'assignments|announcements');

    Route::get('/notifications', [NotificationController::class, 'getNotifications']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
});

// DISCUSSIONS
Route::post('/discussions', [DiscussionController::class, 'createDiscussion']);
Route::get('/classes/{classId}/discussions', [DiscussionController::class, 'getDiscussions']);
Route::get('/discussions/{id}', [DiscussionController::class, 'getDiscussion']);
Route::post('/discussions/{discussionId}/reply', [DiscussionController::class, 'addReply']);
Route::post('/discussions/{id}/archive', [DiscussionController::class, 'archiveDiscussion']);

//Topic
Route::get('/topics', [TopicController::class, 'getTopics']);
Route::get('/topics/{id}', [TopicController::class, 'getTopicID']);

Route::post('/create/topics', [TopicController::class, 'createTopic']);
Route::post('/update/topics/{id}', [TopicController::class, 'updateTopic']);
Route::post('/archive/topics/{id}', [TopicController::class, 'deleteTopic']);

//Calendar
Route::middleware('auth:sanctum')->get('/calendar', [CalendarController::class, 'getCalendar']);
Route::middleware('auth:sanctum')->get('/calendar/classes', [CalendarController::class, 'getCalendarClasses']);


//DROPDOWN
route::get('/dropdown/topics', [TopicController::class, 'dropdownTopics']);
