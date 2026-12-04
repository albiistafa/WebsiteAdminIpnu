<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->foreignUuid('recipient_organization_id')->nullable()->constrained('organizations')->restrictOnDelete();
            $table->text('content')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->index(['recipient_organization_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recipient_organization_id');
            $table->dropColumn(['content', 'sent_at']);
        });
    }
};
