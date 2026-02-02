<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->text('responsibilities')->nullable();
            $table->string('job_type')->default('contract'); // full-time, part-time, contract, freelance
            $table->string('location_type')->default('remote'); // remote, hybrid, on-site
            $table->string('location')->nullable();
            $table->string('compensation')->nullable();
            $table->string('compensation_type')->nullable(); // hourly, monthly, project-based, tokens
            $table->string('experience_level')->nullable(); // entry, mid, senior, any
            $table->string('status')->default('open'); // open, closed, filled, draft
            $table->boolean('is_featured')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_listings');
    }
};
