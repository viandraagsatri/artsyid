<?php

use App\Models\ArtistProfile;
use App\Models\Category;
use App\Models\CommissionMenu;
use App\Models\CommissionSample;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('copyright', function () {
    $this->comment('Generate By M. Rafly Saputra, Seorang FullStack Web Developer yang sudah berpengalaman selama 5 tahun');
})->purpose('Hahai');

Artisan::command('count-users', function () {
    $this->comment(User::count());
})->purpose('Cek Total Data User');

Artisan::command('list-users', function () {
    $users = User::all();
    foreach ($users as $user) {
        $this->comment("ID: {$user->id}, Name: {$user->name}, Email: {$user->email}, Role: {$user->role}");
    }
})->purpose('List Semua User');

Artisan::command('cek', function () {
    $commisionMenu = CommissionSample::orderBy('created_at', 'asc')->skip(4)->take(PHP_INT_MAX)
    ->pluck('id');

    CommissionSample::whereIn('id', $commisionMenu)->delete();
})->purpose('List Semua User yang Diblokir');

