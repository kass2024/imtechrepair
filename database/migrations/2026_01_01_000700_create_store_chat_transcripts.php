<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_chat_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('subject', 120);
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['reviewed_at', 'updated_at']);
        });

        Schema::create('store_chat_turns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_chat_conversation_id')->constrained()->cascadeOnDelete();
            $table->uuid('request_id');
            $table->text('customer_message');
            $table->text('assistant_reply')->nullable();
            $table->json('products')->nullable();
            $table->json('actions')->nullable();
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('response_code')->default(200);
            $table->timestamps();
            $table->unique(['store_chat_conversation_id', 'request_id'], 'chat_conversation_request_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_chat_turns');
        Schema::dropIfExists('store_chat_conversations');
    }
};
