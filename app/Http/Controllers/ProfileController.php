<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    const AVATAR_PREFIX = 'lms_files/avatar_';

    // ============================================================
    // GET MY PROFILE
    // ============================================================
    public function getProfile()
    {
        return response()->json([
            'success' => true,
            'data'    => $this->profileData(auth()->user()),
        ]);
    }

    // ============================================================
    // UPDATE MY PROFILE (only the fields that are sent)
    // ============================================================
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'first_name'       => 'sometimes|required|string|max:100',
            'last_name'        => 'sometimes|required|string|max:100',
            'email'            => 'sometimes|required|email|max:255|unique:users,email,' . $user->id,
            'avatar'           => 'sometimes|required|file|mimes:jpg,jpeg,png,gif,webp|max:5120',
            'password'         => 'sometimes|required|string|min:6|confirmed',
            'current_password' => 'nullable|string',
        ]);

        $changesPassword = $request->filled('password');
        $changesEmail = $request->filled('email') && $request->email !== $user->email;

        // Email and password control access to the account
        if (
            ($changesPassword || $changesEmail) &&
            !Hash::check((string) $request->current_password, $user->password)
        ) {
            $message = 'Enter your current password to change your email or password.';

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors'  => ['current_password' => [$message]],
            ], 422);
        }

        // Role, approval and block fields are left out on purpose
        $data = $request->only(['first_name', 'last_name', 'email', 'password']);
        $oldAvatar = $user->avatar;

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $path = self::AVATAR_PREFIX . Str::random(20) . '.' . $file->extension();
            $file->move(public_path('lms_files'), basename($path));
            $data['avatar'] = $path;
        }

        $user->update($data);

        // Some accounts have initials as their avatar, so only delete uploaded files
        if (isset($data['avatar']) && Str::startsWith($oldAvatar, self::AVATAR_PREFIX)) {
            @unlink(public_path($oldAvatar));
        }

        if ($changesPassword) {
            // Log out the other devices, keep this one
            $user->tokens()
                ->where('id', '!=', $user->currentAccessToken()->id)
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => $this->profileData($user),
        ]);
    }

    private function profileData(User $user)
    {
        $user->load('role:id,role_name');

        return array_merge(
            $user->only(['id', 'first_name', 'last_name', 'email', 'role_id', 'role', 'avatar']),
            [
                'avatar_url' => Str::startsWith($user->avatar, self::AVATAR_PREFIX)
                    ? asset($user->avatar)
                    : null,
            ]
        );
    }
}
