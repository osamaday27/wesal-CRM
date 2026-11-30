<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Crm\ChangePasswordRequest;
use App\Http\Requests\Crm\ProfileRequest;
use App\Http\Requests\Crm\UserRequest;
use App\Services\LookupService;
use App\Services\UserService;
use App\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $users, private LookupService $lookups)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $data = User::with('roles:id,name')->orderByDesc('id')->paginate(25);

        return view('users.show_users', compact('data'))
            ->with('i', ($request->input('page', 1) - 1) * 25);
    }

    public function create()
    {
        $this->authorize('create', User::class);

        return view('users.Add_user', [
            'roles'    => $this->lookups->roles(),
            'employee' => $this->lookups->employees(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $this->users->create($request->validated());

        return redirect()->route('users.index')->with('success', 'تم اضافة المستخدم بنجاح');
    }

    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load(['employee:id,full_name', 'roles:id,name']);

        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user'     => $user,
            'roles'    => $this->lookups->roles(),
            'userRole' => $user->roles->pluck('name', 'name')->all(),
            'employee' => $this->lookups->employees(),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->users->update($user, $request->validated());

        return redirect()->route('users.index')->with('success', 'تم تحديث معلومات المستخدم بنجاح');
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        try {
            $this->users->delete($user, $request->user());
        } catch (BusinessRuleException $e) {
            return redirect()->route('users.index')->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')->with('success', 'تم حذف المستخدم بنجاح');
    }

    public function updateProfile(ProfileRequest $request)
    {
        $this->users->updateProfile($request->user(), $request->validated());

        return back()->with('success', 'تم تحديث الملف الشخصي بنجاح');
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $this->users->changePassword($request->user(), $request->input('current_password'), $request->input('password'));
        } catch (BusinessRuleException $e) {
            return back()->withErrors([$e->field ?? 'current_password' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تغيير كلمة المرور بنجاح');
    }
}
