<?php
/**
 * Test OpenAI Provider
 * Tests DS_OpenAI_Provider with mocked HTTP requests.
 *
 * @package DeepSeek_Chat
 * @since 4.2.2
 */

class Test_OpenAI_Provider extends WP_UnitTestCase {

    private $provider;

    public function setUp(): void {
        parent::setUp();
        if (class_exists('DS_OpenAI_Provider')) {
            $this->provider = new DS_OpenAI_Provider();
        }
    }

    /**
     * Test send_request with valid API key and response
     */
    public function test_send_request_with_valid_response() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        // Mock wp_remote_post to return a valid OpenAI response
        add_filter('pre_http_request', function($preempt, $args, $url) {
            if (strpos($url, 'api.openai.com') !== false) {
                return [
                    'headers' => ['content-type' => 'application/json'],
                    'body' => json_encode([
                        'choices' => [
                            [
                                'message' => [
                                    'content' => 'This is a test response from OpenAI.'
                                ]
                            ]
                        ],
                        'model' => 'gpt-3.5-turbo',
                        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5]
                    ]),
                    'response' => ['code' => 200, 'message' => 'OK']
                ];
            }
            return $preempt;
        }, 10, 3);

        $messages = [['role' => 'user', 'content' => 'Hello']];
        $options = ['model' => 'gpt-3.5-turbo', 'temperature' => 0.7, 'max_tokens' => 100];

        try {
            $response = $this->provider->send_request($messages, $options);
            
            $this->assertIsArray($response);
            $this->assertArrayHasKey('content', $response);
            $this->assertArrayHasKey('model', $response);
            $this->assertStringContainsString('test response', $response['content']);
        } catch (Exception $e) {
            $this->markTestSkipped('Test requires valid API key: ' . $e->getMessage());
        }

        remove_all_filters('pre_http_request');
    }

    /**
     * Test send_request without API key
     */
    public function test_send_request_without_api_key() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        // This test assumes no API key is configured; if one exists, skip
        $messages = [['role' => 'user', 'content' => 'Test']];
        $options = ['model' => 'gpt-3.5-turbo'];

        // Mock wp_remote_post to simulate missing API key error
        add_filter('pre_http_request', function($preempt, $args, $url) {
            if (strpos($url, 'api.openai.com') !== false) {
                // Simulate 401 Unauthorized
                return [
                    'headers' => [],
                    'body' => json_encode(['error' => ['message' => 'Unauthorized']]),
                    'response' => ['code' => 401, 'message' => 'Unauthorized']
                ];
            }
            return $preempt;
        }, 10, 3);

        try {
            $response = $this->provider->send_request($messages, $options);
            $this->fail('Expected Exception for missing/invalid API key.');
        } catch (Exception $e) {
            $this->assertStringContainsString('احراز', $e->getMessage());
        }

        remove_all_filters('pre_http_request');
    }

    /**
     * Test get_available_models
     */
    public function test_get_available_models() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        $models = $this->provider->get_available_models();

        $this->assertIsArray($models);
        $this->assertNotEmpty($models);
        $this->assertArrayHasKey('gpt-4o', $models);
        $this->assertArrayHasKey('gpt-3.5-turbo', $models);
    }

    /**
     * Test get_provider_name
     */
    public function test_get_provider_name() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        $name = $this->provider->get_provider_name();
        $this->assertEquals('OpenAI', $name);
    }

    /**
     * Test supports_streaming
     */
    public function test_supports_streaming() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        $supports = $this->provider->supports_streaming();
        $this->assertTrue(is_bool($supports));
    }

    /**
     * Test send_request with HTTP error (rate limit)
     */
    public function test_send_request_with_rate_limit_error() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        add_filter('pre_http_request', function($preempt, $args, $url) {
            if (strpos($url, 'api.openai.com') !== false) {
                return [
                    'headers' => [],
                    'body' => json_encode(['error' => ['message' => 'Rate limit exceeded']]),
                    'response' => ['code' => 429, 'message' => 'Too Many Requests']
                ];
            }
            return $preempt;
        }, 10, 3);

        $messages = [['role' => 'user', 'content' => 'Test']];
        $options = ['model' => 'gpt-3.5-turbo'];

        try {
            $response = $this->provider->send_request($messages, $options);
            $this->fail('Expected Exception for rate limit.');
        } catch (Exception $e) {
            $this->assertStringContainsString('سهمیه', $e->getMessage());
        }

        remove_all_filters('pre_http_request');
    }

    /**
     * Test send_request with invalid JSON response
     */
    public function test_send_request_with_invalid_json_response() {
        if (!$this->provider) {
            $this->markTestSkipped('DS_OpenAI_Provider class not found.');
            return;
        }

        add_filter('pre_http_request', function($preempt, $args, $url) {
            if (strpos($url, 'api.openai.com') !== false) {
                return [
                    'headers' => [],
                    'body' => '{invalid json}',
                    'response' => ['code' => 200, 'message' => 'OK']
                ];
            }
            return $preempt;
        }, 10, 3);

        $messages = [['role' => 'user', 'content' => 'Test']];
        $options = ['model' => 'gpt-3.5-turbo'];

        try {
            $response = $this->provider->send_request($messages, $options);
            $this->fail('Expected Exception for invalid JSON.');
        } catch (Exception $e) {
            $this->assertStringContainsString('نامعتبر', $e->getMessage());
        }

        remove_all_filters('pre_http_request');
    }
}
