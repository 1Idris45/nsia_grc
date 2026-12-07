<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes_modification', function (Blueprint $table) {
            $table->id('id_dem');
            $table->foreignId('cod_reclam')
                ->constrained('reclamations', 'cod_reclam')
                ->onDelete('cascade');
            $table->foreignId('id_agt')
                ->constrained('agents')
                ->onDelete('cascade')
                ->comment('Agent demandeur');
            $table->foreignId('id_stat_souhaite')
                ->constrained('statuts_reclamation')
                ->comment('Statut que l\'agent souhaite appliquer');
            $table->text('motif');
            $table->enum('statut_dem', ['en_attente', 'approuvee', 'refusee'])->default('en_attente');
            $table->foreignId('id_admin')
                ->nullable()
                ->constrained('utilisateurs')
                ->onDelete('set null')
                ->comment('Administrateur ayant décidé');
            $table->text('commentaire_admin')->nullable();
            $table->timestamp('date_decision')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_modification');
    }
};