<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('bibliotheque');
            $table->string('adresse', 3020);
            $table->text('contenu');
            $table->boolean('est_publique')->default(false);
            $table->boolean('masquee')->default(false);
            $table->boolean('a_convertir')->default(false);
            $table->timestamps();

            $table->index(['bibliotheque', 'adresse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annotations');
    }
};
