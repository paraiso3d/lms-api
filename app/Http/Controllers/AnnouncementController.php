<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Classess;
use App\Models\ClassNotification;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    // ============================================================
    // CREATE ANNOUNCEMENT (class teacher or admin)
    // ============================================================
    public function createAnnouncement(Request $request)
    {
        $request->validate([
            'class_id' => 'required|integer',
            'title'    => 'nullable|string|max:255',
            'content'  => 'required|string|max:10000',
        ]);

        $class = Classess::where('id', $request->class_id)
            ->where('is_archived', 0)
            ->first();

        if (!$class) {
            return $this->error('Class not found.', 404);
        }

        if (!$class->isManagedBy(auth()->user())) {
            return $this->error('Only the class teacher can post announcements.', 403);
        }

        $announcement = Announcement::create([
            'class_id' => $class->id,
            'user_id'  => auth()->id(),
            'title'    => $request->input('title'),
            'content'  => $request->input('content'),
        ]);

        ClassNotification::send(
            $class,
            $class->approvedStudentIds(),
            'announcement',
            'New announcement in ' . $class->class_name,
            $announcement->title ?? $announcement->content,
            $announcement->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Announcement posted successfully.',
            'data'    => $announcement->load('user:id,first_name,last_name,avatar'),
        ], 201);
    }

    // ============================================================
    // LIST ANNOUNCEMENTS OF A CLASS
    // ============================================================
    public function getAnnouncements($classId)
    {
        $class = Classess::find($classId);

        if (!$class) {
            return $this->error('Class not found.', 404);
        }

        if (!$class->isAccessibleBy(auth()->user())) {
            return $this->error('You are not a member of this class.', 403);
        }

        $announcements = $class->announcements()
            ->where('is_archived', 0)
            ->with('user:id,first_name,last_name,avatar')
            ->withCount('comments')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $announcements,
        ]);
    }

    // ============================================================
    // GET SINGLE ANNOUNCEMENT
    // ============================================================
    public function getAnnouncement($id)
    {
        $announcement = $this->findAnnouncement($id);

        if (!$announcement) {
            return $this->error('Announcement not found.', 404);
        }

        if (!$announcement->class->isAccessibleBy(auth()->user())) {
            return $this->error('You are not a member of this class.', 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $announcement
                ->unsetRelation('class')
                ->load('user:id,first_name,last_name,avatar')
                ->loadCount('comments'),
        ]);
    }

    // ============================================================
    // UPDATE ANNOUNCEMENT
    // ============================================================
    public function updateAnnouncement(Request $request, $id)
    {
        $request->validate([
            'title'   => 'nullable|string|max:255',
            'content' => 'sometimes|required|string|max:10000',
        ]);

        $announcement = $this->findAnnouncement($id);

        if (!$announcement) {
            return $this->error('Announcement not found.', 404);
        }

        if (!$announcement->class->isManagedBy(auth()->user())) {
            return $this->error('Only the class teacher can edit announcements.', 403);
        }

        $announcement->update($request->only(['title', 'content']));

        return response()->json([
            'success' => true,
            'message' => 'Announcement updated successfully.',
            'data'    => $announcement->unsetRelation('class'),
        ]);
    }

    // ============================================================
    // ARCHIVE ANNOUNCEMENT
    // ============================================================
    public function archiveAnnouncement($id)
    {
        $announcement = $this->findAnnouncement($id);

        if (!$announcement) {
            return $this->error('Announcement not found.', 404);
        }

        if (!$announcement->class->isManagedBy(auth()->user())) {
            return $this->error('Only the class teacher can archive announcements.', 403);
        }

        $announcement->update(['is_archived' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'Announcement archived successfully.',
        ]);
    }

    private function findAnnouncement($id)
    {
        return Announcement::with('class')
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
