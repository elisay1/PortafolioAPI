<?php

// use App\Http\Controllers\API\AuthController;
// use Illuminate\Support\Facades\Route;

// /*
// |--------------------------------------------------------------------------
// | API Routes
// |--------------------------------------------------------------------------
// |
// | Here is where you can register API routes for your application. These
// | routes are loaded by the RouteServiceProvider and all of them will
// | be assigned to the "api" middleware group. Make something great!
// |
// */

// // Rutas públicas de autenticación
// Route::post('/register', [AuthController::class, 'register']);
// Route::post('/login', [AuthController::class, 'login']);

// // Ruta para crear administrador (solo en entorno local)
// Route::post('/create-admin', [AuthController::class, 'createAdmin']);

// // Rutas protegidas que requieren autenticación
// Route::middleware('auth:sanctum')->group(function () {
//     // Perfil de usuario
//     Route::get('/profile', [AuthController::class, 'profile']);
//     Route::put('/profile', [AuthController::class, 'updateProfile']);
//     Route::post('/change-password', [AuthController::class, 'changePassword']);
//     Route::post('/upload-profile-picture', [AuthController::class, 'uploadProfilePicture']);
    
//     // Cierre de sesión
//     Route::post('/logout', [AuthController::class, 'logout']);
    
//     // Rutas solo para administradores
//     Route::middleware('admin')->group(function () {
//         // Gestión de usuarios
//         Route::get('/users', [AuthController::class, 'index']);
//         Route::get('/users/{id}', [AuthController::class, 'show']);
//         Route::put('/users/{id}', [AuthController::class, 'update']);
//         Route::delete('/users/{id}', [AuthController::class, 'destroy']);
//     });
// });

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\CommentController;
use App\Http\Controllers\API\FavoriteController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\ProjectImageController;
use App\Http\Controllers\API\TechnologyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// Rutas públicas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Ruta para crear administrador (solo en entorno local)
Route::post('/create-admin', [AuthController::class, 'createAdmin']);

// Rutas públicas para visualización de contenido
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/featured', [ProjectController::class, 'featured']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/technologies', [TechnologyController::class, 'index']);
Route::get('/technologies/{id}', [TechnologyController::class, 'show']);
Route::get('/projects/{projectId}/comments', [CommentController::class, 'index']);

// Rutas protegidas que requieren autenticación
Route::middleware('auth:sanctum')->group(function () {
    // Perfil de usuario
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/upload-profile-picture', [AuthController::class, 'uploadProfilePicture']);
    
    // Comentarios (requieren autenticación)
    Route::post('/projects/{projectId}/comments', [CommentController::class, 'store']);
    Route::put('/projects/{projectId}/comments/{id}', [CommentController::class, 'update']);
    Route::delete('/projects/{projectId}/comments/{id}', [CommentController::class, 'destroy']);
    
    // Favoritos (requieren autenticación)
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/projects/{projectId}/favorite', [FavoriteController::class, 'store']);
    Route::get('/projects/{projectId}/favorite/check', [FavoriteController::class, 'check']);
    Route::delete('/projects/{projectId}/favorite', [FavoriteController::class, 'destroy']);
    
    // Cierre de sesión
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Rutas solo para administradores
    Route::middleware('admin')->group(function () {
        // Gestión de usuarios
        Route::get('/users', [AuthController::class, 'index']);
        Route::get('/users/{id}', [AuthController::class, 'show']);
        Route::put('/users/{id}', [AuthController::class, 'update']);
        Route::delete('/users/{id}', [AuthController::class, 'destroy']);
        
        // Gestión de categorías
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
        
        // Gestión de tecnologías
        Route::post('/technologies', [TechnologyController::class, 'store']);
        Route::put('/technologies/{id}', [TechnologyController::class, 'update']);
        Route::delete('/technologies/{id}', [TechnologyController::class, 'destroy']);
        
        // Gestión de proyectos
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{id}', [ProjectController::class, 'update']);
        Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);
        // Route::post('/projects/{id}/image', [ProjectController::class, 'updateImage'])->name('projects.updateImage');
        
         // 2. IMAGEN PRINCIPAL del proyecto (projects.image)
        Route::post('/projects/{id}/main-image', [ProjectController::class, 'updateMainImage']);
        // Gestión de imágenes de proyectos
        Route::get('/projects/{projectId}/images', [ProjectImageController::class, 'index']);
        Route::post('/projects/{projectId}/images', [ProjectImageController::class, 'store']);
        Route::post('/projects/{projectId}/images/multiple', [ProjectImageController::class, 'storeMultiple']);
        Route::put('/projects/{projectId}/images/{id}', [ProjectImageController::class, 'update']);
        Route::delete('/projects/{projectId}/images/{id}', [ProjectImageController::class, 'destroy']);
        Route::post('/projects/{projectId}/images/reorder', [ProjectImageController::class, 'updateOrder']);
    });
});