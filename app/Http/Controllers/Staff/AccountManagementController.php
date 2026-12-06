<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\HospitalStaffRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountManagementController extends Controller
{
    public function index(): View
    {
        $roleValues = array_map(
            static fn (HospitalStaffRole $role): string => $role->value,
            HospitalStaffRole::accountManagementRoles(),
        );

        $accounts = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->leftJoin('doctors', 'doctors.user_id', '=', 'users.id')
            ->leftJoin('departments', 'departments.id', '=', 'doctors.department_id')
            ->whereIn('roles.role_name', $roleValues)
            ->select([
                'users.email',
                'users.phone_number',
                'users.is_active',
                'roles.role_name',
                'doctors.full_name',
                'doctors.specialization',
                'doctors.str_number',
                'departments.name as department_name',
            ])
            ->orderBy('roles.role_name')
            ->orderBy('users.email')
            ->get();

        return view('staff.management.accounts.index', [
            'accounts' => $accounts,
            'accountRoles' => HospitalStaffRole::accountManagementRoles(),
            'departments' => DB::table('departments')->select(['id', 'name'])->orderBy('name')->get(),
            'doctorRoleValues' => [
                HospitalStaffRole::Doctor->value,
                HospitalStaffRole::RadiologyDoctor->value,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $doctorRoleValues = [
            HospitalStaffRole::Doctor->value,
            HospitalStaffRole::RadiologyDoctor->value,
        ];
        $isDoctorRole = in_array($request->input('role'), $doctorRoleValues, true);
        $accountRoleValues = array_map(
            static fn (HospitalStaffRole $role): string => $role->value,
            HospitalStaffRole::accountManagementRoles(),
        );

        $validated = $request->validate([
            'role' => ['required', Rule::in($accountRoleValues)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
            'phone_number' => ['required', 'string', 'max:20', Rule::unique('users', 'phone_number')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'full_name' => [Rule::excludeIf(! $isDoctorRole), 'required', 'string', 'max:150'],
            'department_id' => [Rule::excludeIf(! $isDoctorRole), 'required', 'integer', 'exists:departments,id'],
            'specialization' => [Rule::excludeIf(! $isDoctorRole), 'required', 'string', 'max:100'],
            'str_number' => [
                Rule::excludeIf(! $isDoctorRole),
                'required',
                'string',
                'max:100',
                Rule::unique('doctors', 'str_number'),
            ],
        ]);

        DB::transaction(function () use ($validated, $isDoctorRole): void {
            DB::table('roles')->insertOrIgnore([
                'role_name' => $validated['role'],
            ]);
            $roleId = DB::table('roles')
                ->where('role_name', $validated['role'])
                ->value('id');

            if ($roleId === null) {
                throw new \RuntimeException('Role akun gagal disiapkan.');
            }

            $userId = DB::table('users')->insertGetId([
                'role_id' => $roleId,
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'password_hash' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            if ($isDoctorRole) {
                DB::table('doctors')->insert([
                    'user_id' => $userId,
                    'department_id' => $validated['department_id'],
                    'full_name' => $validated['full_name'],
                    'specialization' => $validated['specialization'],
                    'str_number' => $validated['str_number'],
                ]);
            }
        });

        return redirect()
            ->route('staff.management.accounts.index')
            ->with('success', "Akun {$validated['role']} berhasil dibuat dan dapat digunakan untuk masuk ke portal staf.");
    }
}
