<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\Order;
use App\Models\User;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'customer')->withCount('orders');
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->input('active') === '1');
        }
        $paginator = $query->orderByDesc('id')->paginate(max(1, min(100, (int) $request->input('per_page', 15))))->withQueryString();
        $paginator->through(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'phone' => $u->phone,
            'email' => $u->email,
            'role' => $u->role,
            'is_active' => (bool) $u->is_active,
            'orders_count' => $u->orders_count,
            'created_at' => $u->created_at?->toIso8601String(),
        ]);
        return response()->json($paginator);
    }

    public function orders(Request $request, User $user): JsonResponse
    {
        if ($user->role !== 'customer') {
            return response()->json(['message' => 'هذا المستخدم ليس عميلاً.'], 404);
        }
        $orders = Order::where('user_id', $user->id)->with('items')->orderByDesc('id')->get()
            ->map(fn (Order $o) => Presenter::order($o))->values();
        return response()->json(['user' => [
            'id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'email' => $user->email, 'is_active' => (bool) $user->is_active,
        ], 'orders' => $orders]);
    }

    public function updateStatus(UserStatusRequest $request, User $user): JsonResponse
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'لا يمكن إيقاف حساب مدير.'], 422);
        }
        $user->is_active = (bool) $request->validated()['is_active'];
        $user->save();
        if (! $user->is_active) {
            $user->tokens()->delete();
        }
        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'is_active' => (bool) $user->is_active],
            'message' => $user->is_active ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.',
        ]);
    }
}
