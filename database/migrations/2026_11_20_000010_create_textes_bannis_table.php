<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('textes_bannis', function (Blueprint $table) {
            $table->id();
            $table->text('texte');
            $table->string('empreinte', 64)->unique();
            $table->string('motif', 500)->nullable();
            $table->enum('origine', ['locale', 'pair']);
            $table->enum('statut', ['en_attente', 'applique', 'rejete'])->default('en_attente');
            $table->timestamp('banni_le');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('textes_bannis');
    }
};
