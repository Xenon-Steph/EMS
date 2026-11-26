<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('ems:health', function () { $this->info('EMS API operational'); });
