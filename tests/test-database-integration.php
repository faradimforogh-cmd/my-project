<?php
/**
 * Integration Tests for Database Operations
 * 
 * @package DeepSeek_Chat
 * @subpackage Tests
 * @since 4.6.0
 */

class Test_Database_Integration extends WP_UnitTestCase {

    private $db;
    private $conn;

    /**
     * Setup before each test
     */
    public function setUp(): void {
        parent::setUp();
        
        $this->db = new DS_Database();
        $this->conn = $this->db->get_connection($error);
        
        $this->assertNotNull($this->conn, 'Database connection failed');
    }

    /**
     * Teardown after each test
     */
    public function tearDown(): void {
        parent::tearDown();
    }

    /**
     * Test database connection
     */
    public function test_database_connection() {
        $this->assertNotNull($this->conn);
        $this->assertTrue(
            $this->conn instanceof wpdb || $this->conn instanceof mysqli
        );
    }

    /**
     * Test table creation
     */
    public function test_tables_exist() {
        $tables = [
            'leads',
            'conversations',
            'messages',
            'knowledge_files',
            'knowledge_groups',
            'agents',
            'web_sources'
        ];

        foreach ($tables as $table) {
            $full_table_name = $this->db->table($table);
            
            if ($this->conn instanceof wpdb) {
                $exists = $this->conn->get_var("SHOW TABLES LIKE '{$full_table_name}'");
            } else {
                $result = $this->conn->query("SHOW TABLES LIKE '{$full_table_name}'");
                $exists = $result && $result->num_rows > 0;
            }
            
            $this->assertNotEmpty($exists, "Table {$table} does not exist");
        }
    }

    /**
     * Test lead creation
     */
    public function test_create_lead() {
        // Arrange
        $leads_table = $this->db->table('leads');
        $test_data = [
            'name' => 'Test User',
            'phone' => '09123456789',
            'status' => 'active'
        ];

        // Act
        if ($this->conn instanceof wpdb) {
            $result = $this->conn->insert($leads_table, $test_data);
            $lead_id = $this->conn->insert_id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$leads_table} (name, phone, status) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $test_data['name'], $test_data['phone'], $test_data['status']);
            $result = $stmt->execute();
            $lead_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Assert
        $this->assertTrue($result !== false);
        $this->assertGreaterThan(0, $lead_id);

        // Verify data
        if ($this->conn instanceof wpdb) {
            $lead = $this->conn->get_row(
                $this->conn->prepare("SELECT * FROM {$leads_table} WHERE id = %d", $lead_id),
                ARRAY_A
            );
        } else {
            $stmt = $this->conn->prepare("SELECT * FROM {$leads_table} WHERE id = ?");
            $stmt->bind_param("i", $lead_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $lead = $result->fetch_assoc();
            $stmt->close();
        }

        $this->assertEquals($test_data['name'], $lead['name']);
        $this->assertEquals($test_data['phone'], $lead['phone']);
    }

