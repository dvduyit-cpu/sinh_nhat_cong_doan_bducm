<?php

use App\Http\Controllers\BirthdayController as Birthday;
use App\Http\Middleware\EnsureBirthdayAdmin;
use Illuminate\Support\Facades\Route;
Route::get('/',[Birthday::class,'index'])->name('home');
Route::get('/wishes/today',[Birthday::class,'publicWishes'])->name('wishes.public');
Route::post('/wishes',[Birthday::class,'homeWish'])->middleware('throttle:6,1')->name('wishes.home');
Route::get('/events/{event}',[Birthday::class,'show'])->name('events.show');
Route::get('/events/{event}/memories',[Birthday::class,'memories'])->name('events.memories');
Route::post('/events/{event}/card/unlock',[\App\Http\Controllers\GiftController::class,'unlock'])->middleware('throttle:10,1')->name('card.unlock');
Route::post('/events/{event}/card/code',[\App\Http\Controllers\GiftController::class,'cardCode'])->middleware('throttle:5,1')->name('card.code');
Route::post('/events/{event}/gift/code',[\App\Http\Controllers\GiftController::class,'code'])->middleware('throttle:5,1')->name('gift.code');
Route::post('/events/{event}/gift/draw',[\App\Http\Controllers\GiftController::class,'draw'])->middleware('throttle:10,1')->name('gift.draw');
Route::post('/events/{event}/wishes',[Birthday::class,'wish'])->middleware('throttle:6,1')->name('wishes.store');
Route::get('/admin',[Birthday::class,'admin'])->name('admin');
Route::post('/admin/setup',[Birthday::class,'setup'])->middleware('throttle:5,1')->name('admin.setup');
Route::post('/admin/login',[Birthday::class,'login'])->middleware('throttle:5,1')->name('admin.login');
Route::middleware(EnsureBirthdayAdmin::class)->group(function(){
    Route::get('/admin/email',[\App\Http\Controllers\GmailSettingsController::class,'edit'])->name('admin.email');
    Route::put('/admin/email',[\App\Http\Controllers\GmailSettingsController::class,'update'])->name('admin.email.update');
    Route::get('/admin/design',[\App\Http\Controllers\DesignController::class,'edit'])->name('admin.design');
    Route::put('/admin/design',[\App\Http\Controllers\DesignController::class,'update'])->name('admin.design.update');
    Route::get('/templates',[Birthday::class,'templates'])->name('templates');
    Route::post('/admin/logout',[Birthday::class,'logout'])->name('admin.logout');
    Route::post('/admin/members',[Birthday::class,'member'])->name('members.store');
    Route::put('/admin/members/{member}',[Birthday::class,'member'])->name('members.update');
    Route::delete('/admin/members/{member}',[Birthday::class,'destroyMember'])->name('members.destroy');
    Route::delete('/admin/wishes/{wish}',[Birthday::class,'destroyWish'])->name('wishes.destroy');
    Route::put('/admin/wishes/{wish}',[Birthday::class,'editWish'])->name('wishes.update');
    Route::post('/admin/gifts/{event}/receipt',[\App\Http\Controllers\GiftController::class,'resend'])->middleware('throttle:5,1')->name('gifts.receipt');
    Route::post('/admin/import',[Birthday::class,'import'])->name('members.import');
    Route::patch('/admin/wishes/{wish}',[Birthday::class,'moderate'])->name('wishes.moderate');
    Route::get('/archive',[Birthday::class,'archive'])->name('archive');
});
