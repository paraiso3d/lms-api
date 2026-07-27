<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use Illuminate\Http\Request;
use App\Models\Classess;
use App\Models\Assignment;


class TopicController extends Controller
{
    // ============================================================
    // CREATE TOPIC
    // ============================================================
    public function createTopic(Request $request)
    {
        $request->validate([
            'topic_name'    => 'required|string|max:255|unique:topics,topic_name',
            'class_id'      => 'required|exists:classes,id',
            'assignment_id' => 'required|exists:assignments,id',
        ]);

        // Create the topic
        $topic = Topic::create([
            'topic_name' => $request->topic_name,
        ]);

        // Attach topic to class
        $class = Classess::findOrFail($request->class_id);
        $class->topics()->attach($topic->id);

        // Assign the topic to the specified assignment
        $assignment = Assignment::where('id', $request->assignment_id)
            ->where('class_id', $request->class_id)
            ->firstOrFail();

        $assignment->update([
            'topic_id' => $topic->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topic created and assigned successfully.',
            'data' => [
                'topic' => $topic,
                'assignment' => $assignment,
            ],
        ], 201);
    }


    // ============================================================
    // GET ALL TOPICS
    // ============================================================
    public function getTopics()
    {
        $topics = Topic::where('is_archived', 0)
            ->orderBy('topic_name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $topics,
        ]);
    }

    // ============================================================
    // GET SINGLE TOPIC
    // ============================================================
    public function getTopic($id)
    {
        $topic = Topic::where('id', $id)
            ->where('is_archived', 0)
            ->first();

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topic not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $topic,
        ]);
    }

    // ============================================================
    // UPDATE TOPIC
    // ============================================================
    public function updateTopic(Request $request, $id)
    {
        $topic = Topic::where('id', $id)
            ->where('is_archived', 0)
            ->first();

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topic not found.',
            ], 404);
        }

        $request->validate([
            'topic_name' => 'required|string|max:255|unique:topics,topic_name,' . $id,
        ]);

        $topic->update([
            'topic_name' => $request->topic_name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topic updated successfully.',
            'data' => $topic,
        ]);
    }

    // ============================================================
    // ARCHIVE TOPIC
    // ============================================================
    public function deleteTopic($id)
    {
        $topic = Topic::find($id);

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topic not found.',
            ], 404);
        }

        $topic->update([
            'is_archived' => 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Topic archived successfully.',
        ]);
    }

    public function dropdownTopics()
    {
        $topics = Topic::where('is_archived', 0)
            ->orderBy('topic_name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $topics,
        ]);
    }
}
