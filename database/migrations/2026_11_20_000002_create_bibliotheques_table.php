<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bibliotheques', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant')->unique();
            $table->string('nom');
            $table->text('description')->default('');
            $table->string('url_api')->nullable();
            $table->string('application_web')->nullable();
            $table->boolean('est_locale')->default(false);
            $table->enum('etat', ['en_ligne', 'hors_ligne', 'inconnu'])->default('inconnu');
            $table->integer('echecs_consecutifs')->default(0);
            $table->string('empreinte_cle', 64)->nullable();
            $table->timestamp('dernier_contact_le')->nullable();
            $table->timestamp('cle_changee_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bibliotheques');
    }
};
