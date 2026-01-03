# DeepSeek Chat - Clean Code Guide

## خلاصهٔ بهبودهای اعمال‌شده (January 2025)

این سند نتایج بررسی و بهبودهای کد انجام‌شده برای رفع مسائل و بهتر شدن کیفیت را خلاصه می‌کند.

---

## ✅ بهبودهای انجام‌شده

### 1. **حذف Cache-Busting Bug** (فوری)
**فایل**: [includes/core/class-plugin-core.php](includes/core/class-plugin-core.php#L310)  
**مشکل**: استفادهٔ `time()` در cache-busting باعث می‌شد هر بار بی‌نهایت cache bypass شود.  
**راه‌حل**: تغییر به استفادهٔ فقط `DS_CHAT_VERSION` — cache-busting اکنون تنها هنگام업데이트نسخه اتفاق می‌افتد.

```php
// قبل:
$cache_version = DS_CHAT_VERSION . '.' . time();

// بعد:
wp_enqueue_style('ds-chat-style', $chat_css_url, [], DS_CHAT_VERSION);
```

---

### 2. **تست‌های Comprehensive برای OpenAI Provider** (متوسط)
**فایل**: [tests/test-openai-provider.php](tests/test-openai-provider.php)  
**محتوا**: 
- تست دریافت پاسخ معتبر با mock `wp_remote_post()`
- تست خطای بدون API Key
- تست خطای Rate Limit (429)
- تست خطای JSON نامعتبر
- تست model list و streaming support

**اجرا**:
```bash
vendor/bin/phpunit tests/test-openai-provider.php
```

---

### 3. **تست‌های Orchestrator** (متوسط)
**فایل**: [tests/test-ai-orchestrator.php](tests/test-ai-orchestrator.php)  
**محتوا**:
- تست initialize و provider registration
- تست get_all_providers و get_provider
- تست get_response با mock provider
- تست error handling برای provider نامعتبر

**اجرا**:
```bash
vendor/bin/phpunit tests/test-ai-orchestrator.php
```

---

### 4. **DS_Logger — کلاس مرکزی Logging** (متوسط)
**فایل**: [includes/class-logger.php](includes/class-logger.php)  
**هدف**: یکسان‌سازی تمام `error_log()` و `DS_Error_Handler` calls  
**استفادهٔ توصیه‌شده**:

```php
// اکنون، جای استفادهٔ:
if (class_exists('DS_Error_Handler')) {
    DS_Error_Handler::error('Message', ['component' => '...']);
} else {
    error_log('Message');
}

// از DS_Logger استفاده کنید:
DS_Logger::error('Message', ['component' => '...']);
```

**Methods موجود**:
```php
DS_Logger::debug($msg, $context)
DS_Logger::info($msg, $context)
DS_Logger::warning($msg, $context)
DS_Logger::error($msg, $context)
DS_Logger::critical($msg, $context)
```

**راهنما برای Migration**: جایگزینی موارد موجود یکی‌یکی طی بهبودهای آینده.

---

### 5. **GitHub Actions CI Workflow** (بهتر)
**فایل**: [.github/workflows/tests.yml](.github/workflows/tests.yml)  
**تحسینات**:
- اضافهٔ MySQL service برای تست‌های WP Database
- نصب WordPress Test Suite خودکار
- اجرایٔ PHPUnit, PHPStan, PHPCS روی هر push/PR
- Coverage report به Codecov
- Security check برای hardcoded keys

**محیطی که تست می‌شوند**:
- PHP 7.4, 8.0, 8.1, 8.2

**وضعیت**: فایل موجود بود و بهبود داده شد.

---

## 📊 وضعیت Code Quality

| جنبهٔ | وضعیت | یادداشت |
|--------|--------|---------|
| معماری | ✅ خوب | Provider pattern و Service Registry منطقی است |
| تست‌ها | ⚠️ بهتر | تست‌های جدید اضافه شدند، اما کوریج هنوز می‌تواند بالاتر باشد |
| Logging | 🔄 بهبود‌یافته | DS_Logger اضافه شد؛ migration در حال‌تدریج |
| Cache | ✅ ثابت | Bug cache-busting رفع شد |
| Security | ✅ خوب | HTTPS validation و capability checks حضور دارند |
| Code Style | ⚠️ مختلط | PSR-4 و DS_ prefix آمیخته؛ استاندار شدن در حال‌تدریج |

---

## 📋 بهبودهای توصیه‌شدهٔ آینده

### کوتاه‌مدت
1. **افزایش Test Coverage**
   - تست‌های REST endpoints (`class-rest-controller.php`)
   - تست‌های AJAX handlers (`class-ajax-handler.php`)
   - تست‌های Knowledge Manager

   ```bash
   vendor/bin/phpunit --coverage-html coverage/
   ```

2. **Migration به DS_Logger**
   - جایگزینی `error_log()` calls در کلاس‌های موجود
   - نمونهٔ شروع: `class-ai-orchestrator.php`

3. **استاندارد PHPCS**
   ```bash
   composer phpcs
   composer phpcbf  # auto-fix
   ```

### میان‌مدت
4. **Type Hints و Return Types**
   - اضافهٔ صریح type declaration برای methods
   - استفادهٔ `nullable` types جایی که مناسب است

5. **Documentation**
   - PHPDoc blocks برای public methods
   - نمونه: `includes/providers/class-openai-provider.php` خوب است

### بلندمدت
6. **Monolog Integration** (اختیاری)
   - جایگزینی DS_Logger با Monolog برای logging حرفه‌ای‌تر
   - File rotation و سطح‌های مختلف logging

---

## 🚀 Quick Reference: How to Use Improvements

### چگونه تست‌ها را اجرا کنید
```bash
# تمام تست‌ها
composer test

# تست خاص
vendor/bin/phpunit tests/test-openai-provider.php

# Coverage
vendor/bin/phpunit --coverage-html coverage/
```

### چگونه logging استفاده کنید
```php
// جدید (توصیه‌شده):
DS_Logger::error('Something went wrong', ['provider' => 'openai', 'code' => 401]);

// قدیم (هنوز کار می‌کند اما deprecated):
if (class_exists('DS_Error_Handler')) {
    DS_Error_Handler::error('Something went wrong');
} else {
    error_log('Something went wrong');
}
```

### چگونه CI را فعال کنید
- GitHub Actions خودکار روی هر push/PR فعال است
- نتایج در tab "Actions" ظاهر می‌شوند

---

## 📚 منابع

- [PHPUnit for WordPress](https://make.wordpress.org/cli/handbook/plugin-unit-tests/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [Clean Code by Robert C. Martin](https://www.oreilly.com/library/view/clean-code-a/9780136083238/)

---

**نسخه**: 4.2.2  
**تاریخ**: January 2, 2026  
**وضعیت**: ✅ نسخهٔ اول تکمیل شده
