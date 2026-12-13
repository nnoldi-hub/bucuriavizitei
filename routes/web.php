<?php

use App\Http\Controllers\PublicVisitController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'start')->name('start');

// Pagina vizitei pentru grupa de vizitare (link semnat, trimis pe WhatsApp / email)
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/vizita/{visit}', [PublicVisitController::class, 'show'])->name('vizita.show');
    Route::post('/vizita/{visit}', [PublicVisitController::class, 'update'])->name('vizita.update');
    Route::get('/vizita/{visit}/calendar.ics', [PublicVisitController::class, 'ics'])->name('vizita.ics');
});

// Raportul lunar, varianta de tipărit (doar pentru cei autentificați în aplicație)
Route::get('/raport/{month}', [\App\Http\Controllers\ReportController::class, 'print'])->name('raport.print');

// Lista de vestitori (tipărire / Excel / CSV) – doar pentru cei autentificați
Route::get('/lista/tiparire', [\App\Http\Controllers\PublisherListController::class, 'print'])->name('lista.print');
Route::get('/lista/excel', [\App\Http\Controllers\PublisherListController::class, 'xlsx'])->name('lista.xlsx');
Route::get('/lista/csv', [\App\Http\Controllers\PublisherListController::class, 'csv'])->name('lista.csv');
