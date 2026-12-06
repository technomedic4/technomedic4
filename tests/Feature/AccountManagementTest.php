<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('role_name')->unique();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('role_id');
            $table->string('email')->unique();
            $table->string('phone_number')->unique();
            $table->string('password_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });

        Schema::create('doctors', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id')->unique();
            $table->unsignedInteger('department_id');
            $table->string('full_name', 150);
            $table->string('specialization', 100);
            $table->string('str_number', 100)->unique();
        });
    }

    public function test_receptionist_sees_a_single_account_page_with_healthcare_roles(): void
    {
        $receptionist = $this->createUser('Resepsionis');

        $this->actingAs($receptionist)
            ->get(route('staff.management.accounts.index'))
            ->assertOk()
            ->assertSeeText('Kelola Akun')
            ->assertSeeText('Dokter')
            ->assertSeeText('Dokter Radiologi')
            ->assertSeeText('Perawat')
            ->assertSeeText('Laboratorium')
            ->assertDontSeeText('Admin');
    }

    public static function nonReceptionistRoles(): array
    {
        return [
            'administrator' => ['Admin'],
            'nurse' => ['Perawat'],
            'doctor' => ['Dokter'],
            'radiology doctor' => ['Dokter Radiologi'],
            'finance' => ['Keuangan'],
            'pharmacy' => ['Farmasi'],
            'laboratory staff' => ['Laboratorium'],
        ];
    }

    #[DataProvider('nonReceptionistRoles')]
    public function test_non_receptionist_cannot_open_account_management(string $roleName): void
    {
        $user = $this->createUser($roleName);

        $this->actingAs($user)
            ->get(route('staff.management.accounts.index'))
            ->assertForbidden();
    }

    #[DataProvider('nonReceptionistRoles')]
    public function test_non_receptionist_cannot_create_healthcare_accounts(string $roleName): void
    {
        $user = $this->createUser($roleName);

        $this->actingAs($user)
            ->post(route('staff.management.accounts.store'), [
                'role' => 'Perawat',
                'email' => 'blocked.nurse@example.com',
                'phone_number' => '081234567890',
                'password' => 'password-rahasia-12',
                'password_confirmation' => 'password-rahasia-12',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'blocked.nurse@example.com']);
    }

    public function test_receptionist_cannot_assign_a_privileged_role(): void
    {
        $receptionist = $this->createUser('Resepsionis');

        $this->actingAs($receptionist)
            ->post(route('staff.management.accounts.store'), [
                'role' => 'Admin',
                'email' => 'new.admin@example.com',
                'phone_number' => '081234567899',
                'password' => 'password-rahasia-12',
                'password_confirmation' => 'password-rahasia-12',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'new.admin@example.com']);
    }

    private function createUser(string $roleName): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_name' => $roleName]);
        $userId = DB::table('users')->insertGetId([
            'role_id' => $roleId,
            'email' => strtolower(str_replace(' ', '-', $roleName)).'@example.com',
            'phone_number' => '0800000000'.str_pad((string) $roleId, 2, '0', STR_PAD_LEFT),
            'password_hash' => Hash::make('password123'),
            'is_active' => true,
        ]);

        return User::query()->findOrFail($userId);
    }
}
