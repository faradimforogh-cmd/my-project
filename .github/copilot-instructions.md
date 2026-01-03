# Copilot / AI Agent Instructions — DeepSeek AI Chat (v4.2.2)

**Purpose**: Quick, actionable orientation for AI coding assistants to be immediately productive editing this Persian-language AI WordPress plugin with multi-provider support (DeepSeek, OpenAI, Claude, Gemini).

## 🏗️ Architecture Overview

### Plugin Boot Sequence
1. `deepseek-chat-plugin.php` — defines constants (`DS_CHAT_VERSION`, paths) and hooks `plugins_loaded`
2. `includes/core/class-plugin-core.php` — singleton `DS_Plugin_Core` loads all dependencies via `require_include_file()`
3. Defensive loading: uses `class_exists()` checks; missing files log errors via `DS_Error_Handler` (fallback: `error_log()`)

### Core Components

| Component | Path | Purpose |
|-----------|------|---------|
| **Settings** | `includes/core/class-settings.php` | Reads API keys from `wp-config.php` constants or database; sanitizes input |
| **Database** | `includes/core/class-database.php` | Prepared statements, table creation; supports external MySQL |
| **AI Orchestrator** | `includes/class-ai-orchestrator.php` | Discovers providers (if class exists), routes `get_response()` to active provider |
| **Providers** | `includes/providers/class-*-provider.php` | Implement `DS_AI_Provider_Interface`; each exposes `get_available_models()`, `supports_streaming()` |
| **Managers** | `includes/class-*-manager.php` | Agent, Knowledge, Conversation, Analytics — all use prepared statements |
| **REST/AJAX** | `includes/class-rest-controller.php`, `includes/class-ajax-handler.php` | Endpoints registered on load; nonce verified; rate-limited |

## 🔧 Key Patterns & Clean Code Standards

### Logging Strategy
**Unified approach (post-January 2025)**: Use `DS_Logger` (defined in `includes/class-logger.php`) for all logging:
```php
DS_Logger::error('Message', ['component' => 'provider_name']);
DS_Logger::debug('Debug info', ['context' => '...']);
```
Migration from older `error_log()` and `DS_Error_Handler` is ongoing; follow existing patterns in the file you're editing.

### Security Patterns
- **Input**: Always `sanitize_text_field()`, `sanitize_textarea_field()`, or `intval()` before DB queries
- **SQL**: Use `$wpdb->prepare()` with `%s`, `%d`, `%f` placeholders (never `%i`)
- **AJAX**: Verify nonce with `check_ajax_referer('ds-chat-nonce')` 
- **File uploads**: Only `.pdf`, `.docx`, `.xlsx`, `.txt`; MIME validation; stored outside web root
- **API keys**: **Never** commit to repo; read from `wp-config.php` constants only (e.g., `DS_CHAT_OPENAI_API_KEY`)

### Provider Implementation
Example minimal provider:
```php
class DS_MyProvider implements DS_AI_Provider_Interface {
    public function get_available_models() { return ['my-model' => 'My Model']; }
    public function supports_streaming() { return false; }
    public function get_response($prompt, $model, $system_prompt = '') {
        $response = wp_remote_post($this->api_url, [
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $this->get_api_key()],
            'body' => wp_json_encode(['prompt' => $prompt, 'model' => $model])
        ]);
        return ['content' => $body['response'], 'model' => $model, 'usage' => []];
    }
    private function get_api_key() { return DS_Settings::get_api_key('myprovider'); }
}
```
Register in `class-settings.php` and it auto-registers if class exists.

### Defensive Loading Pattern
Used throughout `class-plugin-core.php`:
```php
if ($this->require_include_file('class-my-manager.php') && class_exists('DS_My_Manager')) {
    $this->my_manager = new DS_My_Manager();
}
```

### Frontend / Admin Integration
- **Localization**: `wp_localize_script()` in `enqueue_admin_assets()` and `enqueue_frontend_assets()` provides `restUrl` (`ds-chat/v1/`) and `nonce`
- **Admin pages**: Live in `admin/pages/`; loaded via `include_admin_page()` in core class
- **UI framework**: Select2 loaded from CDN (avoid changing version unless testing)
- **Data contract**: `get_ai_models_for_js()` must return consistent shape for admin JS

