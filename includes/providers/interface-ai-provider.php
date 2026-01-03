<?php
/**
 * AI Provider Interface
 * Defines the contract for all AI provider classes.
 *
 * @package DeepSeek_Chat
 * @since 4.0.0
 */

if (!defined('ABSPATH')) exit;

interface DS_AI_Provider_Interface {

    /**
     * Send request to AI provider.
     *
     * @param array $messages Conversation messages in a standard format (e.g., [['role'=>'user', 'content'=>'...'], ...]).
     * @param array $options Additional options like 'model', 'temperature', 'max_tokens'.
     * @return array Response array containing at least 'content', often 'model' and 'usage' too.
     * @throws Exception On failure (connection, API error, invalid response).
     */
    public function send_request($messages, $options = []);

    /**
     * Validate the configured API key for this provider.
     *
     * @return bool True if the key seems valid, false otherwise.
     * @throws Exception Can throw exception if key is missing or on connection failure during test.
     */
    public function validate_api_key();

    /**
     * Get the display name of the provider.
     *
     * @return string Provider's name (e.g., 'DeepSeek', 'OpenAI').
     */
    public function get_provider_name();

    /**
     * Get a list of available models for this provider.
     *
     * @return array Associative array ['model_key' => 'Model Display Name'].
     */
    public function get_available_models();

    /**
     * Check if the provider supports streaming responses.
     *
     * @return bool True if streaming is supported, false otherwise.
     */
    public function supports_streaming();
}