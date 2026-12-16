<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordResetController extends Controller
{
    const CODE_MINUTES = 15;
    const MAX_ATTEMPTS = 5;
    const RESEND_SECONDS = 60;

    // ============================================================
    // FORGOT PASSWORD: email a 6-digit code
    // ============================================================
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Same answer whether or not the email exists, so this
        // cannot be used to find out who has an account.
        $response = response()->json([
            'success' => true,
            'message' => 'If that email is registered, a reset code has been sent to it.',
        ]);

        $user = User::where('email', $request->email)
            ->where('is_archived', 0)
            ->first();

        if (!$user) {
            return $response;
        }

        $sentRecently = DB::table('password_reset_codes')
            ->where('email', $user->email)
            ->where('created_at', '>', now()->subSeconds(self::RESEND_SECONDS))
            ->exists();

        if ($sentRecently) {
            return $response;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $user->email],
            [
                'code'       => Hash::make($code),
                'attempts'   => 0,
                'expires_at' => now()->addMinutes(self::CODE_MINUTES),
                'created_at' => now(),
            ]
        );

        try {
            $user->notify(new PasswordResetCode($code, self::CODE_MINUTES));
        } catch (\Throwable $e) {
            report($e);
            DB::table('password_reset_codes')->where('email', $user->email)->delete();

            return response()->json([
                'success' => false,
                'message' => 'The reset email could not be sent. Please try again later.',
            ], 500);
        }

        return $response;
    }

    // ============================================================
    // RESET PASSWORD: check the code and set the new password
    // ============================================================
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'code'     => 'required|digits:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $codes = DB::table('password_reset_codes')->where('email', $request->email);

        // Count the attempt before checking the code, so parallel
        // guesses cannot get past the limit.
        $allowed = (clone $codes)
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        $row = $allowed ? (clone $codes)->first() : null;

        $user = $row && Hash::check($request->code, $row->code)
            ? User::where('email', $request->email)->where('is_archived', 0)->first()
            : null;

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'The code is invalid or has expired.',
            ], 422);
        }

        DB::transaction(function () use ($user, $codes, $request) {
            // The User model hashes the password
            $user->update(['password' => $request->password]);
            $codes->delete();

            // Log out every device
            $user->tokens()->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please log in with your new password.',
        ]);
    }
}
