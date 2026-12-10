<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who each event email (see App\Mail\Broadcasts) has gone to, so pressing send again only reaches people who
     * haven't had it yet.
     */
    public function up(): void
    {
        Schema::create('broadcast_sends', function (Blueprint $table) {
            $table->id();
            $table->string('broadcast');
            $table->string('email');
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['broadcast', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_sends');
    }
};
