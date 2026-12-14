<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Roles managed inside Manajemen Pengguna (excluding Guru, which has its own dedicated module).
     *
     * @var list<UserRole>
     */
    public const MANAGED_ROLES = [
        UserRole::Admin,
        UserRole::Kepsek,
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));

        $managedValues = array_map(fn (UserRole $r): string => $r->value, self::MANAGED_ROLES);

        $users = User::query()
            ->whereIn('role', $managedValues)
            ->when(in_array($roleFilter, $managedValues, true), fn ($q) => $q->where('role', $roleFilter))
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roles = self::MANAGED_ROLES;

        return view('admin.users.index', compact('users', 'roles', 'search', 'roleFilter', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $managedValues = array_map(fn (UserRole $r): string => $r->value, self::MANAGED_ROLES);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in($managedValues)],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, self::MANAGED_ROLES, true), 404);

        $managedValues = array_map(fn (UserRole $r): string => $r->value, self::MANAGED_ROLES);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in($managedValues)],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSelf = $request->user()->id === $user->id;
        if ($isSelf && ! $request->boolean('is_active')) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $payload = [
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $isSelf ? $user->role->value : $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, self::MANAGED_ROLES, true), 404);

        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $managedValues = array_map(fn (UserRole $r): string => $r->value, self::MANAGED_ROLES);
        $ids = array_values(array_filter(
            array_map('intval', $validated['ids']),
            fn (int $id): bool => $id !== $request->user()->id
        ));

        if ($ids === []) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Akun Anda sendiri tidak dapat diubah atau dihapus melalui aksi massal.');
        }

        $scoped = User::query()
            ->whereIn('role', $managedValues)
            ->whereIn('id', $ids);

        if ($validated['action'] === 'activate') {
            $updated = $scoped->update(['is_active' => true]);

            return redirect()->back()->with('success', "{$updated} akun pengguna berhasil diaktifkan secara massal.");
        }

        if ($validated['action'] === 'deactivate') {
            $updated = $scoped->update(['is_active' => false]);

            return redirect()->back()->with('success', "{$updated} akun pengguna berhasil dinonaktifkan secara massal.");
        }

        $deleted = $scoped->delete();

        return redirect()->back()->with('success', "{$deleted} akun pengguna berhasil dihapus secara massal.");
    }
}
