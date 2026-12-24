<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Librarian\InventoryController;
use App\Http\Controllers\Librarian\TransactionController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\MemberPortalController;
use Illuminate\Support\Facades\Route;

// Public catalogue
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{book}', [CatalogController::class, 'show'])->whereUuid('book')->name('catalog.show');
Route::get('/locale/{locale}', LocaleController::class)->whereAlpha('locale')->name('locale.switch');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Legacy / alternative URLs
Route::permanentRedirect('/admin/dashboard', '/admin');
Route::permanentRedirect('/librarian/desk', '/librarian');
Route::permanentRedirect('/librarian/inventory', '/librarian/inventory/books');

// Member portal
Route::middleware(['auth', 'role:member'])->prefix('member')->name('member.')->group(function (): void {
    Route::get('/', [MemberPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [MemberPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [MemberPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/loans', [MemberPortalController::class, 'loans'])->name('loans');
    Route::get('/fines', [MemberPortalController::class, 'fines'])->name('fines');
    Route::get('/reservations', [MemberPortalController::class, 'reservations'])->name('reservations');
    Route::post('/reservations/{book}', [MemberPortalController::class, 'reserve'])->whereUuid('book')->name('reserve');
    Route::delete('/reservations/{reservation}', [MemberPortalController::class, 'cancelReservation'])
        ->whereUuid('reservation')
        ->name('reservations.cancel');
});

// Librarian portal (librarians and administrators)
Route::middleware(['auth', 'role:librarian,admin'])->prefix('librarian')->name('librarian.')->group(function (): void {
    Route::get('/', [TransactionController::class, 'desk'])->name('dashboard');
    Route::get('/history', [TransactionController::class, 'history'])->name('history');
    Route::post('/checkout', [TransactionController::class, 'checkout'])->name('checkout');
    Route::post('/loans/{borrowRecord}/return', [TransactionController::class, 'return'])
        ->whereUuid('borrowRecord')
        ->name('return');
    Route::patch('/fines/{fine}', [TransactionController::class, 'settleFine'])->whereUuid('fine')->name('fines.settle');

    Route::prefix('inventory')->name('inventory.')->controller(InventoryController::class)->group(function (): void {
        Route::get('/books', 'books')->name('books');
        Route::post('/books', 'storeBook')->name('books.store');
        Route::put('/books/{book}', 'updateBook')->whereUuid('book')->name('books.update');
        Route::delete('/books/{book}', 'destroyBook')->whereUuid('book')->name('books.destroy');

        Route::get('/authors', 'authors')->name('authors');
        Route::post('/authors', 'storeAuthor')->name('authors.store');
        Route::put('/authors/{author}', 'updateAuthor')->whereUuid('author')->name('authors.update');
        Route::delete('/authors/{author}', 'destroyAuthor')->whereUuid('author')->name('authors.destroy');

        Route::get('/categories', 'categories')->name('categories');
        Route::post('/categories', 'storeCategory')->name('categories.store');
        Route::put('/categories/{category}', 'updateCategory')->whereUuid('category')->name('categories.update');
        Route::delete('/categories/{category}', 'destroyCategory')->whereUuid('category')->name('categories.destroy');
    });
});

// Admin portal
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->whereUuid('user')->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->whereUuid('user')->name('users.destroy');
});
