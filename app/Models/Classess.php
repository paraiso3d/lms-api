<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classess extends Model
{
    protected $table = 'classes';

    // Mass assignable fields
    protected $fillable = [
        'class_name',
        'section',
        'subject',
        'room',
        'class_code',
        'teacher_id',
        'description',
        'is_archived',
    ];

    // Cast is_archived to boolean
    protected $casts = [
        'is_archived' => 'boolean',
    ];

    /**
     * Relationship: the teacher (owner) of the class
     */
    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id', 'id');
    }

    /**
     * Relationship: students enrolled in this class (many-to-many)
     * Assuming a pivot table 'class_student' with columns: class_id, student_id
     */
    public function students()
    {
        return $this->belongsToMany(
            User::class,
            'class_student',
            'class_id',
            'student_id'
        )
            ->withPivot([
                'approval_status',
                'approved_by',
                'approved_at',
                'rejection_reason',
            ])
            ->withTimestamps();
    }
    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'class_id');
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class, 'class_id');
    }
    public function discussions()
    {
        return $this->hasMany(Discussion::class, 'class_id');
    }
    public function topics()
    {
        return $this->belongsToMany(
            Topic::class,
            'class_topic',
            'class_id',
            'topic_id'
        );
    }

    public function announcements()
    {
        return $this->hasMany(Announcement::class, 'class_id');
    }

    /**
     * IDs of students whose enrollment has been approved.
     */
    public function approvedStudentIds()
    {
        return $this->students()
            ->wherePivot('approval_status', 'Approved')
            ->pluck('users.id');
    }

    /**
     * The class teacher and admins can manage a class.
     */
    public function isManagedBy(User $user)
    {
        return $this->teacher_id == $user->id
            || strtolower($user->role->role_name ?? '') === 'admin';
    }

    /**
     * Managers and approved students can see what is inside a class.
     */
    public function isAccessibleBy(User $user)
    {
        return $this->isManagedBy($user)
            || $this->students()
                ->where('student_id', $user->id)
                ->wherePivot('approval_status', 'Approved')
                ->exists();
    }
}
