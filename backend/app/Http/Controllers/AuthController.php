<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private CartService $carts) {}

    private function userResource(User $user): array
    {
        $user->loadMissing('roleModel');
        $role = $user->roleModel;
        $isImpersonating = false;
        try {
            $token = $user->currentAccessToken();
            $isImpersonating = $token && $token->name === 'impersonation';
        } catch (\Throwable $e) {
            $isImpersonating = false;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'role' => $user->role,
            'role_id' => $user->role_id,
            'role_name' => $role?->name,
            'role_slug' => $role?->slug,
            'is_super_admin' => $role?->isSuperAdmin() ?? ($user->role === 'admin'),
            'is_active' => (bool) $user->is_active,
            'permissions' => $user->permissionKeys(),
            'is_impersonating' => $isImpersonating,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    private function guestToken(Request $request): ?string
    {
        $token = $request->input('guest_token') ?: $request->header('X-Guest-Token');
        return $token ? trim((string) $token) : null;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'role' => 'customer',
            'role_id' => null,
            'is_active' => true,
        ]);

        if ($this->guestToken($request)) {
            $this->carts->resolve($user, $this->guestToken($request), true);
        }

        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'user' => $this->userResource($user),
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'phone' => 'رقم الموبايل أو كلمة المرور غير صحيحة.',
            ]);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'phone' => 'الحساب موقوف حاليًا. تواصل مع خدمة العملاء.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $guestToken = $data['guest_token'] ?? $request->header('X-Guest-Token');
        if ($guestToken) {
            $this->carts->resolve($user, trim((string) $guestToken), true);
        }

        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'user' => $this->userResource($user->fresh()),
            'token' => $token,
            'cart' => $this->carts->resource($this->carts->resolve($user, null, true)),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('roleModel');
        return response()->json(['user' => $this->userResource($user)]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email,'.$user->id],
        ], [
            'name.required' => 'اكتب الاسم.',
            'email.email' => 'البريد الإلكتروني غير صحيح.',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل.',
        ]);
        $user->update($data);
        return response()->json(['user' => $this->userResource($user->fresh())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();
        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }

    public function requestPasswordReset(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return response()->json(['code' => 'password_reset_mail_unconfigured'], 503);
        }
        try {
            $status = Password::broker()->sendResetLink(['email' => $data['email']]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 'password_reset_mail_failed'], 503);
        }
        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return response()->json(['status' => $status]);
        }
        return response()->json(['status' => $status], $status === Password::RESET_THROTTLED ? 429 : 422);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $status = Password::broker()->reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'password_changed_at' => now()])->save();
            $user->tokens()->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['status' => $status], 422);
        }
        return response()->json(['status' => $status]);
    }

    public function stopImpersonation(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if (! $token || $token->name !== 'impersonation') {
            return response()->json(['message' => 'لا توجد جلسة انتحال نشطة.'], 422);
        }
        $token->delete();
        return response()->json(['message' => 'تم إنهاء جلسة الدخول كالمستخدم.']);
    }
}
