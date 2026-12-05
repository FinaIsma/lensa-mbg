<?php

namespace Tests\Unit\Auth;

use App\Models\Staff;
use App\Models\StaffManagement;
use App\Models\User;
use Tests\TestCase;

class UserAndStaffModelTest extends TestCase
{
    public function test_user_model_uses_id_user_primary_key_and_hides_sensitive_fields(): void
    {
        $user = new User([
            'nama' => 'Kepala Unit',
            'email' => 'kepala@sppg.id',
            'password' => 'secret-hash',
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->assertSame('id_user', $user->getKeyName());

        $array = $user->toArray();
        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
        $this->assertSame('kepala_sppg', $array['role']);
    }

    public function test_staff_model_hides_password_and_exposes_staff_role(): void
    {
        $staff = new Staff([
            'id_sppg' => 1,
            'nama' => 'Staff Dapur',
            'email' => 'staff@sppg.id',
            'password' => 'secret-hash',
            'status' => 'aktif',
        ]);

        $this->assertSame('staff', $staff->role);
        $this->assertArrayNotHasKey('password', $staff->toArray());
        $this->assertArrayNotHasKey('remember_token', $staff->toArray());
    }

    public function test_staff_management_scopes_build_expected_status_filters(): void
    {
        $aktifSql = StaffManagement::query()->aktif()->toSql();
        $menungguSql = StaffManagement::query()->menunggu()->toSql();
        $nonaktifSql = StaffManagement::query()->nonaktif()->toSql();

        $this->assertStringContainsString('status', $aktifSql);
        $this->assertSame(['aktif'], StaffManagement::query()->aktif()->getBindings());

        $this->assertStringContainsString('status', $menungguSql);
        $this->assertSame(['menunggu', 'menunggu_persetujuan'], StaffManagement::query()->menunggu()->getBindings());

        $this->assertStringContainsString('status', $nonaktifSql);
        $this->assertSame(['nonaktif'], StaffManagement::query()->nonaktif()->getBindings());
    }
}
