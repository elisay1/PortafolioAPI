<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\CreateAdminRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\UpdateUserRequest;
use App\Http\Requests\Auth\UploadProfilePictureRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Register a new user
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'username' => $request->username,
            'phone' => $request->phone,
            'address' => $request->address,
            'website' => $request->website,
            'bio' => $request->bio,
            'password' => Hash::make($request->password),
            'role' => 'user', // Por defecto, usuario
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->success([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 'Usuario registrado exitosamente', 201);
    }

    /**
     * Login a user and create a token
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Buscar usuario por email, username o teléfono
        $user = User::where('email', $request->login)
            ->orWhere('username', $request->login)
            ->orWhere('phone', $request->login)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        // Determinar habilidades basadas en el rol
        $abilities = $user->isAdmin() ? ['*'] : ['read'];

        // Crear token con habilidades apropiadas
        $deviceName = $request->device_name ?? ($request->userAgent() ?: 'Unknown Device');
        $token = $user->createToken($deviceName, $abilities)->plainTextToken;

        return $this->success([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'is_admin' => $user->isAdmin(),
        ], 'Login exitoso');
    }

    /**
     * Logout a user and revoke token
     */
    public function logout(): JsonResponse
    {
        // Revocar el token actual
        auth()->user()->currentAccessToken()->delete();
        
        return $this->success(null, 'Sesión cerrada exitosamente');
    }

    /**
     * Get authenticated user profile
     */
    public function profile(): JsonResponse
    {
        return $this->success(auth()->user());
    }

    /**
     * Update user profile
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = auth()->user();
        
        $user->update($request->validated());
        
        return $this->success($user, 'Perfil actualizado exitosamente');
    }

    /**
     * Change user password
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = auth()->user();
        
        // Verificar contraseña actual
        if (!Hash::check($request->current_password, $user->password)) {
            return $this->error('La contraseña actual es incorrecta', 422);
        }
        
        $user->update([
            'password' => Hash::make($request->password)
        ]);
        
        return $this->success(null, 'Contraseña actualizada exitosamente');
    }

    /**
     * Upload profile picture
     */
    public function uploadProfilePicture(UploadProfilePictureRequest $request): JsonResponse
    {
        $user = auth()->user();
        
        $fileName = time() . '_' . $user->id . '.' . $request->profile_picture->extension();
        $request->profile_picture->storeAs('profile_pictures', $fileName, 'public');
        
        $user->update([
            'profile_picture' => 'storage/profile_pictures/' . $fileName
        ]);
        
        return $this->success([
            'profile_picture_url' => $user->profile_picture
        ], 'Imagen de perfil actualizada exitosamente');
    }

    /**
     * List all users (admin only)
     */
    public function index(): JsonResponse
    {
        // La autorización ya se maneja a través del middleware admin
        $users = User::paginate(15);
        
        return $this->success($users);
    }

    /**
     * Get a specific user (admin only)
     */
    public function show($id): JsonResponse
    {
        // La autorización ya se maneja a través del middleware admin
        $user = User::find($id);
        
        if (!$user) {
            return $this->error('Usuario no encontrado', 404);
        }
        
        return $this->success($user);
    }

    /**
     * Update a user (admin only)
     */
    public function update(UpdateUserRequest $request, $id): JsonResponse
    {
        $user = User::find($id);
        
        if (!$user) {
            return $this->error('Usuario no encontrado', 404);
        }
        
        $user->update($request->validated());
        
        return $this->success($user, 'Usuario actualizado exitosamente');
    }

    /**
     * Delete a user (admin only)
     */
    public function destroy($id): JsonResponse
    {
        // La autorización ya se maneja a través del middleware admin
        $user = User::find($id);
        
        if (!$user) {
            return $this->error('Usuario no encontrado', 404);
        }
        
        // Evitar que un administrador se elimine a sí mismo
        if ($user->id === auth()->id()) {
            return $this->error('No puedes eliminar tu propio usuario', 422);
        }
        
        $user->delete();
        
        return $this->success(null, 'Usuario eliminado exitosamente');
    }

    /**
     * Create admin user (for development/testing only)
     */
    public function createAdmin(CreateAdminRequest $request): JsonResponse
    {
        // La autorización se maneja en el Form Request
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'username' => $request->username,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'admin',
        ]);

        return $this->success($user, 'Usuario administrador creado exitosamente', 201);
    }
}