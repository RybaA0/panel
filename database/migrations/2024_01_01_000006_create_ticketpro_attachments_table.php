<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticketpro_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id')->nullable();
            $table->string('filename');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->foreign('message_id')->references('id')->on('ticketpro_messages')->onDelete('cascade');

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticketpro_attachments');
    }
};
