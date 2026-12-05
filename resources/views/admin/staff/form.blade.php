@extends('admin.layouts.app')

@section('title', $member->exists ? 'Edit Member & Permissions' : 'Add Admin / Staff')
@section('page_title', $member->exists ? 'Edit Team Member: ' . $member->name : '+ Add Admin / Staff Member')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">
        Create an <strong>Admin</strong> (full panel control) or <strong>Staff</strong> account with exact section and action permissions.
    </p>
    <a href="{{ route('admin.staff.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-sm font-bold transition">
        &larr; Back to Team List
    </a>
</div>

<form action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}"
      method="POST" class="grid lg:grid-cols-12 gap-6 items-start">
    @csrf
    @if($member->exists) @method('PUT') @endif

    <!-- LEFT 5 COLS: ACCOUNT DETAILS -->
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">1. Account Details</h2>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" required placeholder="e.g. Rahul Sharma"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Login Email *</label>
                <input type="email" name="email" value="{{ old('email', $member->email) }}" required placeholder="rahul@rnrinfra.in"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Phone (Optional)</label>
                    <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" placeholder="+91 98..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Designation</label>
                    <input type="text" name="designation" value="{{ old('designation', $member->designation) }}" placeholder="Sales Executive / Manager"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">
                        Password {{ $member->exists ? '(Leave blank to keep current)' : '*' }}
                    </label>
                    <input type="password" name="password" {{ $member->exists ? '' : 'required' }} minlength="6" placeholder="Min 6 characters"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">
                        Confirm Password {{ $member->exists ? '' : '*' }}
                    </label>
                    <input type="password" name="password_confirmation" {{ $member->exists ? '' : 'required' }} minlength="6" placeholder="Re-enter password"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT 7 COLS: ROLE & PERMISSIONS MATRIX -->
    <div class="lg:col-span-7 space-y-6">
        @php
            $currentRole = old('role', ($member->role === 'admin' || ($member->is_admin && $member->role !== 'staff')) ? 'admin' : 'staff');
            $currentPerms = old('permissions', $member->permissions ?? []);
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">2. Role &amp; Account Status</h2>

            <div class="grid sm:grid-cols-2 gap-3">
                <label class="p-4 rounded-xl border-2 cursor-pointer transition flex items-start gap-3 {{ $currentRole === 'admin' ? 'border-[#09121d] bg-slate-50' : 'border-slate-200 hover:border-slate-300' }}">
                    <input type="radio" name="role" value="admin" {{ $currentRole === 'admin' ? 'checked' : '' }} onchange="syncRoleUI()" class="mt-1 w-4 h-4 accent-[#09121d]">
                    <div>
                        <div class="font-extrabold text-[#0d1b2a]">★ Admin (Full Access)</div>
                        <div class="text-xs text-slate-500 mt-0.5">Unrestricted access to all sections, settings, delete &amp; team management.</div>
                    </div>
                </label>

                <label class="p-4 rounded-xl border-2 cursor-pointer transition flex items-start gap-3 {{ $currentRole === 'staff' ? 'border-cyan-600 bg-cyan-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                    <input type="radio" name="role" value="staff" {{ $currentRole === 'staff' ? 'checked' : '' }} onchange="syncRoleUI()" class="mt-1 w-4 h-4 accent-cyan-600">
                    <div>
                        <div class="font-extrabold text-cyan-800">Staff (Custom Permissions)</div>
                        <div class="text-xs text-slate-500 mt-0.5">Can only access and perform the exact modules/actions ticked below.</div>
                    </div>
                </label>
            </div>

            <label class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-bold cursor-pointer">
                <span>Account Active (Allow login to Admin Panel)</span>
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $member->is_active ?? true) ? 'checked' : '' }} class="w-5 h-5 accent-emerald-600">
            </label>
        </div>

        <!-- Permissions Matrix -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <h2 class="text-lg font-extrabold text-[#0d1b2a]">3. Section &amp; Action Permissions</h2>
                <div id="presetButtonsBar" class="flex flex-wrap gap-1.5">
                    @foreach($presets as $key => $preset)
                        <button type="button" onclick='applyPermissionPreset(@json($preset["permissions"]))'
                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-cyan-100 text-slate-700 hover:text-cyan-900 text-xs font-bold transition">
                            {{ $preset['label'] }}
                        </button>
                    @endforeach
                    <button type="button" onclick="toggleAllPermissions(true)" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">Select All</button>
                    <button type="button" onclick="toggleAllPermissions(false)" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">Clear</button>
                </div>
            </div>

            <div id="adminRoleNotice" class="hidden p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm font-semibold">
                ★ <strong>Admin Role Selected:</strong> Admins automatically get full access to every section, CSV export, record deletion, and team permission settings.
            </div>

            <div id="permissionsMatrixWrap" class="space-y-5">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Admin Panel Sections</div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach($allPermissions as $permKey => $meta)
                            @if(($meta['group'] ?? '') === 'modules')
                            <label class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:border-cyan-400 cursor-pointer flex items-start gap-3 transition">
                                <input type="checkbox" name="permissions[]" value="{{ $permKey }}"
                                       {{ in_array($permKey, $currentPerms, true) ? 'checked' : '' }}
                                       class="perm-checkbox mt-0.5 w-4 h-4 accent-cyan-600 shrink-0">
                                <div>
                                    <div class="font-bold text-sm text-[#0d1b2a]">{{ $meta['label'] }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 leading-snug">{{ $meta['desc'] }}</div>
                                </div>
                            </label>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Sensitive Actions</div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach($allPermissions as $permKey => $meta)
                            @if(($meta['group'] ?? '') === 'actions')
                            <label class="p-3.5 rounded-xl border border-amber-200 bg-amber-50/50 hover:border-amber-400 cursor-pointer flex items-start gap-3 transition">
                                <input type="checkbox" name="permissions[]" value="{{ $permKey }}"
                                       {{ in_array($permKey, $currentPerms, true) ? 'checked' : '' }}
                                       class="perm-checkbox mt-0.5 w-4 h-4 accent-amber-600 shrink-0">
                                <div>
                                    <div class="font-bold text-sm text-[#0d1b2a]">{{ $meta['label'] }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 leading-snug">{{ $meta['desc'] }}</div>
                                </div>
                            </label>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTTOM ACTION BAR -->
    <div class="lg:col-span-12 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="text-sm text-slate-500">
            Changes take effect immediately for the member's next request.
        </div>
        <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-end">
            <a href="{{ route('admin.staff.index') }}" class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition">
                Cancel
            </a>
            <button type="submit"
                    class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-[#09121d] to-[#162a45] hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
                {{ $member->exists ? 'Save Member & Permissions' : 'Create Account & Save Permissions →' }}
            </button>
        </div>
    </div>
</form>

<script>
function syncRoleUI() {
    const role = document.querySelector('input[name="role"]:checked')?.value || 'staff';
    const isAdmin = role === 'admin';
    document.getElementById('adminRoleNotice').classList.toggle('hidden', !isAdmin);
    document.getElementById('presetButtonsBar').classList.toggle('hidden', isAdmin);
    document.getElementById('permissionsMatrixWrap').classList.toggle('opacity-55', isAdmin);
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        if (isAdmin) cb.checked = true;
        cb.disabled = isAdmin;
    });
}
function applyPermissionPreset(keys) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        cb.checked = keys.includes(cb.value);
    });
}
function toggleAllPermissions(checked) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = checked);
}
syncRoleUI();
</script>
@endsection
