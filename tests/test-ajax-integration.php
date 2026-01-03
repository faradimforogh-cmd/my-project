<?php
/**
 * Integration Tests for AJAX Handlers
 * 
 * @package DeepSeek_Chat
 * @subpackage Tests
 * @since 4.6.0
 */

class Test_AJAX_Integration extends WP_Ajax_UnitTestCase {

    /**
     * Setup before each test
     */
    public function setUp(): void {
        parent::setUp();
        
        // Create test user
        $this->user_id = $this->factory->user->create([
            'role' => 'administrator'
        ]);
        
        // Set current user
        wp_set_current_user($this->user_id);
        
        // Initialize handlers
        new DS_AJAX_Handler();
    }

    /**
     * Teardown after each test
     */
    public function tearDown(): void {
        parent::tearDown();
    }

    /**
     * Test frontend lead submission (valid data)
     */
    public function test_submit_lead_valid_data() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_chat_nonce');
        $_POST['name'] = 'John Doe';
        $_POST['phone'] = '09123456789';
        $_POST['action'] = 'ds_submit_lead_frontend';

        // Act
        try {
            $this->_handleAjax('ds_submit_lead_frontend');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('lead_id', $response['data']);
        $this->assertIsInt($response['data']['lead_id']);
    }

    /**
     * Test frontend lead submission (invalid phone)
     */
    public function test_submit_lead_invalid_phone() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_chat_nonce');
        $_POST['name'] = 'John Doe';
        $_POST['phone'] = '123456'; // Invalid
        $_POST['action'] = 'ds_submit_lead_frontend';

        // Act
        try {
            $this->_handleAjax('ds_submit_lead_frontend');
        } catch (WPAjaxDieStopException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('نامعتبر', $response['data']['message']);
    }

