<?php

use App\Http\Controllers\BirthdayController as Birthday;
use App\Http\Middleware\EnsureBirthdayAdmin;
use Illuminate\Support\Facades\Route;
Route::get('/',[Birthday::class,'index'])->name('home');
Route::get('/wishes/today',[Birthday::class,'publicWishes'])->name('wishes.public');
Route::post('/wishes',[Birthday::class,'homeWish'])->middleware('throttle:6,1')->name('wishes.home');
Route::get('/events/{event}',[Birthday::class,'show'])->name('events.show');
Route::post('/events/{event}/wishes',[Birthday::class,'wish'])->middleware('throttle:6,1')->name('wishes.store');
Route::get('/admin',[Birthday::class,'admin'])->name('admin');
Route::post('/admin/setup',[Birthday::class,'setup'])->middleware('throttle:5,1')->name('admin.setup');
Route::post('/admin/login',[Birthday::class,'login'])->middleware('throttle:5,1')->name('admin.login');
Route::middleware(EnsureBirthdayAdmin::class)->group(function(){
    Route::get('/templates',[Birthday::class,'templates'])->name('templates');
    Route::post('/admin/logout',[Birthday::class,'logout'])->name('admin.logout');
    Route::post('/admin/members',[Birthday::class,'member'])->name('members.store');
    Route::put('/admin/members/{member}',[Birthday::class,'member'])->name('members.update');
    Route::post('/admin/import',[Birthday::class,'import'])->name('members.import');
    Route::patch('/admin/wishes/{wish}',[Birthday::class,'moderate'])->name('wishes.moderate');
    Route::get('/archive',[Birthday::class,'archive'])->name('archive');
});
