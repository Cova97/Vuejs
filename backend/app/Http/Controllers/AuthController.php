<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Login con tokens de Sanctum. La idea, como un gafete de oficina:
 *   1) login:  el usuario da su correo y contraseña; si son correctos le damos un token (el gafete).
 *   2) el frontend manda ese token en cada petición:  Authorization: Bearer <token>
 *   3) logout: borramos el token de la base de datos, así ya no sirve aunque alguien lo copie.
 */
class AuthController extends Controller
{
    /**
     * POST /api/login   { email, password }  ->  { token, user }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->input('email'))->first();

        // Hash::check compara la contraseña escrita con la guardada (que está cifrada).
        // Damos el MISMO mensaje si el correo no existe o si la contraseña está mal,
        // para no darle pistas a alguien que esté adivinando correos.
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]); // -> responde 422, igual que cualquier error de validación
        }

        // createToken guarda el token en la tabla personal_access_tokens
        // y nos devuelve el texto plano UNA sola vez (luego solo se guarda cifrado).
        $token = $user->createToken('frontend')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user, // password y remember_token no salen: están en #[Hidden] del modelo
        ]);
    }

    /**
     * GET /api/user  ->  el usuario dueño del token (sirve para saber "¿quién soy?").
     */
    public function me(Request $request): User
    {
        return $request->user();
    }

    /**
     * POST /api/logout  ->  borra el token con el que se hizo esta petición.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent(); // 204
    }
}
