# Security & Privacy Policy

## 🔒 Security Overview

DeepSeek AI Chat is built with security and privacy as core principles. This document outlines security measures, data handling practices, and best practices for deployment.

---

## 🛡️ Security Features

### 1. **API Key Protection**
- API keys are **never stored in the database** or code
- All API keys are read from `wp-config.php` using PHP constants:
  - `DS_CHAT_DEEPSEEK_API_KEY`
  - `DS_CHAT_OPENAI_API_KEY`
  - `DS_CHAT_ANTHROPIC_API_KEY`
  - `DS_CHAT_GOOGLE_API_KEY`
- API keys are transmitted over **HTTPS only**
- Keys are passed via **HTTP headers** (not URL query strings) to prevent logging

### 2. **Input Validation & Sanitization**
- All user inputs are validated and sanitized using WordPress security functions:
  - `sanitize_text_field()` - removes HTML, scripts
  - `sanitize_textarea_field()` - sanitizes multiline text
  - `check_ajax_referer()` - verifies nonce tokens on AJAX requests
  - `wp_verify_nonce()` - for form submissions
  - `intval()` - casting numeric inputs

### 3. **SQL Injection Prevention**
- **WPDB**: Uses prepared statements with `$wpdb->prepare()` and typed placeholders
- **MySQLi**: Uses prepared statements with `bind_param()`
- All table/column names are escaped with `esc_sql()`

### 4. **Rate Limiting**
- Frontend: Rate limits on lead submission and chat messages (configurable)
- REST API: Rate limits per IP address using WordPress transients
- AJAX: Rate limiting for API test requests

### 5. **Authentication & Authorization**
- Admin functions require `current_user_can('manage_options')`
- Nonce verification for all admin AJAX requests
- REST endpoints with permission callbacks

### 6. **File Upload Protection**
- Allowed file types: PDF, DOCX, XLSX, TXT only
- MIME type validation
- Files stored **outside web root** (`/wp-content/uploads/ds-chat-archives/`)
- Directory protection with `.htaccess` (blocks direct execution)

### 7. **XSS Prevention**
- Output escaping: `esc_html()`, `esc_attr()`, `wp_kses_post()`
- JSON encoding for API responses
- Content Security Policy (CSP) headers recommended

---

## 📊 Data Storage & Privacy

### What Data is Stored?

The plugin stores the following information in the database:

1. **Lead Information**
   - Name, Phone Number (Iranian format: 09XXXXXXXXX)
   - Status (active/inactive)
   - Created/Updated timestamps

2. **Conversations & Messages**
   - Full chat history (user messages + AI responses)
   - Lead ID and Agent ID
   - Conversation status and timestamps
   - Human takeover status

3. **Analytics** (optional)
   - Message count per lead
   - AI provider used
   - Average response time
   - Event type and timestamp

4. **Knowledge Base Files**
   - File name, type, size
   - File content (stored on disk)
   - Group assignment
   - Upload timestamp

### Data Retention

- **Default**: Data is retained indefinitely
- **Recommended**: Implement a retention policy based on your business needs and legal requirements

### GDPR/Privacy Compliance

To support **right to deletion (GDPR)**, the plugin provides:

1. **Delete All Data for a Lead**
   - Admin Dashboard → Conversations → Delete lead
   - Deletes: Lead record, all messages, conversation history

2. **Manual Export**
   - Admin can view conversation history on the Conversations page
   - Export conversation as PDF/text for records

### Best Practices

- **Enable WP backups** to recover data if needed
- **Set a retention policy** (e.g., delete conversations older than 12 months)
- **Notify users** that conversations are recorded and stored
- **Encrypt database** if handling sensitive data
- **Use HTTPS everywhere** (WordPress + plugin)

---

## 🔐 Debug Mode

The plugin respects the WordPress debug constant:

```php
define('WP_DEBUG', false);  // Turn on only in development
define('DS_CHAT_DEBUG', false); // Plugin-specific debug
```

### What's Logged in Debug Mode?

- API response bodies (first 500 characters)
- Database errors
- Class loading issues
- Performance metrics

**Warning**: In debug mode, logs may contain user messages or API responses. Keep this **disabled in production**.

### Accessing Logs

Logs are written to `wp-content/debug.log` (if `WP_DEBUG_LOG` is enabled).

---

## 🌐 External API Connections

The plugin communicates with external AI services:

### Providers Supported:
1. **DeepSeek** (deepseek.com)
2. **OpenAI** (openai.com)
3. **Anthropic Claude** (anthropic.com)
4. **Google Gemini** (google.com)

### Data Sent to APIs:
- User messages
- Conversation history (last 10 messages)
- System prompts

### Data NOT Sent:
- User IP address
- User personal information (name/phone sent separately only on lead submission)
- WordPress admin credentials

### API Security:
- HTTPS/TLS 1.2+ enforced
- API keys in Authorization headers (not query strings)
- SSL verification enabled by default
- Request timeout: 90 seconds

---

## 🚨 Vulnerability Disclosure

If you discover a security vulnerability, **please report it responsibly**:

1. **Do NOT** create a public GitHub issue
2. Email: `security@[your-domain].com`
3. Include:
   - Description of vulnerability
   - Steps to reproduce
   - Potential impact
   - Suggested fix (if you have one)

We aim to respond within 48 hours and patch within 7 days.

---

## 📋 Audit Checklist

- [ ] API keys stored in `wp-config.php`, not in database
- [ ] HTTPS enabled on all pages
- [ ] WP_DEBUG and DS_CHAT_DEBUG disabled in production
- [ ] Database regularly backed up
- [ ] File upload limits configured in admin panel
- [ ] Rate limiting adjusted for expected traffic
- [ ] Admin users have strong passwords
- [ ] Two-factor authentication enabled for admins
- [ ] Database encryption enabled (for sensitive data)
- [ ] Privacy policy updated with data handling practices

---

## 📖 Additional Resources

- [WordPress Security Guide](https://wordpress.org/support/article/hardening-wordpress/)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [Data Protection (GDPR)](https://gdpr-info.eu/)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)

---

**Last Updated**: December 29, 2025
**Plugin Version**: 4.5.0+
