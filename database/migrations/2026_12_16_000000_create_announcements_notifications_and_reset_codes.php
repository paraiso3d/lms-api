<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnouncementsNotificationsAndResetCodes extends Migration
{
    public function up()
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('content');
            $table->boolean('is_archived')->default(0);
            $table->timestamps();
        });

        // Same shape as the existing assignment_comments table
        Schema::create('announcement_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('parent_comment_id')->nullable();
            $table->text('comment');
            $table->boolean('is_archived')->default(0);
            $table->timestamps();
        });

        Schema::create('class_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // recipient
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable(); // who triggered it
            $table->string('type', 50);
            $table->unsignedBigInteger('reference_id')->nullable(); // id of the announcement, assignment, quiz...
            $table->string('title');
            $table->string('message', 500)->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('password_reset_codes', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('code'); // hashed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('password_reset_codes');
        Schema::dropIfExists('class_notifications');
        Schema::dropIfExists('announcement_comments');
        Schema::dropIfExists('announcements');
    }
}
