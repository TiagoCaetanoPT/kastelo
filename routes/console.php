<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('dojo:reset-mensalidades')
    ->monthlyOn(1, '00:05')
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping();