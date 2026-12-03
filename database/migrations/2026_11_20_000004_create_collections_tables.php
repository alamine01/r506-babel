<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nom', 100);
            $table->text('description')->default('');
            $table->boolean('est_publique')->default(false);
            $table->boolean('masquee')->default(false);
            $table->timestamps();
        });

        Schema::create('collection_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('bibliotheque');
            $table->string('adresse', 3020);
            $table->boolean('a_convertir')->default(false);
            $table->timestamps();

            $table->unique(['collection_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_pages');
        Schema::dropIfExists('collections');
    }
};
