<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Facebook Graph post id ("{page_id}_{post_id}") so a post is never imported twice.
            $table->string('facebook_post_id', 64)->nullable()->unique()->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['facebook_post_id']);
            $table->dropColumn('facebook_post_id');
        });
    }
};
