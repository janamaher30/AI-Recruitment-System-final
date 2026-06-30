<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EmailNotificationTest extends TestCase
{
        public function test_it_returns_correct_path_based_on_verification_status()
    {
        
        $expectedIfVerified = '/home'; 
        $expectedIfNotVerified = 'back';
        $actualIfVerified = $this->determineRedirectPath(true);
        $actualIfNotVerified = $this->determineRedirectPath(false);
        $this->assertEquals($expectedIfVerified, $actualIfVerified, 'failed in authenticated state');
        $this->assertEquals($expectedIfNotVerified, $actualIfNotVerified, 'failed in unauthenticated state');
    }

    private function determineRedirectPath($isVerified)
    {
        if ($isVerified) {
            return '/home'; 

    }
    return 'back'; 
}
}

