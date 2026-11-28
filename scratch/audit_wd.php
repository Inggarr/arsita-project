<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$units = \App\Models\Unit::where('level', 'fakultas')->get(['id_unit', 'nama_unit', 'kode_unit']);
echo "=== UNITS FAKULTAS ===\n";
foreach ($units as $u) {
    echo "{$u->id_unit} | {$u->nama_unit} | {$u->kode_unit}\n";
}

echo "\n=== USERS WAKIL DEKAN ===\n";
$users = \App\Models\User::with(['unit', 'role'])
    ->where(function ($q) {
        $q->where('nama', 'like', '%Wakil Dekan%')
          ->orWhere('kode_jabatan', 'like', 'WD%')
          ->orWhere('kode_jabatan', 'like', 'D.%');
    })
    ->get();
foreach ($users as $usr) {
    echo "{$usr->id_user} | {$usr->username} | {$usr->nama} | kode={$usr->kode_jabatan} | unit={$usr->unit?->nama_unit} ({$usr->id_unit}) | role={$usr->role?->nama_role} | status={$usr->status}\n";
}
