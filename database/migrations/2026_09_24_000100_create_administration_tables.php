<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable();
            $table->string('body', 20);
            $table->string('level', 10);
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['parent_id', 'status']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('organizations')->restrictOnDelete();
        });

        Schema::create('organization_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('approval_status', 20)->default('draft');
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'approval_status']);
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('person_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->string('body', 20);
            $table->string('member_number');
            $table->date('joined_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['body', 'member_number']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('user_organization_access', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('period_id')->nullable()->constrained('organization_periods')->restrictOnDelete();
            $table->string('role', 30);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'organization_id', 'role', 'period_id'], 'access_unique');
            $table->index(['organization_id', 'role', 'is_active']);
        });

        Schema::create('management_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('period_id')->constrained('organization_periods')->restrictOnDelete();
            $table->foreignUuid('person_id')->constrained()->restrictOnDelete();
            $table->string('position');
            $table->string('department')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['period_id', 'person_id', 'position']);
        });

        Schema::create('training_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('body', 20);
            $table->string('code', 30);
            $table->string('name');
            $table->string('minimum_organizer_level', 10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['body', 'code']);
        });

        Schema::create('training_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('training_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('location');
            $table->string('approval_status', 20)->default('draft');
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'approval_status']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 50);
            $table->string('title');
            $table->string('document_number')->nullable();
            $table->date('issued_at')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('version', 30)->nullable();
            $table->string('access_level', 20)->default('organization');
            $table->string('status', 20)->default('active');
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->string('scan_status', 20)->default('quarantined');
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'category', 'status']);
        });

        Schema::create('training_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('training_event_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('person_id')->constrained()->restrictOnDelete();
            $table->string('participant_role', 30)->default('participant');
            $table->string('attendance_status', 20)->default('registered');
            $table->string('graduation_status', 20)->default('pending');
            $table->string('certificate_number')->nullable();
            $table->foreignUuid('certificate_document_id')->nullable()->constrained('documents')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['training_event_id', 'person_id']);
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('period_id')->nullable()->constrained('organization_periods')->restrictOnDelete();
            $table->string('body', 20);
            $table->string('direction', 20);
            $table->string('letter_type', 50);
            $table->string('letter_number');
            $table->string('subject');
            $table->date('letter_date');
            $table->string('sender_name');
            $table->string('recipient_name');
            $table->string('status', 20)->default('draft');
            $table->foreignUuid('final_document_id')->nullable()->constrained('documents')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'letter_number']);
            $table->index(['organization_id', 'letter_date']);
        });

        Schema::create('letter_signers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('letter_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('person_id')->constrained()->restrictOnDelete();
            $table->string('position');
            $table->unsignedSmallInteger('signing_order')->default(1);
            $table->timestamps();
            $table->unique(['letter_id', 'person_id', 'position']);
        });

        Schema::create('dispositions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('letter_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('assigned_to')->constrained('users')->restrictOnDelete();
            $table->text('instruction');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['assigned_to', 'status']);
        });

        Schema::create('period_documents', function (Blueprint $table) {
            $table->foreignUuid('period_id')->constrained('organization_periods')->restrictOnDelete();
            $table->foreignUuid('document_id')->constrained()->restrictOnDelete();
            $table->string('requirement_type');
            $table->primary(['period_id', 'document_id']);
        });

        Schema::create('training_documents', function (Blueprint $table) {
            $table->foreignUuid('training_event_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('document_id')->constrained()->restrictOnDelete();
            $table->string('document_type');
            $table->primary(['training_event_id', 'document_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('entity_type');
            $table->uuid('entity_id');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 80);
            $table->string('severity', 20);
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['event_type', 'severity', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (['organizations', 'memberships', 'training_types', 'letters'] as $table) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_body_check CHECK (body IN ('IPNU','IPPNU','BERSAMA'))");
            }
            DB::statement("ALTER TABLE organizations ADD CONSTRAINT organizations_level_check CHECK (level IN ('PC','PAC','PR','PK'))");
            foreach (['organization_periods', 'training_events'] as $table) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_date_check CHECK (starts_at <= ends_at)");
            }
            DB::statement('ALTER TABLE management_assignments ADD CONSTRAINT management_assignments_date_check CHECK (starts_at IS NULL OR ends_at IS NULL OR starts_at <= ends_at)');
            DB::statement('ALTER TABLE user_organization_access ADD CONSTRAINT user_organization_access_date_check CHECK (starts_at IS NULL OR ends_at IS NULL OR starts_at <= ends_at)');
            DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_effective_date_check CHECK (effective_from IS NULL OR effective_until IS NULL OR effective_from <= effective_until)');
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION prevent_audit_mutation() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'audit logs are append-only';
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW EXECUTE FUNCTION prevent_audit_mutation();
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('training_documents');
        Schema::dropIfExists('period_documents');
        Schema::dropIfExists('dispositions');
        Schema::dropIfExists('letter_signers');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('training_participants');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('training_events');
        Schema::dropIfExists('training_types');
        Schema::dropIfExists('management_assignments');
        Schema::dropIfExists('user_organization_access');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('organization_periods');
        Schema::dropIfExists('organizations');
    }
};