    /**
     * Test frontend lead submission (missing nonce)
     */
    public function test_submit_lead_missing_nonce() {
        // Arrange
        $_POST['name'] = 'John Doe';
        $_POST['phone'] = '09123456789';
        $_POST['action'] = 'ds_submit_lead_frontend';
        // No nonce

        // Act
        try {
            $this->_handleAjax('ds_submit_lead_frontend');
        } catch (WPAjaxDieStopException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success']);
        $this->assertEquals('invalid_nonce', $response['data']['code']);
    }

    /**
     * Test rate limiting for lead submission
     */
    public function test_submit_lead_rate_limiting() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_chat_nonce');
        $_POST['name'] = 'John Doe';
        $_POST['phone'] = '09123456789';
        $_POST['action'] = 'ds_submit_lead_frontend';

        // Act - Submit 6 times (limit is 5)
        for ($i = 0; $i < 6; $i++) {
            try {
                $this->_handleAjax('ds_submit_lead_frontend');
            } catch (WPAjaxDieContinueException $e) {
                // Continue
            } catch (WPAjaxDieStopException $e) {
                // Rate limit hit
                break;
            }
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success']);
        $this->assertEquals('rate_limit_exceeded', $response['data']['code']);
    }

    /**
     * Test admin settings save (with permission)
     */
    public function test_admin_save_settings_with_permission() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['settings'] = [
            'default_agent_id' => 1,
            'chat_enabled' => true
        ];
        $_POST['action'] = 'ds_save_settings';

        // Act
        try {
            $this->_handleAjax('ds_save_settings');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
    }

    /**
     * Test admin settings save (without permission)
     */
    public function test_admin_save_settings_without_permission() {
        // Arrange - Set user to subscriber (no admin rights)
        $subscriber_id = $this->factory->user->create(['role' => 'subscriber']);
        wp_set_current_user($subscriber_id);

        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['settings'] = ['default_agent_id' => 1];
        $_POST['action'] = 'ds_save_settings';

        // Act
        try {
            $this->_handleAjax('ds_save_settings');
        } catch (WPAjaxDieStopException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success']);
        $this->assertEquals('insufficient_permissions', $response['data']['code']);
    }

    /**
     * Test knowledge file upload (valid file)
     */
    public function test_upload_knowledge_file_valid() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['folder'] = 'test-folder';
        $_POST['action'] = 'ds_upload_knowledge_file';

        // Create temporary test file
        $temp_file = tmpfile();
        $temp_path = stream_get_meta_data($temp_file)['uri'];
        fwrite($temp_file, 'Test content for knowledge base');

        $_FILES['file'] = [
            'name' => 'test.txt',
            'type' => 'text/plain',
            'tmp_name' => $temp_path,
            'error' => UPLOAD_ERR_OK,
            'size' => 100
        ];

        // Act
        try {
            $this->_handleAjax('ds_upload_knowledge_file');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('file_id', $response['data']);

        // Cleanup
        fclose($temp_file);
    }

    /**
     * Test agent creation
     */
    public function test_create_agent() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['agent_data'] = [
            'name' => 'Test Agent',
            'description' => 'Test Description',
            'model_provider' => 'deepseek',
            'model_name' => 'deepseek-chat',
            'temperature' => 0.7,
            'max_tokens' => 2000,
            'system_prompt' => 'You are a helpful assistant',
            'status' => 'active'
        ];
        $_POST['action'] = 'ds_create_agent';

        // Act
        try {
            $this->_handleAjax('ds_create_agent');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('agent_id', $response['data']);
    }

    /**
     * Test agent update
     */
    public function test_update_agent() {
        // Arrange - First create an agent
        $agent_manager = new DS_Agent_Manager();
        $agent_id = $agent_manager->create_agent([
            'name' => 'Original Name',
            'model_provider' => 'deepseek',
            'model_name' => 'deepseek-chat',
            'system_prompt' => 'Original prompt',
            'status' => 'active'
        ]);

        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['agent_id'] = $agent_id;
        $_POST['agent_data'] = [
            'name' => 'Updated Name',
            'system_prompt' => 'Updated prompt'
        ];
        $_POST['action'] = 'ds_update_agent';

        // Act
        try {
            $this->_handleAjax('ds_update_agent');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);

        // Verify update
        $updated_agent = $agent_manager->get_agent($agent_id);
        $this->assertEquals('Updated Name', $updated_agent['name']);
    }

    /**
     * Test agent deletion
     */
    public function test_delete_agent() {
        // Arrange - Create an agent first
        $agent_manager = new DS_Agent_Manager();
        $agent_id = $agent_manager->create_agent([
            'name' => 'To Delete',
            'model_provider' => 'deepseek',
            'model_name' => 'deepseek-chat',
            'system_prompt' => 'Test',
            'status' => 'active'
        ]);

        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['agent_id'] = $agent_id;
        $_POST['action'] = 'ds_delete_agent';

        // Act
        try {
            $this->_handleAjax('ds_delete_agent');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);

        // Verify deletion
        $deleted_agent = $agent_manager->get_agent($agent_id);
        $this->assertFalse($deleted_agent);
    }

    /**
     * Test URL crawling (safe URL)
     */
    public function test_crawl_url_safe() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['url'] = 'https://example.com';
        $_POST['action'] = 'ds_crawl_url';

        // Mock HTTP response
        add_filter('pre_http_request', function($preempt, $args, $url) {
            return [
                'response' => ['code' => 200],
                'body' => '<html><body>Test content</body></html>'
            ];
        }, 10, 3);

        // Act
        try {
            $this->_handleAjax('ds_crawl_url');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
    }

    /**
     * Test URL crawling (unsafe URL - localhost)
     */
    public function test_crawl_url_unsafe() {
        // Arrange
        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['url'] = 'http://localhost/admin';
        $_POST['action'] = 'ds_crawl_url';

        // Act
        try {
            $this->_handleAjax('ds_crawl_url');
        } catch (WPAjaxDieStopException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success']);
    }

    /**
     * Test conversation takeover
     */
    public function test_takeover_conversation() {
        // Arrange - Create a lead and conversation first
        $db = new DS_Database();
        $conn = $db->get_connection($error);
        
        $leads_table = $db->table('leads');
        $conn->insert($leads_table, [
            'name' => 'Test User',
            'phone' => '09123456789',
            'status' => 'active'
        ]);
        $lead_id = $conn->insert_id;

        $_POST['nonce'] = wp_create_nonce('ds_admin_nonce');
        $_POST['lead_id'] = $lead_id;
        $_POST['action'] = 'ds_takeover_conversation';

        // Act
        try {
            $this->_handleAjax('ds_takeover_conversation');
        } catch (WPAjaxDieContinueException $e) {
            // Expected
        }

        // Assert
        $response = json_decode($this->_last_response, true);
        $this->assertTrue($response['success']);
    }
}

