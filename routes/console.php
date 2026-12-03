<?php

/**
 * Enregistrement des commandes console et du planificateur de tâches (Scheduler Laravel).
 * Orchestre la surveillance périodique des bibliothèques pairs du réseau Babel (stories A7 et A9).
 * Point clé oral : `withoutOverlapping()` empêche deux exécutions simultanées si un pair met du temps à répondre.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Exécute chaque minute la vérification d'identité, de clé et la collecte des textes bannis des pairs
Schedule::command('babel:verifier-pairs')
    ->everyMinute()
    ->withoutOverlapping();
