<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\Assignment;
use App\Models\AssignmentComment;
use App\Models\ClassNotification;
use Illuminate\Http\Request;

/**
 * Class comments: visible to everyone in the class.
 * (Comments between one student and the teacher are submission
 * comments, see AssignmentController::sendComment.)
 */
class ClassCommentController extends Controller
{
    // What can be commented on
    const TYPES = [
        'assignments' => [
            'item'    => Assignment::class,
            'comment' => AssignmentComment::class,
            'key'     => 'assignment_id',
        ],
        'announcements' => [
            'item'    => Announcement::class,
            'comment' => AnnouncementComment::class,
            'key'     => 'announcement_id',
        ],
    ];

    // ============================================================
    // LIST CLASS COMMENTS, WITH REPLIES
    // ============================================================
    public function getComments($type, $id)
    {
        $item = $this->findItem($type, $id);

        if (!$item) {
            return $this->error('Not found.', 404);
        }

        if (!$item->class->isAccessibleBy(auth()->user())) {
            return $this->error('You are not a member of this class.', 403);
        }

        $comments = self::TYPES[$type]['comment']::where(self::TYPES[$type]['key'], $item->id)
            ->whereNull('parent_comment_id')
            ->where('is_archived', 0)
            ->with([
                'user:id,first_name,last_name,avatar',
                'replies.user:id,first_name,last_name,avatar',
            ])
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $comments,
        ]);
    }

    // ============================================================
    // ADD CLASS COMMENT OR REPLY
    // ============================================================
    public function addComment(Request $request, $type, $id)
    {
        $request->validate([
            'comment'           => 'required|string|max:2000',
            'parent_comment_id' => 'nullable|integer',
        ]);

        $item = $this->findItem($type, $id);

        if (!$item) {
            return $this->error('Not found.', 404);
        }

        $class = $item->class;
        $user = auth()->user();

        if (!$class->isAccessibleBy($user)) {
            return $this->error('You are not a member of this class.', 403);
        }

        $model = self::TYPES[$type]['comment'];
        $key = self::TYPES[$type]['key'];
        $parent = null;

        if ($request->filled('parent_comment_id')) {
            $parent = $model::where('id', $request->parent_comment_id)
                ->where($key, $item->id)
                ->where('is_archived', 0)
                ->first();

            if (!$parent) {
                return $this->error('The comment you are replying to was not found.', 404);
            }
        }

        $comment = $model::create([
            $key                => $item->id,
            'user_id'           => $user->id,
            // Replies are one level deep: a reply to a reply joins the same thread
            'parent_comment_id' => $parent ? ($parent->parent_comment_id ?? $parent->id) : null,
            'comment'           => $request->comment,
        ]);

        ClassNotification::send(
            $class,
            [$class->teacher_id, $parent->user_id ?? null],
            rtrim($type, 's') . '_comment', // assignment_comment or announcement_comment
            "{$user->first_name} {$user->last_name} commented in {$class->class_name}",
            $comment->comment,
            $item->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Comment added successfully.',
            'data'    => $comment->load('user:id,first_name,last_name,avatar'),
        ], 201);
    }

    // ============================================================
    // ARCHIVE COMMENT (its author, the class teacher or an admin)
    // ============================================================
    public function archiveComment($type, $id, $commentId)
    {
        $item = $this->findItem($type, $id);

        $comment = $item
            ? self::TYPES[$type]['comment']::where('id', $commentId)
                ->where(self::TYPES[$type]['key'], $item->id)
                ->where('is_archived', 0)
                ->first()
            : null;

        if (!$comment) {
            return $this->error('Comment not found.', 404);
        }

        $user = auth()->user();

        if ($comment->user_id != $user->id && !$item->class->isManagedBy($user)) {
            return $this->error('Unauthorized.', 403);
        }

        $comment->update(['is_archived' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'Comment archived successfully.',
        ]);
    }

    private function findItem($type, $id)
    {
        return self::TYPES[$type]['item']::with('class')
            ->whereHas('class')
            ->where('id', $id)
            ->where('is_archived', 0)
            ->first();
    }

    private function error($message, $status)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
