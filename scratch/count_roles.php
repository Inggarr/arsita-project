<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$rektorat = \App\Models\User::whereHas('role', fn($q) => $q->where('nama_role', 'admin_rektorat'))->count();
$unit = \App\Models\User::whereHas('role', fn($q) => $q->where('nama_role', 'admin_unit'))->count();
echo "admin_rektorat: $rektorat\n";
echo "admin_unit: $unit\n";
