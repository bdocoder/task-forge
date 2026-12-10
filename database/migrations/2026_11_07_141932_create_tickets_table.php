<?php

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('description')->nullable();
            $table->foreignIdFor(Project::class);
            $table->foreignIdFor(User::class, 'author_id');
            $table->foreignIdFor(User::class, 'assignee_id')->nullable();
            $table->string('status')->default(TicketStatus::NOT_STARTED);
            $table->string('type');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
