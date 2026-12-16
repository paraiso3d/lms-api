<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentComment extends Model
{
    protected $fillable = [
        'assignment_id',
        'user_id',
        'parent_comment_id',
        'comment',
        'is_archived',
    ];

    protected $casts = [
        'is_archived' => 'boolean',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies()
    {
        return $this->hasMany(AssignmentComment::class, 'parent_comment_id')
            ->where('is_archived', 0)
            ->orderBy('id', 'asc');
    }
}
