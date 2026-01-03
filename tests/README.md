# 🧪 DeepSeek Chat Plugin - Testing Guide

## 📋 Overview

این پوشه شامل Unit Tests برای پلاگین DeepSeek Chat است. تست‌ها با استفاده از PHPUnit و WordPress Test Suite نوشته شده‌اند.

---

## 🚀 نصب و راه‌اندازی

### پیش‌نیازها

1. **PHP 7.4+**
2. **Composer**
3. **MySQL/MariaDB**
4. **WordPress Test Suite**

### مراحل نصب

#### 1. نصب Composer Dependencies

```bash
composer install
```

#### 2. نصب WordPress Test Suite

```bash
# از ریشه پروژه اجرا کنید
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

**پارامترها:**
- `wordpress_test`: نام دیتابیس تست (می‌تواند هر نامی باشد)
- `root`: نام کاربری MySQL
- `''`: رمز عبور MySQL (خالی یا رمز واقعی)
- `localhost`: هاست MySQL
- `latest`: نسخه WordPress (یا `5.9`, `6.0`, و غیره)

#### 3. تنظیم Environment Variables (اختیاری)

```bash
export WP_TESTS_DIR=/tmp/wordpress-tests-lib
export WP_CORE_DIR=/tmp/wordpress/
```

---

## 🧪 اجرای تست‌ها

### اجرای تمام تست‌ها

```bash
vendor/bin/phpunit
```

### اجرای یک تست خاص

```bash
vendor/bin/phpunit tests/test-security-helper.php
```

### اجرای یک متد تست خاص

```bash
vendor/bin/phpunit --filter test_validate_phone
```

### اجرای با Code Coverage

```bash
vendor/bin/phpunit --coverage-html coverage/
```

سپس فایل `coverage/index.html` را در مرورگر باز کنید.

### اجرای با خروجی Verbose

```bash
vendor/bin/phpunit --verbose
```

---

## 📁 ساختار فایل‌ها

```
tests/
├── README.md                    # این فایل
├── bootstrap.php                # Bootstrap برای PHPUnit
└── test-security-helper.php     # تست‌های DS_Security_Helper
```

---

## ✅ تست‌های موجود

### `test-security-helper.php`

تست‌های کامل برای کلاس `DS_Security_Helper`:

| Test Method | توضیحات |
|------------|---------|
| `test_validate_phone()` | اعتبارسنجی شماره تلفن ایرانی |
| `test_validate_email()` | اعتبارسنجی ایمیل |
| `test_sanitize_text()` | پاکسازی متن (XSS) |
| `test_validate_id()` | اعتبارسنجی ID |
| `test_is_private_ip()` | تشخیص IP خصوصی |
| `test_generate_token()` | تولید توکن امن |
| `test_sanitize_array()` | پاکسازی آرایه |
| `test_sanitize_json()` | پاکسازی JSON |
| `test_is_url_safe()` | بررسی امنیت URL |
| `test_check_rate_limit()` | محدودیت نرخ درخواست |

**تعداد کل:** 12 Test Case

---

## 📊 Code Coverage

### وضعیت فعلی

| Component | Coverage | Status |
|-----------|----------|--------|
| DS_Security_Helper | ~60% | ✅ خوب |
| DS_Error_Handler | 0% | ⚠️ نیاز به تست |
| DS_Agent | 0% | ⚠️ نیاز به تست |
| AJAX Handlers | 0% | ⚠️ نیاز به تست |

### هدف

- **کوتاه‌مدت:** 70% coverage
- **میان‌مدت:** 80% coverage
- **بلندمدت:** 90%+ coverage

---

## 🔧 نوشتن تست جدید

### ساختار پایه

```php
<?php
/**
 * Test Class Description
 */
class Test_My_Class extends WP_UnitTestCase {

    /**
     * Setup before each test
     */
    public function setUp(): void {
        parent::setUp();
        // کد راه‌اندازی
    }

    /**
     * Teardown after each test
     */
    public function tearDown(): void {
        // کد پاک‌سازی
        parent::tearDown();
    }

    /**
     * Test method description
     */
    public function test_my_method() {
        // Arrange
        $input = 'test';

        // Act
        $result = my_function($input);

        // Assert
        $this->assertEquals('expected', $result);
    }
}
```

### Assertions رایج

```php
// برابری
$this->assertEquals($expected, $actual);
$this->assertNotEquals($expected, $actual);

// نوع داده
$this->assertIsArray($value);
$this->assertIsString($value);
$this->assertIsBool($value);
$this->assertIsInt($value);

// صحت/غلط
$this->assertTrue($condition);
$this->assertFalse($condition);

// Null
$this->assertNull($value);
$this->assertNotNull($value);

// شامل بودن
$this->assertStringContainsString('needle', 'haystack');
$this->assertStringNotContainsString('needle', 'haystack');

