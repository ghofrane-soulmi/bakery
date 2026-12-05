<?php

use Illuminate\Support\Facades\Route;
use Modules\Content\Http\Controllers\PageController;

Route::get('/', [PageController::class, 'handleShowHome'])->name('home');
Route::get('about', [PageController::class, 'handleShowAbout'])->name('content.pages.about');
Route::get('faq', [PageController::class, 'handleShowFaq'])->name('content.pages.faq');
Route::get('legal-notice', [PageController::class, 'handleShowLegalNotice'])->name('content.pages.legal-notice');
Route::get('contact', [PageController::class, 'handleShowContact'])->name('content.pages.contact');
