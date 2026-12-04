<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_requests', function (Blueprint $table) {
            $table->timestamp('clearance_complete_at')->nullable();
            $table->timestamp('prepare_due_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->foreignId('ready_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('document_request_clearances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained()->cascadeOnDelete();
            $table->string('department');
            $table->string('status')->default('pending');
            $table->text('reason')->nullable();
            $table->text('override_reason')->nullable();
            $table->json('bypassed')->nullable();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at')->nullable();
            $table->timestamp('due_at');
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['document_request_id', 'department']);
            $table->index(['department', 'status', 'due_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "document_requests" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "document_request_clearances" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "notifications" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('document_request_clearances');

        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ready_by');
            $table->dropColumn([
                'clearance_complete_at',
                'prepare_due_at',
                'ready_at',
            ]);
        });
    }
};
