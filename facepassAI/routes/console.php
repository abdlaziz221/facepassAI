<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Tâches schedulées FacePass AI
|--------------------------------------------------------------------------
|
| Pour activer le scheduler en production :
|   crontab -e
|   * * * * * cd /var/www/facepassai && php artisan schedule:run >> /dev/null 2>&1
|
| Pour tester localement :
|   php artisan schedule:work
|
*/

// Alerte absents : chaque jour ouvrable à 10h00
Schedule::command('facepass:alerter-absents')
    ->weekdays()
    ->at('10:00')
    ->timezone('Africa/Dakar')
    ->withoutOverlapping()
    ->description('Alerte gestionnaires si employés sans pointage arrivée');

// Fiches de paie : le 1er de chaque mois à 08h00
Schedule::command('facepass:envoyer-fiches-paie')
    ->monthlyOn(1, '08:00')
    ->timezone('Africa/Dakar')
    ->withoutOverlapping()
    ->description('Envoi des fiches de paie mensuelles aux employés');
