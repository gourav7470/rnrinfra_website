<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $base = User::query()
            ->where('role', User::ROLE_USER)
            ->where('is_admin', false);

        $query = (clone $base)->withCount(['properties', 'propertyInquiries']);

        if ($search = trim((string) $request->input('q'))) {
            $like = "%{$search}%";
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('designation', 'like', $like));
        }

        if ($type = trim((string) $request->input('type'))) {
            $query->where('designation', $type);
        }

        $members = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.members.index', [
            'members' => $members,
            'totalMembers' => (clone $base)->count(),
            'activeMembers' => (clone $base)->where('is_active', true)->count(),
            'ownersWithListings' => (clone $base)->has('properties')->count(),
        ]);
    }

    public function toggleStatus(User $member)
    {
        abort_unless($member->role === User::ROLE_USER && ! $member->is_admin, 403);
        $member->update(['is_active' => ! $member->is_active]);

        return back()->with('success', "Member \"{$member->name}\" is now ".($member->is_active ? 'Active' : 'Blocked').'.');
    }

    public function destroy(User $member)
    {
        abort_unless($member->role === User::ROLE_USER && ! $member->is_admin, 403);
        $name = $member->name;
        $member->delete();

        return back()->with('success', "Removed registered member \"{$name}\".");
    }
}