// Regex
$this->assertMatchesRegularExpression('/pattern/', $string);

// Exception
$this->expectException(Exception::class);
$this->expectExceptionMessage('error message');
```

---

## 🐛 رفع مشکلات رایج

### خطا: "Could not find WordPress test suite"

**راه‌حل:**
```bash
# مسیر را به صورت دستی تنظیم کنید
export WP_TESTS_DIR=/path/to/wordpress-tests-lib
```

### خطا: "Database connection failed"

**راه‌حل:**
1. مطمئن شوید MySQL در حال اجراست
2. اطلاعات دیتابیس را چک کنید
3. دیتابیس تست را دوباره ایجاد کنید:
```bash
mysql -u root -p -e "DROP DATABASE IF EXISTS wordpress_test; CREATE DATABASE wordpress_test;"
```

### خطا: "Class not found"

**راه‌حل:**
- مطمئن شوید `bootstrap.php` پلاگین را لود می‌کند
- مسیر فایل‌ها را چک کنید

### تست‌ها خیلی کند هستند

**راه‌حل:**
- از دیتابیس in-memory استفاده کنید (SQLite)
- تست‌های سنگین را در گروه جداگانه قرار دهید
- از Mock Objects استفاده کنید

---

## 📝 Best Practices

### 1. تست‌های مستقل
هر تست باید مستقل از دیگر تست‌ها باشد:

```php
public function test_example() {
    // ✅ خوب: ایجاد داده‌های تست در خود تست
    $user = $this->factory->user->create();
    
    // ❌ بد: وابستگی به تست دیگر
    // global $test_user;
}
```

### 2. نام‌گذاری واضح
نام تست باید رفتار مورد انتظار را توصیف کند:

```php
// ✅ خوب
public function test_validate_phone_returns_false_for_invalid_format()

// ❌ بد
public function test_phone()
```

### 3. Arrange-Act-Assert Pattern
```php
public function test_example() {
    // Arrange: آماده‌سازی
    $input = 'test';
    
    // Act: اجرا
    $result = my_function($input);
    
    // Assert: بررسی
    $this->assertEquals('expected', $result);
}
```

### 4. استفاده از Data Providers
برای تست چندین حالت:

```php
/**
 * @dataProvider phone_provider
 */
public function test_validate_phone($input, $expected) {
    $result = DS_Security_Helper::validate_phone($input);
    $this->assertEquals($expected, $result);
}

public function phone_provider() {
    return [
        ['09123456789', '09123456789'],
        ['invalid', false],
        ['08123456789', false],
    ];
}
```

### 5. Mock External Dependencies
```php
public function test_api_call() {
    // Mock HTTP request
    $mock = $this->getMockBuilder(DS_API_Manager::class)
                 ->setMethods(['make_request'])
                 ->getMock();
    
    $mock->expects($this->once())
         ->method('make_request')
         ->willReturn(['success' => true]);
}
```

---

## 🚀 CI/CD Integration

### GitHub Actions

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    steps:
    - uses: actions/checkout@v2
    
    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '7.4'
    
    - name: Install dependencies
      run: composer install
    
    - name: Install WP Tests
      run: bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
    
    - name: Run tests
      run: vendor/bin/phpunit
```

---

## 📚 منابع مفید

### مستندات
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [WordPress Plugin Testing](https://make.wordpress.org/cli/handbook/plugin-unit-tests/)
- [WP_UnitTestCase Reference](https://developer.wordpress.org/reference/classes/wp_unittestcase/)

### مقالات
- [Writing Tests for WordPress Plugins](https://pippinsplugins.com/unit-tests-wordpress-plugins-introduction/)
- [Test-Driven Development in WordPress](https://carlalexander.ca/introduction-wordpress-unit-testing/)

### ابزارها
- [PHPUnit](https://phpunit.de/)
- [Mockery](http://docs.mockery.io/)
- [Brain Monkey](https://brain-wp.github.io/BrainMonkey/)

---

## 🤝 مشارکت

برای افزودن تست‌های جدید:

1. تست خود را در پوشه `tests/` ایجاد کنید
2. از نام‌گذاری `test-*.php` استفاده کنید
3. کلاس را از `WP_UnitTestCase` extend کنید
4. تست‌ها را اجرا کنید: `vendor/bin/phpunit`
5. Coverage را چک کنید: `vendor/bin/phpunit --coverage-html coverage/`

---

## 📞 پشتیبانی

برای سوالات یا مشکلات:
- 📧 Email: dev@yourcompany.com
- 🐛 Issues: [GitHub Issues](https://github.com/yourcompany/deepseek-chat/issues)

---

**نسخه:** 4.5.0  
**آخرین به‌روزرسانی:** دسامبر 2024  
**وضعیت:** ✅ فعال

