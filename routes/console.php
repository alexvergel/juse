<?php

use App\Services\WorkspaceAutomation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('junova:seguimiento', function (WorkspaceAutomation $automation) {
    $automation->run();
    $this->info('Seguimiento actualizado.');
})->purpose('Actualizar campañas y licencias y abrir tickets de revisión');

DevCommands::artisan('schedule:work', 'scheduler');

if (in_array(config('queue.default'), ['database', 'redis'], true)) {
    DevCommands::artisan('queue:listen backups --queue=backups --tries=1 --timeout=3700', 'backups');
}

Schedule::command('junova:seguimiento')->hourly()->withoutOverlapping();
