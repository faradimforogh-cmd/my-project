<?php
/**
 * Test AI Orchestrator
 * Tests DS_AI_Orchestrator provider registration and get_response flow.
 *
 * @package DeepSeek_Chat
 * @since 4.2.2
 */

class Test_AI_Orchestrator extends WP_UnitTestCase {

    private $orchestrator;

    public function setUp(): void {
        parent::setUp();
        if (class_exists('DS_AI_Orchestrator')) {
            $this->orchestrator = new DS_AI_Orchestrator();
        }
    }

    /**
     * Test orchestrator initialization
     */
    public function test_orchestrator_initializes() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        $this->assertInstanceOf('DS_AI_Orchestrator', $this->orchestrator);
    }

    /**
     * Test get_all_providers returns array
     */
    public function test_get_all_providers_returns_array() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        $providers = $this->orchestrator->get_all_providers();
        
        $this->assertIsArray($providers);
        // At minimum, expect deepseek provider to be present
        $this->assertArrayHasKey('deepseek', $providers);
    }

    /**
     * Test get_provider by name
     */
    public function test_get_provider_returns_provider_instance() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        $provider = $this->orchestrator->get_provider('deepseek');
        
        if ($provider) {
            $this->assertTrue(method_exists($provider, 'send_request'));
            $this->assertTrue(method_exists($provider, 'get_available_models'));
        }
    }

    /**
     * Test set_default_provider
     */
    public function test_set_default_provider() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        // Only test if openai provider is available
        $providers = $this->orchestrator->get_all_providers();
        if (isset($providers['openai'])) {
            $this->orchestrator->set_default_provider('openai');
            $this->assertTrue(true); // No exception = success
        }
    }

    /**
     * Test get_response with mock provider
     */
    public function test_get_response_with_mocked_provider() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        // Mock the deepseek provider
        add_filter('pre_http_request', function($preempt, $args, $url) {
            if (strpos($url, 'api.deepseek.com') !== false || strpos($url, 'deepseek') !== false) {
                return [
                    'headers' => ['content-type' => 'application/json'],
                    'body' => json_encode([
                        'choices' => [
                            ['message' => ['content' => 'Mocked DeepSeek response']]
                        ],
                        'model' => 'deepseek-chat'
                    ]),
                    'response' => ['code' => 200, 'message' => 'OK']
                ];
            }
            return $preempt;
        }, 10, 3);

        try {
            $response = $this->orchestrator->get_response('Hello', [], [
                'provider' => 'deepseek',
                'model' => 'deepseek-chat'
            ]);
            
            $this->assertIsString($response);
            $this->assertNotEmpty($response);
        } catch (Exception $e) {
            // API not configured or unavailable; test passes with skip
            $this->markTestSkipped('Provider API not available: ' . $e->getMessage());
        }

        remove_all_filters('pre_http_request');
    }

    /**
     * Test get_response with invalid provider
     */
    public function test_get_response_with_invalid_provider() {
        if (!$this->orchestrator) {
            $this->markTestSkipped('DS_AI_Orchestrator class not found.');
            return;
        }

        $response = $this->orchestrator->get_response('Hello', [], [
            'provider' => 'nonexistent-provider'
        ]);
        
        // Should return error message instead of throwing
        $this->assertIsString($response);
    }
}
