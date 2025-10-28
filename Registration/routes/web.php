<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route to display the admin login view
Route::get('/',[AuthController::class,'adminLogin']);

// Routes for customer and admin registration views
Route::get('/customer-registration',[AuthController::class,'customerRegistration'])->name('customer');
Route::get('/admin-registration',[AuthController::class,'adminRegistration'])->name('admin');

// Route to handle customer registration data submission
Route::post('/customer_data',[AuthController::class,'customerData']);

// Route to handle admin registration data submission
Route::post('/admin_data',[AuthController::class,'adminData']);

// Route for email verification using the provided token
Route::get('/email/verify/{token}', [AuthController::class,'verify'])->name('verification.verify');

// Route to handle admin login data submission
Route::post('/admin_login',[AuthController::class,'login']);

