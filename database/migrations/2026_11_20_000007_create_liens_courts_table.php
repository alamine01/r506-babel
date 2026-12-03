<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liens_courts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type_cible', ['adresse', 'collection']);
            $table->string('bibliotheque')->nullable();
            $table->string('adresse', 3020)->nullable();
            $table->enum('niveau', ['page', 'livre'])->nullable();
            $table->foreignId('collection_id')->nullable()->constrained('collections')->nullOnDelete();
            $table->text('passage')->nullable();
            $table->unsignedInteger('visites')->default(0);
            $table->boolean('masque')->default(false);
            $table->timestamp('expire_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liens_courts');
    }
};