## 📊 Clean Code Status (January 2025)

✅ **Passing**: PHPStan analysis, PHPCS (WordPress Coding Standards), SQL injection checks  
✅ **Fixed**: Cache-busting bug (was using `time()` on every load; now uses `DS_CHAT_VERSION`)  
✅ **Logging**: Unified via `DS_Logger`; defensive error handling throughout  
✅ **Tests**: Unit tests for OpenAI provider, Orchestrator, Security Helper (see `tests/test-*.php`)  
✅ **Security**: Prepared statements, input sanitization, nonce verification, rate limiting, API key protection  

**Run checks locally**:
```bash
composer lint          # phpstan + phpcs
composer test          # phpunit
composer phpcbf        # auto-fix code style
```

## 🧪 Testing Strategy

**PHPUnit setup**:
```bash
# From repo root:
composer install
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
vendor/bin/phpunit                              # run all tests
vendor/bin/phpunit tests/test-openai-provider.php  # run one file
vendor/bin/phpunit --coverage-html coverage/   # generate coverage report
```

**Test organization**:
- `tests/bootstrap.php` — loads WordPress, plugin, and test harnesses
- `tests/test-*.php` — unit & integration tests (mock `wp_remote_post()` for providers)
- Coverage expected for critical paths: providers, managers, security helpers

## 📝 Localization (i18n)

- **Text domain**: `ds-chat`
- **Language files**: `languages/` (Persian translations included)
- **Function**: Use `__('string', 'ds-chat')` for all user-facing text
- **Preserve**: All existing i18n when refactoring

## ⚙️ Development Workflow

### Adding a Provider
1. Create `includes/providers/class-myprovider-provider.php` implementing `DS_AI_Provider_Interface`
2. Add API key constant check in `class-settings.php` (e.g., `DS_CHAT_MYPROVIDER_API_KEY`)
3. Provider auto-registers if class exists; no orchestrator changes needed

### Adding REST Endpoint
1. Edit `includes/class-rest-controller.php` → `register_routes()`
2. Verify permission callback and nonce for security
3. Return JSON with `wp_json_encode()`

### Adding AJAX Handler
1. Edit `includes/class-ajax-handler.php` → `register_handlers()`
2. Delegate to `includes/ajax/class-*-ajax-handler.php`
3. Always `check_ajax_referer('ds-chat-nonce')` first

### Database Queries
- Use `$wpdb->prepare()` with typed placeholders (`%s`, `%d`, `%f`)
- Escape table/column names with `esc_sql()`
- Initialize tables in manager constructor or `create_table()` method (see `DS_Analytics_Manager`)

## ⚠️ Important Notes for Agents

1. **Mixed namespacing**: Code uses both PSR-4 (`DeepSeekChat\\`) and legacy `DS_` prefix; prefer minimal, compatible edits
2. **Startup order matters**: `class-plugin-core.php` loads helpers → providers → managers → orchestrator; changes here cascade
3. **Defensive coding**: Every `require_include_file()` and `class_exists()` check prevents fatal errors in production
4. **Persian-first audience**: Comments, documentation, and error messages may be in Persian; maintain this convention
5. **Testing required**: Before committing, run `composer lint && composer test` to catch issues early
6. **Configuration-driven**: Plugin behavior is highly configurable via WordPress admin; check `admin/pages/settings.php` for current toggles

## 📚 Files to Inspect First

- [deepseek-chat-plugin.php](deepseek-chat-plugin.php) — bootstrap and constants
- [includes/core/class-plugin-core.php](includes/core/class-plugin-core.php) — dependency graph and initialization
- [includes/class-ai-orchestrator.php](includes/class-ai-orchestrator.php) — provider routing
- [includes/providers/class-openai-provider.php](includes/providers/class-openai-provider.php) — provider pattern example
- [includes/core/class-settings.php](includes/core/class-settings.php) — API key and setting management
- [includes/class-security-helper.php](includes/class-security-helper.php) — sanitization utilities
- [tests/test-openai-provider.php](tests/test-openai-provider.php) — test patterns
- [CLEAN_CODE.md](CLEAN_CODE.md) — recent improvements and migration notes
- [SECURITY.md](SECURITY.md) — security patterns and data handling
