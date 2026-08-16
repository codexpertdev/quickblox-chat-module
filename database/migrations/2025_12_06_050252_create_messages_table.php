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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('qb_message_id')->unique();
            $table->string('qb_dialog_id');
            $table->bigInteger('sender_id');
            $table->text('message');
            $table->timestamp('date_sent');
            $table->json('attachments')->nullable();
            $table->timestamps();
            
            $table->index(['qb_dialog_id', 'date_sent']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
