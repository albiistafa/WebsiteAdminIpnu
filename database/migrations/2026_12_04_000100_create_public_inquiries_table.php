<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_inquiries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_code', 32)->unique();
            $table->foreignUuid('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 30);
            $table->string('body', 20);
            $table->string('full_name', 100);
            $table->string('institution', 120);
            $table->string('pac_name', 80);
            $table->string('whatsapp', 25);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['organization_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE public_inquiries ADD CONSTRAINT public_inquiries_body_check CHECK (body IN ('IPNU','IPPNU'))");
            DB::statement("ALTER TABLE public_inquiries ADD CONSTRAINT public_inquiries_service_check CHECK (service_type IN ('makesta','sirekan','cbp','administrasi'))");
            DB::statement("ALTER TABLE public_inquiries ADD CONSTRAINT public_inquiries_status_check CHECK (status IN ('new','in_progress','completed','archived'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public_inquiries');
    }
};
