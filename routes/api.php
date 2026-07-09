<?php

use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // contacts
    Route::get('contacts', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'index'])->name('contacts.index');
    Route::get('contacts/stats', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'stats'])->name('contacts.stats');
    Route::get('contacts/favorites', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'favorites'])->name('contacts.favorites');
    Route::post('contacts/{contact}/favorite', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'favorite'])->name('contacts.favorite.store');
    Route::delete('contacts/{contact}/favorite', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'unfavorite'])->name('contacts.favorite.destroy');
    Route::patch('contacts/{contact}/favorite', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'toggleFavorite'])->name('contacts.favorite.toggle');
    Route::put('contacts/{contact}/note', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'updateNote'])->name('contacts.note.update');
    Route::get('contacts/{contact}', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'show'])->name('contacts.show');
});
