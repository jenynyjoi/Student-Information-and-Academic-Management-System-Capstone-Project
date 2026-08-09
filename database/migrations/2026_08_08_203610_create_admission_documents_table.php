<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();

            // psa | photo | sf9 | moral | completion | esc | voucher
            // — see AdmissionApplication::DOCUMENT_DEFS
            $table->string('doc_key');

            $table->string('original_name')->nullable();
            $table->string('path')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();

            // Form 137/SF10 may be deferred to after enrollment instead of uploaded now.
            $table->boolean('to_follow')->default(false);

            // pending | verified | flagged — the Registrar sets these during review.
            $table->string('status')->default('pending');
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->unique(['admission_application_id', 'doc_key']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "admission_documents" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_documents');
    }
};
