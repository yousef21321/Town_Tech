<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private function userPayload(User $u): array
    {
        $u->loadMissing('roleModel');
        return [
            'id' => $u->id,
            'name' => $u->name,
            'phone' => $u->phone,
            'email' => $u->email,
            'role' => $u->role,
            'role_id' => $u->role_id,
            'role_name' => $u->roleModel?->name,
            'role_slug' => $u->roleModel?->slug,
            'is_super_admin' => $u->roleModel?->isSuperAdmin() ?? false,
            'is_active' => (bool) $u->is_active,
            'orders_count' => $u->orders_count ?? $u->orders()->count(),
            'last_login_at' => $u->last_login_at?->toIso8601String(),
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('roleModel')->withCount('orders');

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }
        if ($request->filled('role_id')) {
            $query->where('role_id', (int) $request->input('role_id'));
        }
        if ($request->filled('no_role')) {
            $query->whereNull('role_id');
        }

        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') $query->orderBy('id');
        elseif ($sort === 'name') $query->orderBy('name');
        else $query->orderByDesc('id');

        $paginator = $query->paginate(max(1, min(100, (int) $request->input('per_page', 15))))->withQueryString();
        $paginator->through(fn (User $u) => $this->userPayload($u));

        return response()->json($paginator);
    }

    public function show(User $user): JsonResponse
    {
        $user->load('roleModel')->loadCount('orders');
        return response()->json(['user' => $this->userPayload($user)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'اكتب الاسم.',
            'phone.required' => 'اكتب رقم الموبايل.',
            'phone.unique' => 'رقم الموبايل مستخدم بالفعل.',
            'email.email' => 'البريد الإلكتروني غير صحيح.',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل.',
            'password.required' => 'اكتب كلمة المرور.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'role_id.exists' => 'الدور المختار غير موجود.',
        ]);

        $actor = $request->user();
        $roleId = $data['role_id'] ?? null;
        if ($roleId) {
            $role = Role::find($roleId);
            if ($role && $role->isSuperAdmin() && ! $this->actorIsSuperAdmin($actor)) {
                return response()->json(['message' => 'لا يمكنك تعيين دور المدير العام.'], 403);
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'role' => $roleId ? 'admin' : 'customer',
            'role_id' => $roleId,
            'is_active' => $data['is_active'] ?? true,
            'password_changed_at' => now(),
        ]);

        AdminAuditLog::record('user_created', $actor->id, $user->id, ['role_id' => $roleId], $request->ip());

        $user->load('roleModel')->loadCount('orders');
        return response()->json(['user' => $this->userPayload($user), 'message' => 'تم إنشاء المستخدم.'], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ], [
            'name.required' => 'اكتب الاسم.',
            'phone.required' => 'اكتب رقم الموبايل.',
            'phone.unique' => 'رقم الموبايل مستخدم بالفعل.',
            'email.email' => 'البريد الإلكتروني غير صحيح.',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل.',
        ]);

        $newRoleId = array_key_exists('role_id', $data) ? ($data['role_id'] ?: null) : $user->role_id;
        $oldRoleId = $user->role_id;

        if ($user->id === $actor->id && $newRoleId != $oldRoleId) {
            return response()->json(['message' => 'لا يمكنك تغيير دورك بنفسك.'], 422);
        }

        if ($newRoleId) {
            $newRole = Role::find($newRoleId);
            if ($newRole && $newRole->isSuperAdmin() && ! $this->actorIsSuperAdmin($actor)) {
                return response()->json(['message' => 'لا يمكنك تعيين دور المدير العام.'], 403);
            }
        }

        // Guard: cannot demote last super admin
        if ($this->isSuperAdminUser($user) && ! $this->isSuperAdminRoleId($newRoleId)) {
            if ($this->superAdminCount() <= 1) {
                return response()->json(['message' => 'لا يمكن تغيير دور آخر مدير عام.'], 422);
            }
        }

        $user->name = $data['name'];
        $user->phone = $data['phone'];
        $user->email = $data['email'] ?? null;
        $user->role_id = $newRoleId;
        $user->role = $newRoleId ? 'admin' : 'customer';
        $user->save();

        if ($oldRoleId != $newRoleId) {
            AdminAuditLog::record('role_changed', $actor->id, $user->id, [
                'from_role_id' => $oldRoleId,
                'to_role_id' => $newRoleId,
            ], $request->ip());
        }

        $user->load('roleModel')->loadCount('orders');
        return response()->json(['user' => $this->userPayload($user), 'message' => 'تم حفظ بيانات المستخدم.']);
    }

    public function orders(Request $request, User $user): JsonResponse
    {
        $orders = Order::where('user_id', $user->id)->with('items')->orderByDesc('id')->get()
            ->map(fn (Order $o) => Presenter::order($o))->values();
        $user->load('roleModel')->loadCount('orders');
        return response()->json(['user' => $this->userPayload($user), 'orders' => $orders]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $active = (bool) $data['is_active'];

        if ($user->id === $actor->id) {
            return response()->json(['message' => 'لا يمكنك تعطيل حسابك بنفسك.'], 422);
        }
        if (! $active && $this->isSuperAdminUser($user) && $this->superAdminCount() <= 1) {
            return response()->json(['message' => 'لا يمكن تعطيل آخر مدير عام.'], 422);
        }

        $user->is_active = $active;
        $user->save();
        if (! $active) {
            $user->tokens()->delete();
        }

        AdminAuditLog::record($active ? 'activated' : 'deactivated', $actor->id, $user->id, [], $request->ip());

        $user->load('roleModel')->loadCount('orders');
        return response()->json([
            'user' => $this->userPayload($user),
            'message' => $active ? 'تم تفعيل الحساب.' : 'تم تعطيل الحساب.',
        ]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'اكتب كلمة المرور الجديدة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $user->password = $data['password'];
        $user->password_changed_at = now();
        $user->save();
        // Log out of existing sessions
        $user->tokens()->delete();

        AdminAuditLog::record('password_reset', $actor->id, $user->id, [], $request->ip());

        return response()->json(['message' => 'تم تغيير كلمة المرور وتسجيل خروج جميع الجلسات.']);
    }

    public function impersonate(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasPermission('users.manage')) {
            return response()->json(['message' => 'ليس لديك صلاحية لتنفيذ هذا الإجراء.'], 403);
        }
        if ($this->isSuperAdminUser($user)) {
            return response()->json(['message' => 'لا يمكن الدخول كمدير عام آخر.'], 403);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'لا يمكن الدخول إلى حساب غير مفعّل.'], 422);
        }
        if ($user->id === $actor->id) {
            return response()->json(['message' => 'لا يمكنك الدخول كحسابك نفسه.'], 422);
        }

        $token = $user->createToken('impersonation', ['impersonated'])->plainTextToken;

        AdminAuditLog::record('login_as', $actor->id, $user->id, [
            'actor_name' => $actor->name,
            'target_name' => $user->name,
        ], $request->ip());

        $user->load('roleModel');
        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
                'role_id' => $user->role_id,
                'role_name' => $user->roleModel?->name,
                'role_slug' => $user->roleModel?->slug,
                'is_super_admin' => $user->roleModel?->isSuperAdmin() ?? false,
                'is_active' => (bool) $user->is_active,
                'permissions' => $user->permissionKeys(),
                'is_impersonating' => true,
            ],
            'message' => 'تم الدخول كالمستخدم.',
        ]);
    }

    private function actorIsSuperAdmin(User $actor): bool
    {
        $actor->loadMissing('roleModel');
        return $actor->roleModel?->isSuperAdmin() ?? false;
    }

    private function isSuperAdminUser(User $user): bool
    {
        $user->loadMissing('roleModel');
        return $user->roleModel?->isSuperAdmin() ?? false;
    }

    private function isSuperAdminRoleId($roleId): bool
    {
        if (! $roleId) return false;
        $role = Role::find($roleId);
        return $role?->isSuperAdmin() ?? false;
    }

    private function superAdminCount(): int
    {
        $superRole = Role::where('slug', 'super_admin')->first();
        if (! $superRole) return 0;
        return User::where('role_id', $superRole->id)->count();
    }
}
