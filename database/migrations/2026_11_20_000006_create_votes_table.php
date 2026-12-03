<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('bibliotheque');
            $table->string('adresse', 3020);
            $table->tinyInteger('valeur'); // 1 ou -1
            $table->timestamps();

            $table->unique(['user_id', 'bibliotheque', 'adresse']);
            $table->index(['bibliotheque', 'adresse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