    /**
     * Test conversation creation
     */
    public function test_create_conversation() {
        // Arrange - Create lead first
        $leads_table = $this->db->table('leads');
        $conv_table = $this->db->table('conversations');

        if ($this->conn instanceof wpdb) {
            $this->conn->insert($leads_table, [
                'name' => 'Test User',
                'phone' => '09123456789',
                'status' => 'active'
            ]);
            $lead_id = $this->conn->insert_id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$leads_table} (name, phone, status) VALUES (?, ?, ?)"
            );
            $name = 'Test User';
            $phone = '09123456789';
            $status = 'active';
            $stmt->bind_param("sss", $name, $phone, $status);
            $stmt->execute();
            $lead_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Act - Create conversation
        if ($this->conn instanceof wpdb) {
            $result = $this->conn->insert($conv_table, [
                'lead_id' => $lead_id,
                'agent_id' => 1,
                'status' => 'active',
                'human_takeover' => 0
            ]);
            $conv_id = $this->conn->insert_id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$conv_table} (lead_id, agent_id, status, human_takeover) VALUES (?, ?, ?, ?)"
            );
            $agent_id = 1;
            $status = 'active';
            $takeover = 0;
            $stmt->bind_param("iisi", $lead_id, $agent_id, $status, $takeover);
            $result = $stmt->execute();
            $conv_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Assert
        $this->assertTrue($result !== false);
        $this->assertGreaterThan(0, $conv_id);
    }

    /**
     * Test message creation
     */
    public function test_create_message() {
        // Arrange - Create lead and conversation
        $leads_table = $this->db->table('leads');
        $conv_table = $this->db->table('conversations');
        $msg_table = $this->db->table('messages');

        // Create lead
        if ($this->conn instanceof wpdb) {
            $this->conn->insert($leads_table, [
                'name' => 'Test User',
                'phone' => '09123456789',
                'status' => 'active'
            ]);
            $lead_id = $this->conn->insert_id;

            // Create conversation
            $this->conn->insert($conv_table, [
                'lead_id' => $lead_id,
                'agent_id' => 1,
                'status' => 'active'
            ]);
            $conv_id = $this->conn->insert_id;

            // Create message
            $result = $this->conn->insert($msg_table, [
                'conversation_id' => $conv_id,
                'role' => 'user',
                'content' => 'Test message'
            ]);
            $msg_id = $this->conn->insert_id;
        } else {
            // Create lead
            $stmt = $this->conn->prepare(
                "INSERT INTO {$leads_table} (name, phone, status) VALUES (?, ?, ?)"
            );
            $name = 'Test User';
            $phone = '09123456789';
            $status = 'active';
            $stmt->bind_param("sss", $name, $phone, $status);
            $stmt->execute();
            $lead_id = $this->conn->insert_id;
            $stmt->close();

            // Create conversation
            $stmt = $this->conn->prepare(
                "INSERT INTO {$conv_table} (lead_id, agent_id, status) VALUES (?, ?, ?)"
            );
            $agent_id = 1;
            $stmt->bind_param("iis", $lead_id, $agent_id, $status);
            $stmt->execute();
            $conv_id = $this->conn->insert_id;
            $stmt->close();

            // Create message
            $stmt = $this->conn->prepare(
                "INSERT INTO {$msg_table} (conversation_id, role, content) VALUES (?, ?, ?)"
            );
            $role = 'user';
            $content = 'Test message';
            $stmt->bind_param("iss", $conv_id, $role, $content);
            $result = $stmt->execute();
            $msg_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Assert
        $this->assertTrue($result !== false);
        $this->assertGreaterThan(0, $msg_id);
    }

    /**
     * Test knowledge file storage
     */
    public function test_create_knowledge_file() {
        // Arrange
        $files_table = $this->db->table('knowledge_files');
        $test_data = [
            'filename' => 'test.txt',
            'original_name' => 'test.txt',
            'file_type' => 'text/plain',
            'file_size' => 1024,
            'folder' => 'test-folder',
            'content' => 'Test content',
            'status' => 'active'
        ];

        // Act
        if ($this->conn instanceof wpdb) {
            $result = $this->conn->insert($files_table, $test_data);
            $file_id = $this->conn->insert_id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$files_table} (filename, original_name, file_type, file_size, folder, content, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "sssisss",
                $test_data['filename'],
                $test_data['original_name'],
                $test_data['file_type'],
                $test_data['file_size'],
                $test_data['folder'],
                $test_data['content'],
                $test_data['status']
            );
            $result = $stmt->execute();
            $file_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Assert
        $this->assertTrue($result !== false);
        $this->assertGreaterThan(0, $file_id);
    }

    /**
     * Test agent creation
     */
    public function test_create_agent() {
        // Arrange
        $agents_table = $this->db->table('agents');
        $test_data = [
            'name' => 'Test Agent',
            'description' => 'Test Description',
            'model_provider' => 'deepseek',
            'model_name' => 'deepseek-chat',
            'temperature' => 0.7,
            'max_tokens' => 2000,
            'system_prompt' => 'You are a helpful assistant',
            'status' => 'active'
        ];

        // Act
        if ($this->conn instanceof wpdb) {
            $result = $this->conn->insert($agents_table, $test_data);
            $agent_id = $this->conn->insert_id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$agents_table} 
                (name, description, model_provider, model_name, temperature, max_tokens, system_prompt, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "sssssdss",
                $test_data['name'],
                $test_data['description'],
                $test_data['model_provider'],
                $test_data['model_name'],
                $test_data['temperature'],
                $test_data['max_tokens'],
                $test_data['system_prompt'],
                $test_data['status']
            );
            $result = $stmt->execute();
            $agent_id = $this->conn->insert_id;
            $stmt->close();
        }

        // Assert
        $this->assertTrue($result !== false);
        $this->assertGreaterThan(0, $agent_id);
    }

    /**
     * Test database indexes exist
     */
    public function test_indexes_exist() {
        $table_indexes = [
            'knowledge_files' => ['folder_idx', 'group_folder_idx'],
            'conversations' => ['idx_updated_at', 'idx_status_updated'],
            'messages' => ['idx_conv_created', 'idx_role'],
            'web_sources' => ['idx_url']
        ];

        foreach ($table_indexes as $table => $indexes) {
            $full_table_name = $this->db->table($table);
            
            if ($this->conn instanceof wpdb) {
                $result = $this->conn->get_results("SHOW INDEX FROM {$full_table_name}", ARRAY_A);
                $existing_indexes = array_column($result, 'Key_name');
            } else {
                $result = $this->conn->query("SHOW INDEX FROM {$full_table_name}");
                $existing_indexes = [];
                while ($row = $result->fetch_assoc()) {
                    $existing_indexes[] = $row['Key_name'];
                }
            }

            foreach ($indexes as $index) {
                $this->assertContains(
                    $index,
                    $existing_indexes,
                    "Index {$index} not found in table {$table}"
                );
            }
        }
    }

    /**
     * Test prepared statement protection (SQL Injection prevention)
     */
    public function test_prepared_statements_prevent_sql_injection() {
        // Arrange
        $leads_table = $this->db->table('leads');
        $malicious_input = "'; DROP TABLE {$leads_table}; --";

        // Act - Try to inject SQL
        if ($this->conn instanceof wpdb) {
            $result = $this->conn->get_var(
                $this->conn->prepare(
                    "SELECT COUNT(*) FROM {$leads_table} WHERE phone = %s",
                    $malicious_input
                )
            );
        } else {
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM {$leads_table} WHERE phone = ?");
            $stmt->bind_param("s", $malicious_input);
            $stmt->execute();
            $stmt->bind_result($result);
            $stmt->fetch();
            $stmt->close();
        }

        // Assert - Table should still exist
        if ($this->conn instanceof wpdb) {
            $table_exists = $this->conn->get_var("SHOW TABLES LIKE '{$leads_table}'");
        } else {
            $table_result = $this->conn->query("SHOW TABLES LIKE '{$leads_table}'");
            $table_exists = $table_result && $table_result->num_rows > 0;
        }

        $this->assertNotEmpty($table_exists, 'SQL Injection was not prevented!');
        $this->assertEquals(0, $result, 'Malicious input should return 0 results');
    }

    /**
     * Test transaction rollback
     */
    public function test_transaction_rollback() {
        if (!($this->conn instanceof mysqli)) {
            $this->markTestSkipped('Transaction test only for mysqli');
        }

        // Arrange
        $leads_table = $this->db->table('leads');
        $initial_count = $this->conn->query("SELECT COUNT(*) as cnt FROM {$leads_table}")->fetch_assoc()['cnt'];

        // Act - Start transaction and rollback
        $this->conn->begin_transaction();
        
        $stmt = $this->conn->prepare("INSERT INTO {$leads_table} (name, phone, status) VALUES (?, ?, ?)");
        $name = 'Rollback Test';
        $phone = '09999999999';
        $status = 'active';
        $stmt->bind_param("sss", $name, $phone, $status);
        $stmt->execute();
        $stmt->close();

        $this->conn->rollback();

        // Assert - Count should be same as before
        $final_count = $this->conn->query("SELECT COUNT(*) as cnt FROM {$leads_table}")->fetch_assoc()['cnt'];
        $this->assertEquals($initial_count, $final_count);
    }
}

