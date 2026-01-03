<?php
/**
 * AI Orchestrator Class
 * Manages multiple LLM providers with safe instantiation.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!defined('ABSPATH')) exit;

class DS_AI_Orchestrator {
    
    private $providers = [];
    private $default_provider = 'deepseek';
    
    public function __construct() {
        $this->register_providers();
    }
    
    /**
     * Register all available providers safely
     */
    private function register_providers() {
        // DeepSeek
        if (class_exists('DS_DeepSeek_Provider')) {
            $this->providers['deepseek'] = new DS_DeepSeek_Provider();
        } else {
            error_log('DS Orchestrator: DS_DeepSeek_Provider class missing.');
        }

        // OpenAI
        if (class_exists('DS_OpenAI_Provider')) {
            $this->providers['openai'] = new DS_OpenAI_Provider();
        } else {
            // Optional: Log if expected to be present
            // error_log('DS Orchestrator: DS_OpenAI_Provider class missing.');
        }

        // Claude
        if (class_exists('DS_Claude_Provider')) {
            $this->providers['claude'] = new DS_Claude_Provider();
        } else {
            error_log('DS Orchestrator: DS_Claude_Provider class missing.');
        }

        // Gemini
        if (class_exists('DS_Gemini_Provider')) {
            $this->providers['gemini'] = new DS_Gemini_Provider();
        } else {
            error_log('DS Orchestrator: DS_Gemini_Provider class missing.');
        }
    }
    
    /**
     * Get response from AI provider
     *
     * @param string $user_message User message
     * @param array $conversation_history Previous messages
     * @param array $options Additional options
     * @return string AI response
     */
    public function get_response(string $user_message, array $conversation_history = [], array $options = []): string {
        $provider_name = $options['provider'] ?? $this->default_provider;
        $model_name = $options['model'] ?? null;
        $temperature = $options['temperature'] ?? 0.7;
        $max_tokens = $options['max_tokens'] ?? 1500;
        $system_prompt = $options['system_prompt'] ?? null;
        $knowledge_base = $options['knowledge_base'] ?? '';
        
        // Get provider
        $provider = $this->get_provider($provider_name);
        
        if (!$provider) {
            error_log("DS Orchestrator: Provider '$provider_name' not found or not loaded.");
            return __('ارائه‌دهنده هوش مصنوعی یافت نشد یا فعال نیست.', 'ds-chat');
        }
        
        // Build messages array
        $messages = [];
        
        // Add system message
        if ($system_prompt) {
            $messages[] = ['role' => 'system', 'content' => $system_prompt];
        } elseif (!empty($knowledge_base)) {
            $messages[] = [
                'role' => 'system',
                'content' => __('شما یک دستیار هوشمند هستید. از اطلاعات زیر برای پاسخ دادن استفاده کنید:', 'ds-chat') . "\n\n" . $knowledge_base
            ];
        } else {
            $messages[] = [
                'role' => 'system',
                'content' => __('شما یک دستیار هوشمند و مفید هستید که به زبان فارسی پاسخ می‌دهید.', 'ds-chat')
            ];
        }
        
        // Add conversation history
        $messages = array_merge($messages, $conversation_history);
        
        // Add current user message
        $messages[] = ['role' => 'user', 'content' => $user_message];
        
        // Send request
        try {
            $response = $provider->send_request($messages, [
                'model' => $model_name,
                'temperature' => $temperature,
                'max_tokens' => $max_tokens,
            ]);
            
            return $response['content'] ?? __('پاسخی دریافت نشد.', 'ds-chat');
            
        } catch (Exception $e) {
            error_log('DS_AI_Orchestrator Error: ' . $e->getMessage());
            return __('متأسفانه در ارتباط با سرور هوش مصنوعی مشکلی پیش آمده است.', 'ds-chat');
        }
    }
    
    /**
     * Get provider instance
     *
     * @param string $provider_name
     * @return DS_AI_Provider_Interface|null
     */
    public function get_provider(string $provider_name): ?DS_AI_Provider_Interface {
        return $this->providers[$provider_name] ?? null;
    }
    
    /**
     * Get all providers
     *
     * @return array<string, DS_AI_Provider_Interface>
     */
    public function get_all_providers() {
        return $this->providers;
    }
    
    /**
     * Set default provider
     *
     * @param string $provider_name
     * @return void
     */
    public function set_default_provider(string $provider_name): void {
        if (isset($this->providers[$provider_name])) {
            $this->default_provider = $provider_name;
        }
    }
}