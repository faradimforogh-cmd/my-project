<?php
/**
 * Agent Class
 * کلاس عامل فردی هوش مصنوعی
 * *** به‌روزرسانی شده برای پشتیبانی از RAG (بازیابی دانش) و ترکیب هوشمند پرامپت ***
 *
 * @package DeepSeek_Chat
 * @since 4.0.0 / 4.2.2 (RAG Integration)
 */

if (!defined('ABSPATH')) exit;

class DS_Agent {

    /**
     * @var int|null Agent ID
     */
    private ?int $id = null;

    /**
     * @var string|null Agent name
     */
    private ?string $name = null;

    /**
     * @var string|null Agent description
     */
    private ?string $description = null;

    /**
     * @var string|null Model provider (deepseek, openai, claude, gemini)
     */
    private ?string $model_provider = null;

    /**
     * @var string|null Model name
     */
    private ?string $model_name = null;

    /**
     * @var float Temperature setting
     */
    private float $temperature = 0.7;

    /**
     * @var int Maximum tokens
     */
    private int $max_tokens = 2000;

    /**
     * @var string|null System prompt
     */
    private ?string $system_prompt = null;

    /**
     * @var array Knowledge group IDs
     */
    private array $knowledge_group_ids = [];

    /**
     * @var string Agent status (active/inactive)
     */
    private string $status = 'active';

    /**
     * @var DS_AI_Orchestrator|null AI Orchestrator instance
     */
    private ?DS_AI_Orchestrator $orchestrator = null;

    /**
     * Constructor - Load agent data
     * 
     * @param int|null $agent_id Agent ID to load
     */
    public function __construct(?int $agent_id = null) {
        // بارگذاری کلاس ارکستراتور هوش مصنوعی
        if (!class_exists('DS_AI_Orchestrator')) {
             DS_Error_Handler::error('DS_Agent Error: DS_AI_Orchestrator class not found.');
        } else {
             $this->orchestrator = new DS_AI_Orchestrator();
        }

        if ($agent_id) {
            $this->load($agent_id);
        }
    }

    /**
     * بارگذاری اطلاعات عامل از دیتابیس
     * 
     * @param int $agent_id Agent ID
     * @return void
     */
    private function load(int $agent_id): void {
        if (!class_exists('DS_Agent_Manager')) return;
        
        $agent_manager = new DS_Agent_Manager();
        $agent_data = $agent_manager->get_agent($agent_id); 

        if ($agent_data) {
            $this->id = (int) $agent_data['id'];
            $this->name = (string) $agent_data['name'];
            $this->description = (string) $agent_data['description'];
            $this->model_provider = (string) $agent_data['model_provider'];
            $this->model_name = (string) $agent_data['model_name'];
            $this->temperature = (float) $agent_data['temperature'];
            $this->max_tokens = (int) $agent_data['max_tokens'];
            $this->system_prompt = (string) $agent_data['system_prompt'];
            $this->knowledge_group_ids = is_array($agent_data['knowledge_group_ids']) ? $agent_data['knowledge_group_ids'] : [];
            $this->status = (string) $agent_data['status'];
        }
    }

