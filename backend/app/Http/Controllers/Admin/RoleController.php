<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public static function permissionCatalog(): array
    {
        return [
            ['group' => 'المنتجات', 'key' => 'products', 'items' => [
                ['key' => 'products.view', 'label' => 'عرض المنتجات'],
                ['key' => 'products.edit', 'label' => 'إضافة وتعديل المنتجات'],
            ]],
            ['group' => 'الطلبات', 'key' => 'orders', 'items' => [
                ['key' => 'orders.view', 'label' => 'عرض الطلبات'],
                ['key' => 'orders.edit', 'label' => 'تعديل حالة الطلبات'],
            ]],
            ['group' => 'التجميعات', 'key' => 'builds', 'items' => [
                ['key' => 'builds.manage', 'label' => 'إدارة التجميعات'],
            ]],
            ['group' => 'الكوبونات', 'key' => 'coupons', 'items' => [
                ['key' => 'coupons.manage', 'label' => 'إدارة الكوبونات'],
            ]],
            ['group' => 'المستخدمون', 'key' => 'users', 'items' => [
                ['key' => 'users.manage', 'label' => 'إدارة المستخدمين'],
            ]],
            ['group' => 'الأدوار', 'key' => 'roles', 'items' => [
                ['key' => 'roles.manage', 'label' => 'إدارة الأدوار والصلاحيات'],
            ]],
            ['group' => 'الإعدادات', 'key' => 'settings', 'items' => [
                ['key' => 'settings.manage', 'label' => 'إدارة إعدادات المتجر'],
            ]],
            ['group' => 'الشحن', 'key' => 'shipping', 'items' => [
                ['key' => 'shipping.manage', 'label' => 'إدارة أسعار الشحن'],
            ]],
            ['group' => 'الأقسام', 'key' => 'categories', 'items' => [
                ['key' => 'categories.manage', 'label' => 'إدارة الأقسام والأنواع'],
            ]],
            ['group' => 'العلامات التجارية', 'key' => 'brands', 'items' => [
                ['key' => 'brands.manage', 'label' => 'إدارة العلامات التجارية'],
            ]],
            ['group' => 'الخصائص', 'key' => 'attributes', 'items' => [
                ['key' => 'attributes.manage', 'label' => 'إدارة الخصائص'],
            ]],
            ['group' => 'المنصات', 'key' => 'platforms', 'items' => [
                ['key' => 'platforms.manage', 'label' => 'إدارة المنصات'],
            ]],
        ];
    }

    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::permissionCatalog() as $group) {
            foreach ($group['items'] as $item) $keys[] = $item['key'];
        }
        return $keys;
    }

    private function payload(Role $role): array
    {
        $role->loadCount('users');
        return [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'permissions' => $role->permissions ?? [],
            'is_system' => (bool) $role->is_system,
            'users_count' => $role->users_count ?? 0,
            'created_at' => $role->created_at?->toIso8601String(),
        ];
    }

    public function permissions(): JsonResponse
    {
        return response()->json(['groups' => self::permissionCatalog(), 'all' => self::allPermissionKeys()]);
    }

    public function index(): JsonResponse
    {
        $roles = Role::withCount('users')->orderByDesc('is_system')->orderBy('name')->get()
            ->map(fn (Role $r) => $this->payload($r))->values();
        return response()->json(['data' => $roles]);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json(['role' => $this->payload($role)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateRole($request);
        $role = Role::create([
            'name' => $data['name'],
            'slug' => $this->makeSlug($data['name']),
            'permissions' => array_values($data['permissions']),
            'is_system' => false,
        ]);
        AdminAuditLog::record('role_created', $request->user()->id, null, ['role_id' => $role->id, 'name' => $role->name], $request->ip());
        return response()->json(['role' => $this->payload($role), 'message' => 'تم إنشاء الدور.'], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        if ($role->slug === 'super_admin') {
            return response()->json(['message' => 'لا يمكن تعديل دور المدير العام.'], 422);
        }
        $data = $this->validateRole($request, $role->id);
        $role->name = $data['name'];
        $role->permissions = array_values($data['permissions']);
        $role->save();
        AdminAuditLog::record('role_updated', $request->user()->id, null, ['role_id' => $role->id, 'name' => $role->name], $request->ip());
        return response()->json(['role' => $this->payload($role), 'message' => 'تم حفظ الدور.']);
    }

    public function duplicate(Request $request, Role $role): JsonResponse
    {
        $copy = Role::create([
            'name' => $role->name.' (نسخة)',
            'slug' => $this->makeSlug($role->name.' نسخة'),
            'permissions' => $role->slug === 'super_admin' ? self::allPermissionKeys() : ($role->permissions ?? []),
            'is_system' => false,
        ]);
        AdminAuditLog::record('role_created', $request->user()->id, null, ['role_id' => $copy->id, 'duplicated_from' => $role->id], $request->ip());
        return response()->json(['role' => $this->payload($copy), 'message' => 'تم نسخ الدور.'], 201);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        if ($role->is_system) {
            return response()->json(['message' => 'لا يمكن حذف دور أساسي.'], 422);
        }
        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            return response()->json(['message' => 'لا يمكن حذف الدور لأنه مرتبط بمستخدمين. عطّل المستخدمين أو انقلهم لدور آخر أولاً.'], 422);
        }
        $role->delete();
        return response()->json(['message' => 'تم حذف الدور.']);
    }

    private function validateRole(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($ignoreId)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(self::allPermissionKeys())],
        ], [
            'name.required' => 'اكتب اسم الدور.',
            'name.unique' => 'اسم الدور مستخدم بالفعل.',
            'permissions.required' => 'اختر صلاحية واحدة على الأقل.',
            'permissions.min' => 'اختر صلاحية واحدة على الأقل.',
            'permissions.*.in' => 'صلاحية غير معروفة.',
        ]);
        return $data;
    }

    private function makeSlug(string $name): string
    {
        $base = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($name)));
        $base = trim($base, '-') ?: 'role';
        $slug = $base;
        $i = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }
        return $slug;
    }
}
