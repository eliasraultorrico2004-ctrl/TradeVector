<?php

use Illuminate\Support\Facades\Schedule;

/** Recupera avisos después del commit; requiere scheduler y worker, sin atención humana implícita. */
Schedule::command('app:dispatch-message-alerts --limit=100')->everyMinute()->withoutOverlapping(5);
