<?php

namespace App\Http\Controllers;

use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminController extends Controller
{
    // ─── Overview ───────────────────────────────────────────────────────────

    public function index(): View
    {
        $userCount    = User::count();
        $pendingTags  = InterestTag::where('approval_status', 0)->count();
        $categoryCount = InterestCategory::count();

        return view('hub.admin.index', compact('userCount', 'pendingTags', 'categoryCount'));
    }

    // ─── User Management ─────────────────────────────────────────────────────

    public function users(): View
    {
        $users = User::orderBy('created_at', 'desc')->get();

        return view('hub.admin.users.index', compact('users'));
    }

    public function editUser(User $user): View
    {
        return view('hub.admin.users.edit', compact('user'));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        // Prevent downgrading self
        if ($user->id === Auth::id() && !$request->boolean('is_admin')) {
            return redirect()->route('hub.admin.users')
                ->withErrors(['is_admin' => 'You cannot remove your own admin role.']);
        }

        $validated = $request->validate([
            'fname'    => 'required|string|max:255',
            'lname'    => 'nullable|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'is_admin' => 'boolean',
        ]);

        $user->update([
            'fname'    => $validated['fname'],
            'lname'    => $validated['lname'],
            'email'    => $validated['email'],
            'is_admin' => $request->boolean('is_admin') ? 1 : 0,
        ]);

        return redirect()->route('hub.admin.users')->with('status', 'user-updated');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('hub.admin.users')
                ->withErrors(['delete' => 'You cannot delete your own account from the admin panel.']);
        }

        $user->delete();

        return redirect()->route('hub.admin.users')->with('status', 'user-deleted');
    }

    public function restrictUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);

        $user->update([
            'restricted_until' => now()->addDays((int) $validated['days']),
        ]);

        return redirect()->route('hub.admin.users')->with('status', 'user-restricted');
    }

    public function unrestrictUser(User $user): RedirectResponse
    {
        $user->update(['restricted_until' => null]);

        return redirect()->route('hub.admin.users')->with('status', 'user-unrestricted');
    }

    // ─── Interest Management ──────────────────────────────────────────────────

    public function interests(): View
    {
        $categories  = InterestCategory::with(['interest_tags' => fn($q) => $q->with('creator')->orderBy('name')])
                                       ->orderBy('name')
                                       ->get();
        $pendingTags = InterestTag::where('approval_status', 0)
                                  ->with(['interest_category', 'creator'])
                                  ->orderBy('created_at', 'desc')
                                  ->get();

        return view('hub.admin.interests.index', compact('categories', 'pendingTags'));
    }

    // Categories ─────────────────────────────────────────────────────────────

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'definition' => 'nullable|string|max:100',
        ]);

        InterestCategory::create($validated);

        return redirect()->route('hub.admin.interests')->with('status', 'category-created');
    }

    public function updateCategory(Request $request, InterestCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'definition' => 'nullable|string|max:100',
        ]);

        $category->update($validated);

        return redirect()->route('hub.admin.interests')->with('status', 'category-updated');
    }

    public function deleteCategory(InterestCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('hub.admin.interests')->with('status', 'category-deleted');
    }

    // Tags ────────────────────────────────────────────────────────────────────

    public function storeTag(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'definition'  => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:interest_categories,id',
        ]);

        InterestTag::create([
            'name'            => $validated['name'],
            'definition'      => $validated['definition'] ?? null,
            'category_id'     => $validated['category_id'] ?? null,
            'approval_status' => 1, // Admin-created tags are auto-approved
            'created_by'      => Auth::id(),
        ]);

        return redirect()->route('hub.admin.interests')->with('status', 'tag-created');
    }

    public function storeBulkTags(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tags'               => 'required|array|min:1',
            'tags.*.name'        => 'required|string|max:100',
            'tags.*.definition'  => 'nullable|string|max:100',
            'tags.*.category_id' => 'nullable|integer|exists:interest_categories,id',
        ]);

        foreach ($validated['tags'] as $tagData) {
            InterestTag::create([
                'name'            => $tagData['name'],
                'definition'      => $tagData['definition'] ?? null,
                'category_id'     => $tagData['category_id'] ?: null,
                'approval_status' => 1,
                'created_by'      => Auth::id(),
            ]);
        }

        $count = count($validated['tags']);
        return redirect()->route('hub.admin.interests')
            ->with('status', $count === 1 ? 'tag-created' : 'tags-bulk-created')
            ->with('tag_count', $count);
    }

    public function updateTag(Request $request, InterestTag $tag): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'definition'  => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:interest_categories,id',
        ]);

        $tag->update($validated);

        return redirect()->route('hub.admin.interests')->with('status', 'tag-updated');
    }

    public function deleteTag(InterestTag $tag): RedirectResponse
    {
        $tag->delete();

        return redirect()->route('hub.admin.interests')->with('status', 'tag-deleted');
    }

    public function approveTag(InterestTag $tag): RedirectResponse
    {
        $tag->update(['approval_status' => 1]);

        return redirect()->route('hub.admin.interests')->with('status', 'tag-approved');
    }

    public function disapproveTag(InterestTag $tag): RedirectResponse
    {
        $tag->update(['approval_status' => 0]);

        return redirect()->route('hub.admin.interests')->with('status', 'tag-disapproved');
    }
}
