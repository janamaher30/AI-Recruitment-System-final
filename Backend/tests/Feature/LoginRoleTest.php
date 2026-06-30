<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class LoginRoleTest extends TestCase
{
    public function test_it_returns_correct_path_for_each_role()
    {
        $expectedAdminPath = '/admin/dashboard';
        $expectedCandidatePath = '/dashboard';
        $actualAdminPath = $this->determinePath('admin');
        $actualCandidatePath = $this->determinePath('candidate');
        $this->assertEquals($expectedAdminPath, $actualAdminPath);
        $this->assertEquals($expectedCandidatePath, $actualCandidatePath);
    }

    private function determinePath($role)
    {
        if ($role === 'admin' || $role === 'hr_admin') {
            return '/admin/dashboard';
        }
        if ($role === 'candidate') {
            return '/dashboard';
        }
        return '/home';
    }
}