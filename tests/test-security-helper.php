<?php
/**
 * Unit Tests for DS_Security_Helper
 * 
 * @package DeepSeek_Chat
 * @subpackage Tests
 * @since 4.5.0
 */

// Load WordPress test environment
// Note: This requires WordPress test suite to be installed
// Install with: bash bin/install-wp-tests.sh wordpress_test root '' localhost latest

class Test_DS_Security_Helper extends WP_UnitTestCase {

    /**
     * Test phone validation
     */
    public function test_validate_phone() {
        // Valid Iranian phone numbers
        $this->assertEquals('09123456789', DS_Security_Helper::validate_phone('09123456789'));
        $this->assertEquals('09123456789', DS_Security_Helper::validate_phone('0912-345-6789'));
        $this->assertEquals('09123456789', DS_Security_Helper::validate_phone('0912 345 6789'));

        // Invalid phone numbers
        $this->assertFalse(DS_Security_Helper::validate_phone('123456789'));
        $this->assertFalse(DS_Security_Helper::validate_phone('08123456789'));
        $this->assertFalse(DS_Security_Helper::validate_phone('091234567890'));
        $this->assertFalse(DS_Security_Helper::validate_phone('invalid'));
    }

    /**
     * Test email validation
     */
    public function test_validate_email() {
        // Valid emails
        $this->assertEquals('test@example.com', DS_Security_Helper::validate_email('test@example.com'));
        $this->assertEquals('user.name@domain.co.uk', DS_Security_Helper::validate_email('user.name@domain.co.uk'));

        // Invalid emails
        $this->assertFalse(DS_Security_Helper::validate_email('invalid'));
        $this->assertFalse(DS_Security_Helper::validate_email('test@'));
        $this->assertFalse(DS_Security_Helper::validate_email('@example.com'));
    }

    /**
     * Test text sanitization
     */
    public function test_sanitize_text() {
        $this->assertEquals('Hello World', DS_Security_Helper::sanitize_text('Hello World'));
        $this->assertEquals('Test', DS_Security_Helper::sanitize_text('<script>Test</script>'));
        $this->assertEquals('Clean text', DS_Security_Helper::sanitize_text('Clean text<img src=x onerror=alert(1)>'));
    }

    /**
     * Test ID validation
     */
    public function test_validate_id() {
        // Valid IDs
        $this->assertEquals(1, DS_Security_Helper::validate_id('1'));
        $this->assertEquals(100, DS_Security_Helper::validate_id('100'));
        $this->assertEquals(5, DS_Security_Helper::validate_id(5));

        // Invalid IDs
        $this->assertFalse(DS_Security_Helper::validate_id('0'));
        $this->assertFalse(DS_Security_Helper::validate_id('-1'));
        $this->assertFalse(DS_Security_Helper::validate_id('abc'));
        $this->assertFalse(DS_Security_Helper::validate_id(''));
    }

    /**
     * Test private IP detection
     */
    public function test_is_private_ip() {
        // Private IPs
        $this->assertTrue(DS_Security_Helper::is_private_ip('127.0.0.1'));
        $this->assertTrue(DS_Security_Helper::is_private_ip('192.168.1.1'));
        $this->assertTrue(DS_Security_Helper::is_private_ip('10.0.0.1'));
        $this->assertTrue(DS_Security_Helper::is_private_ip('172.16.0.1'));

        // Public IPs
        $this->assertFalse(DS_Security_Helper::is_private_ip('8.8.8.8'));
        $this->assertFalse(DS_Security_Helper::is_private_ip('1.1.1.1'));
    }

    /**
     * Test token generation
     */
    public function test_generate_token() {
        $token1 = DS_Security_Helper::generate_token();
        $token2 = DS_Security_Helper::generate_token();

        // Tokens should be 32 characters long
        $this->assertEquals(32, strlen($token1));
        $this->assertEquals(32, strlen($token2));

        // Tokens should be unique
        $this->assertNotEquals($token1, $token2);

        // Tokens should be hexadecimal
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $token1);
    }

    /**
     * Test array sanitization
     */
    public function test_sanitize_array() {
        $input = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'nested' => [
                'key1' => 'value1',
                'key2' => '<script>alert(1)</script>'
            ]
        ];

        $sanitized = DS_Security_Helper::sanitize_array($input);

        $this->assertEquals('John Doe', $sanitized['name']);
        $this->assertEquals('john@example.com', $sanitized['email']);
        $this->assertEquals('value1', $sanitized['nested']['key1']);
        $this->assertStringNotContainsString('<script>', $sanitized['nested']['key2']);
    }

    /**
     * Test JSON sanitization
     */
    public function test_sanitize_json() {
        $valid_json = '{"name":"John","age":30}';
        $result = DS_Security_Helper::sanitize_json($valid_json);
        
        $this->assertIsArray($result);
        $this->assertEquals('John', $result['name']);
        $this->assertEquals(30, $result['age']);

        // Invalid JSON
        $invalid_json = '{invalid}';
        $this->assertFalse(DS_Security_Helper::sanitize_json($invalid_json));
    }

    /**
     * Test URL safety check
     */
    public function test_is_url_safe() {
        // Safe URLs
        $this->assertTrue(DS_Security_Helper::is_url_safe('https://example.com'));
        $this->assertTrue(DS_Security_Helper::is_url_safe('https://www.google.com'));

        // Unsafe URLs (internal/private)
        $this->assertFalse(DS_Security_Helper::is_url_safe('http://localhost'));
        $this->assertFalse(DS_Security_Helper::is_url_safe('http://127.0.0.1'));
        $this->assertFalse(DS_Security_Helper::is_url_safe('http://192.168.1.1'));

        // Invalid URLs
        $this->assertFalse(DS_Security_Helper::is_url_safe('not-a-url'));
        $this->assertFalse(DS_Security_Helper::is_url_safe('javascript:alert(1)'));
    }

    /**
     * Test rate limiting
     */
    public function test_check_rate_limit() {
        $action = 'test_action_' . time();
        
        // First 5 requests should pass
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue(
                DS_Security_Helper::check_rate_limit($action, 5, 60, 'test_user_' . time())
            );
        }

        // 6th request should fail
        $this->assertFalse(
            DS_Security_Helper::check_rate_limit($action, 5, 60, 'test_user_' . time())
        );
    }
}

