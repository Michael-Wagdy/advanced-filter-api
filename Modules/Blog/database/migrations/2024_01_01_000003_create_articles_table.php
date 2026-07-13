<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function driverName(): string
    {
        return config('database.default');
    }

    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('body');
            $table->string('status')->default('draft')->index();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'view_count']);
            $table->index(['category_id', 'status']);

            if ($this->driverName() !== 'sqlite') {
                $table->fullText(['title', 'body']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
