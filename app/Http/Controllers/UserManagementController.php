<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['search'] ?? '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('account.users', compact('users', 'search'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);
        $data = $request->validate([
            'role' => ['required', Rule::in([User::APPLICANT, User::RESIDENT, User::MANAGER])],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $user, $data): void {
            $accounts = User::query()
                ->whereKey([$request->user()->id, $user->id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $actor = $accounts->get($request->user()->id);
            abort_unless($actor?->is_active && $actor->isManager(), 403);
            $target = $accounts->get($user->id);
            abort_unless($target, 404);
            $target->forceFill($data)->save();
        }, 3);

        return back()->with('status', 'Account updated.');
    }
}
