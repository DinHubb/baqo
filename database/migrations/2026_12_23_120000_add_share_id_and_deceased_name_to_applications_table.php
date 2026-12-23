<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Relatives get their own link, so it cannot be turned into the family's one.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('share_id')->unique()->after('public_id');
            $table->string('deceased_name')->nullable()->after('created_by_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique(['share_id']);
            $table->dropColumn(['share_id', 'deceased_name']);
        });
    }
};
