<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users', ['users' => User::query()->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('account', ['account' => new User]);
    }

    public function edit(User $user): View
    {
        abort_if($user->is(auth()->user()), 403);

        return view('account', ['account' => $user]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        return $this->save($request, new User);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        return $this->save($request, $user);
    }

    private function save(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            $admin = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($admin->can('manage-users'), 403);
            $user->fill($request->safe()->only(['name', 'email']));
            if ($request->filled('password')) {
                $user->password = $request->validated('password');
            }
            $user->role = $request->validated('role');
            $user->active = $request->boolean('active');
            if ($request->has('permissions')) {
                $user->permission_overrides = array_filter($request->validated('permissions'), fn (string $mode): bool => $mode !== 'inherit') ?: null;
            }
            $user->save();
            if (! $user->active || $user->wasChanged(['password', 'role', 'email', 'permission_overrides'])) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }, 3);

        return to_route('users.index')->with('status', 'Usuário salvo.');
    }
}