    /**
     * دریافت پاسخ هوش مصنوعی با استفاده از RAG و ارکستراتور
     * 
     * @param string $user_message پیام کاربر
     * @param array $conversation_history تاریخچه مکالمه
     * @return string پاسخ هوش مصنوعی
     * @throws Exception
     */
    public function get_response(string $user_message, array $conversation_history = []): string {
        if ($this->status !== 'active') {
            throw new Exception(__('عامل غیرفعال است.', 'ds-chat'));
        }

        if (!$this->orchestrator) {
            throw new Exception(__('خطای داخلی: ارکستراتور بارگذاری نشد.', 'ds-chat'));
        }

        // 1. بازیابی دانش مرتبط (Retrieval)
        // پیام کاربر را برای جستجوی قطعات مرتبط به مدیر دانش می‌فرستیم
        $knowledge_context = $this->get_knowledge_base($user_message);

        // 2. ساخت پرامپت نهایی (Augmentation)
        // دستورالعمل‌های پایه عامل را با دانش استخراج شده ترکیب می‌کنیم
        $final_system_prompt = $this->system_prompt;
        
        if (!empty($knowledge_context)) {
            $final_system_prompt .= "\n\n" . 
                __('### اطلاعات تکمیلی از پایگاه دانش:', 'ds-chat') . "\n" .
                __('لطفاً با استفاده از اطلاعات زیر به سوال کاربر پاسخ دهید. اگر پاسخ در این اطلاعات موجود نبود، از دانش عمومی خود استفاده کن اما اولویت با اطلاعات زیر است.', 'ds-chat') . "\n\n" .
                $knowledge_context;
        }

        // 3. تنظیم گزینه‌ها برای ارکستراتور
        $options = [
            'provider' => $this->model_provider,
            'model' => $this->model_name,
            'temperature' => $this->temperature,
            'max_tokens' => $this->max_tokens,
            'system_prompt' => $final_system_prompt, 
            // نکته: knowledge_base حذف شد چون قبلاً در system_prompt ادغام شده است
        ];

        // 4. فیلتر کردن تاریخچه مکالمه (فقط نقش‌های مجاز)
        $filtered_history = array_filter($conversation_history, function($msg) {
            return isset($msg['role']) && in_array($msg['role'], ['user', 'assistant']);
        });

        // 5. ارسال درخواست (Generation)
        try {
            return $this->orchestrator->get_response($user_message, array_values($filtered_history), $options);
        } catch (Exception $e) {
            error_log("DS_Agent Error: " . $e->getMessage());
            throw new Exception(__('مشکلی در ارتباط با هوش مصنوعی پیش آمد: ' . $e->getMessage(), 'ds-chat'));
        }
    }

    /**
     * دریافت قطعات دانش مرتبط برای این عامل و کوئری کاربر
     * 
     * @param string $user_query User query for knowledge retrieval
     * @return string Knowledge context
     */
    private function get_knowledge_base(string $user_query): string {
        // اگر عامل به هیچ گروه دانشی متصل نیست، نیازی به جستجو نیست
        if (empty($this->id) || empty($this->knowledge_group_ids) || !is_array($this->knowledge_group_ids)) {
            return '';
        }

        // بارگذاری کلاس مدیریت گروه‌های دانش
        if (!class_exists('DS_Knowledge_Group')) {
            // مسیر صحیح فایل را چک می‌کنیم
            $kg_path = DS_CHAT_INCLUDES_PATH . 'knowledge/class-knowledge-group.php'; 
            if (file_exists($kg_path)) {
                require_once $kg_path;
            } else {
                 DS_Error_Handler::error('DS_Agent Error: DS_Knowledge_Group class file not found at ' . $kg_path);
                 return ''; 
            }
        }

        try {
            $group_manager = new DS_Knowledge_Group();
            // متد get_knowledge_base_for_agent حالا پارامتر دوم (پیام کاربر) را هم می‌پذیرد
            return $group_manager->get_knowledge_base_for_agent($this->id, $user_query);
        } catch (Exception $e) {
            DS_Error_Handler::handle_exception($e, 'DS_Agent RAG Error');
            return '';
        }
    }

    // Getters
    /**
     * Get agent ID
     * 
     * @return int|null
     */
    public function get_id(): ?int { 
        return $this->id; 
    }

    /**
     * Get agent name
     * 
     * @return string|null
     */
    public function get_name(): ?string { 
        return $this->name; 
    }

    /**
     * Get agent description
     * 
     * @return string|null
     */
    public function get_description(): ?string { 
        return $this->description; 
    }

    /**
     * Get model provider
     * 
     * @return string|null
     */
    public function get_model_provider(): ?string { 
        return $this->model_provider; 
    }

    /**
     * Get model name
     * 
     * @return string|null
     */
    public function get_model_name(): ?string { 
        return $this->model_name; 
    }

    /**
     * Check if agent is active
     * 
     * @return bool
     */
    public function is_active(): bool { 
        return $this->status === 'active'; 
    }

} // End Class