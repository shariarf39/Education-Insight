<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->json('highlights')->nullable()->after('excerpt_en');        // "এক নজরে" key points
            $table->string('source_name')->nullable()->after('location');       // সূত্র
            $table->string('source_url', 500)->nullable()->after('source_name');
            $table->text('correction_note')->nullable()->after('editor_notes'); // সংশোধনী (public)
            $table->timestamp('corrected_at')->nullable()->after('correction_note');
            $table->json('related_ids')->nullable()->after('corrected_at');     // hand-picked related stories
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['highlights', 'source_name', 'source_url', 'correction_note', 'corrected_at', 'related_ids']);
        });
    }
};
