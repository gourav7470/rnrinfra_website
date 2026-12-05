<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = User::query()->where(function ($q) {
            $q->whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
              ->orWhere('is_admin', true);
        });

        $query = clone $baseQuery;

        if ($search = trim((string) $request->input('q'))) {
            $terms = array_values(array_filter(preg_split('/[\s,]+/', $search) ?: []));
            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $like = "%{$term}%";
                    $outer->where(fn ($q) => $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('designation', 'like', $like));
                }
            });
        }

        if ($role = $request->input('role')) {
            if ($role === User::ROLE_ADMIN) {
                $query->where(fn ($q) => $q->where('role', User::ROLE_ADMIN)
                    ->orWhere(fn ($sq) => $sq->where('is_admin', true)->where('role', '!=', User::ROLE_STAFF)));
            } elseif ($role === User::ROLE_STAFF) {
                $query->where('role', User::ROLE_STAFF);
            }
        }

        if (($status = $request->input('status')) !== null && $status !== '') {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $members = $query->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $allMembers = (clone $baseQuery)->get();
        $counts = [
            'total' => $allMembers->count(),
            'admins' => $allMembers->filter(fn ($u) => $u->role === User::ROLE_ADMIN || ($u->is_admin && $u->role !== User::ROLE_STAFF))->count(),
            'staff' => $allMembers->where('role', User::ROLE_STAFF)->count(),
            'active' => $allMembers->where('is_active', true)->count(),
        ];

        $allPermissions = User::availablePermissions();

        return view('admin.staff.index', compact('members', 'allPermissions', 'counts'));
    }

    public function create()
    {
        $member = new User([
            'role' => User::ROLE_STAFF,
            'is_active' => true,
            'permissions' => ['inquiries', 'properties'],
        ]);
        $allPermissions = User::availablePermissions();
        $presets = $this->rolePresets();

        return view('admin.staff.form', compact('member', 'allPermissions', 'presets'));
    }

    public function store(Request $request)
    {
        $validKeys = array_keys(User::availablePermissions());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:80'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in($validKeys)],
        ]);

        $isAdminRole = $validated['role'] === User::ROLE_ADMIN;

        $member = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'designation' => $validated['designation'] ?? ($isAdminRole ? 'Administrator' : 'Team Staff'),
            'role' => $validated['role'],
            'is_admin' => $isAdminRole,
            'is_active' => $request->boolean('is_active', true),
            'permissions' => $isAdminRole
                ? $validKeys
                : array_values(array_unique($validated['permissions'] ?? [])),
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "{$member->roleLabel()} account \"{$member->name}\" created successfully!");
    }

    public function edit(User $staff)
    {
        $member = $staff;
        $allPermissions = User::availablePermissions();
        $presets = $this->rolePresets();

        return view('admin.staff.form', compact('member', 'allPermissions', 'presets'));
    }

    public function update(Request $request, User $staff)
    {
        $validKeys = array_keys(User::availablePermissions());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:80'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in($validKeys)],
        ]);

        $newRole = $validated['role'];
        $newActive = $request->boolean('is_active', true);
        $newPermissions = $newRole === User::ROLE_ADMIN
            ? $validKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        // Self-protection: prevent locking yourself out of panel or Team Manager
        if ($staff->id === $request->user()->id) {
            if (!$newActive) {
                return back()->withInput()->with('error', 'You cannot disable your own active account.');
            }
            if ($staff->isSuperAdmin() && $newRole !== User::ROLE_ADMIN) {
                return back()->withInput()->with('error', 'You cannot demote your own Admin role.');
            }
            if ($newRole === User::ROLE_STAFF && !in_array('staff', $newPermissions, true)) {
                return back()->withInput()->with('error', 'You cannot remove your own Admin & Staff access permission.');
            }
        }

        // Last-admin protection
        if ($staff->isSuperAdmin() && ($newRole !== User::ROLE_ADMIN || !$newActive)) {
            if ($this->otherActiveAdminsCount($staff->id) === 0) {
                return back()->withInput()->with('error', 'At least one active Admin account must remain.');
            }
        }

        $isAdminRole = $newRole === User::ROLE_ADMIN;
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'designation' => $validated['designation'] ?? ($isAdminRole ? 'Administrator' : 'Team Staff'),
            'role' => $newRole,
            'is_admin' => $isAdminRole,
            'is_active' => $newActive,
            'permissions' => $newPermissions,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $staff->update($payload);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Updated permissions & details for \"{$staff->name}\".");
    }

    public function toggleStatus(Request $request, User $staff)
    {
        if ($staff->id === $request->user()->id) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        if ($staff->is_active && $staff->isSuperAdmin() && $this->otherActiveAdminsCount($staff->id) === 0) {
            return back()->with('error', 'Cannot disable the last active Admin account.');
        }

        $staff->update(['is_active' => !$staff->is_active]);

        return back()->with(
            'success',
            $staff->is_active ? "\"{$staff->name}\" account is now Active." : "\"{$staff->name}\" account has been Disabled."
        );
    }

    public function destroy(Request $request, User $staff)
    {
        if ($staff->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($staff->isSuperAdmin() && $this->otherActiveAdminsCount($staff->id) === 0) {
            return back()->with('error', 'Cannot delete the last active Admin account.');
        }

        $name = $staff->name;
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('success', "Removed team member \"{$name}\".");
    }

    private function otherActiveAdminsCount(int $excludeId): int
    {
        return User::where('id', '!=', $excludeId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('role', User::ROLE_ADMIN)
                  ->orWhere(fn ($sq) => $sq->where('is_admin', true)->where('role', '!=', User::ROLE_STAFF));
            })
            ->count();
    }

    private function rolePresets(): array
    {
        return [
            'sales_staff' => [
                'label' => 'Sales / CRM Staff',
                'permissions' => ['inquiries', 'properties'],
            ],
            'property_manager' => [
                'label' => 'Property & Cities Manager',
                'permissions' => ['properties', 'cities', 'inquiries', 'can_delete'],
            ],
            'content_writer' => [
                'label' => 'Blog & Content Editor',
                'permissions' => ['posts', 'pages'],
            ],
            'sub_admin' => [
                'label' => 'Operations Sub-Admin',
                'permissions' => ['properties', 'cities', 'inquiries', 'subscribers', 'posts', 'pages', 'can_delete', 'can_export'],
            ],
        ];
    }
}
