<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('qb_id')->nullable()->after('id')->index();
            $table->string('qb_password')->nullable()->after('qb_id');
            $table->string('qb_token')->nullable()->after('qb_password');
            $table->timestamp('qb_token_expires_at')->nullable()->after('qb_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['qb_id', 'qb_password', 'qb_token', 'qb_token_expires_at']);
        });
    }
};
