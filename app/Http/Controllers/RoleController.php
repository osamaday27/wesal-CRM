<?php

namespace App\Http\Controllers;

use App\Http\Requests\Crm\RoleRequest;
use App\Services\LookupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private LookupService $lookups)
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index', 'show']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $roles = Role::orderByDesc('id')->paginate(10);

        return view('roles.index', compact('roles'))->with('i', ($request->input('page', 1) - 1) * 10);
    }

    public function create()
    {
        $permission = Permission::select('category', 'name', 'title', 'id')->orderBy('id')->get();

        return view('roles.create', [
            'permission'        => $permission,
            'groupedpermission' => $permission->groupBy('category'),
        ]);
    }

    public function store(RoleRequest $request)
    {
        DB::transaction(function () use ($request) {
            $role = Role::create(['name' => $request->input('name'), 'guard_name' => 'web']);
            $role->syncPermissions(Permission::whereIn('id', $request->input('permission'))->get());
        });
        $this->lookups->flush(Role::class);

        return redirect()->route('roles.index')->with('success', 'Role created successfully');
    }

    public function show(Role $role)
    {
        $rolePermissions = $role->permissions()->get();

        return view('roles.show', compact('role', 'rolePermissions'));
    }

    public function edit(Role $role)
    {
        $permission = Permission::select('category', 'name', 'title', 'id')->orderBy('id')->get();

        return view('roles.edit', [
            'role'              => $role,
            'permission'        => $permission,
            'rolePermissions'   => $role->permissions()->pluck('id', 'id')->all(),
            'groupedpermission' => $permission->groupBy('category'),
        ]);
    }

    public function update(RoleRequest $request, Role $role)
    {
        DB::transaction(function () use ($request, $role) {
            $role->update(['name' => $request->input('name')]);
            $role->syncPermissions(Permission::whereIn('id', $request->input('permission'))->get());
        });
        $this->lookups->flush(Role::class);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully');
    }

    public function destroy(Role $role)
    {
        if ($role->name === \App\Providers\AuthServiceProvider::SUPER_ADMIN_ROLE) {
            return redirect()->route('roles.index')->with('error', 'لا يمكن حذف دور المالك.');
        }

        $role->delete();
        $this->lookups->flush(Role::class);

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully');
    }
}
