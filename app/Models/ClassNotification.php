<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassNotification extends Model
{
    protected $fillable = [
        'user_id',
        'class_id',
        'actor_id',
        'type',
        'reference_id',
        'title',
        'message',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function class()
    {
        return $this->belongsTo(Classess::class, 'class_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Notify the given users about something that happened in a class.
     * The person who triggered it is never notified.
     *
     * A failure here is logged, not thrown: it must not undo or hide
     * the assignment, quiz or comment that was just saved.
     */
    public static function send(Classess $class, $userIds, $type, $title, $message = null, $referenceId = null)
    {
        try {
            $actorId = auth()->id();

            $rows = collect($userIds)
                ->filter()
                ->unique()
                ->reject(fn($id) => $id == $actorId)
                ->map(fn($id) => [
                    'user_id'      => $id,
                    'class_id'     => $class->id,
                    'actor_id'     => $actorId,
                    'type'         => $type,
                    'reference_id' => $referenceId,
                    'title'        => $title,
                    'message'      => $message === null ? null : mb_substr($message, 0, 500),
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);

            foreach ($rows->chunk(500) as $chunk) {
                self::insert($chunk->values()->all());
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
