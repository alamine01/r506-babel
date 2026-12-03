<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marque_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('bibliotheque');
            $table->string('adresse', 3020);
            $table->string('empreinte_livre', 3016);
            $table->string('titre', 100)->nullable();
            $table->boolean('a_convertir')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'bibliotheque', 'adresse']);
            $table->index(['bibliotheque', 'adresse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marque_pages');
    }
};
