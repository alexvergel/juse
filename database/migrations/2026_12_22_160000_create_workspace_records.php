<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('kind', 24);
            $table->string('title', 180);
            $table->string('status', 30);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('related_id')->nullable()->constrained('workspace_records')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 80)->nullable();
            $table->string('segment', 80)->nullable();
            $table->string('contact')->nullable();
            $table->string('priority', 20)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('due_on')->nullable();
            $table->text('details')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['company_id', 'kind', 'code']);
            $table->index(['company_id', 'kind', 'status']);
            $table->index(['kind', 'due_on']);
        });
        Schema::create('workspace_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->text('body')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_entries');
        Schema::dropIfExists('workspace_records');
    }
};
