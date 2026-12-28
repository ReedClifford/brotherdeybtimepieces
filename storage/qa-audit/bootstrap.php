<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Models\User::updateOrCreate(['email'=>'admin@store.local'],['name'=>'QA Admin','password'=>Illuminate\Support\Facades\Hash::make('QA-Audit-Only-2026!')]);
echo "Test admin ready: ".config('database.connections.sqlite.database').PHP_EOL;
