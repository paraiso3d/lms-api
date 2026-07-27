<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class AdminController extends Controller
{


    public function pendingUsers()
    {
        $users = User::with('role')
            ->where('approval_status', 'Pending')
            ->where('is_archived', 0)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }


    //Approved Users
    public function approvedUsers()
    {
        $users = User::with('role')
            ->where('approval_status', 'Approved')
            ->where('is_archived', 0)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }


    //Rejected Users
    public function rejectedUsers()
    {
        $users = User::with('role')
            ->where('approval_status', 'Rejected')
            ->where('is_archived', 0)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    //Blocked Users
    public function blockedUsers()
    {
        $users = User::with('role')
            ->where('is_blocked', 1)
            ->where('is_archived', 0)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    //Approve User
    public function approveUser($id)
    {
        $user = User::findOrFail($id);

        if ($user->approval_status === 'Approved') {
            return response()->json([
                'success' => false,
                'message' => 'User is already approved.'
            ], 400);
        }

        $user->update([
            'approval_status' => 'Approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User approved successfully.'
        ]);
    }

    //Reject User
    public function rejectUser(Request $request, $id)
    {
        $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $user = User::findOrFail($id);

        $user->update([
            'approval_status' => 'Rejected',
            'rejection_reason' => $request->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User rejected successfully.'
        ]);
    }

    //Block User
    public function blockUser(Request $request, $id)
    {
        $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $user = User::findOrFail($id);

        if ($user->is_blocked) {
            return response()->json([
                'success' => false,
                'message' => 'User is already blocked.'
            ], 400);
        }

        $user->update([
            'is_blocked' => 1,
            'blocked_by' => auth()->id(),
            'blocked_at' => now(),
            'block_reason' => $request->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User blocked successfully.'
        ]);
    }

    //Unblock User
    public function unblockUser($id)
    {
        $user = User::findOrFail($id);

        if (!$user->is_blocked) {
            return response()->json([
                'success' => false,
                'message' => 'User is not blocked.'
            ], 400);
        }

        $user->update([
            'is_blocked' => 0,
            'blocked_by' => null,
            'blocked_at' => null,
            'block_reason' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User unblocked successfully.'
        ]);
    }


    public function getUsers(Request $request)
    {
        $query = User::with('role')
            ->where('is_archived', 0);

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        if ($request->has('is_blocked')) {
            $query->where('is_blocked', $request->boolean('is_blocked'));
        }

        $users = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }
}
