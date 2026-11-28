<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$deleted = \App\Models\Role::where('nama_role', 'admin_unit')->delete();
echo "Deleted roles: $deleted\n";
