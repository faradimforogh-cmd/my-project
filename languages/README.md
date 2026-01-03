# ترجمه‌های DeepSeek AI Chat

## نمای کلی

پوشه `languages/` شامل تمام فایل‌های ترجمه برای DeepSeek AI Chat است.

### فایل‌های موجود

- **ds-chat.pot** — Template اصلی (source strings)
- **ds-chat-en_US.po** — ترجمه انگلیسی
- **ds-chat-fa_IR.po** — ترجمه فارسی
- **ds-chat-en_US.mo** — Binary file ترجمه انگلیسی (تولید شده)
- **ds-chat-fa_IR.mo** — Binary file ترجمه فارسی (تولید شده)

## نحوه کار ترجمه‌ها

### تشخیص خودکار زبان

افزونه **خودکار** از زبان وردپرس استفاده می‌کند:

```
اگر وردپرس = انگلیسی (en_US) → افزونه = انگلیسی
اگر وردپرس = فارسی (fa_IR) → افزونه = فارسی
```

### فرآیند ترجمه

1. **PO File** — فایل ترجمه قابل ویرایش (متن ساده)
2. **MO File** — فایل باینری برای وردپرس

## اضافه کردن ترجمه جدید

### مرحله 1: ویرایش PO File

```po
#: admin/pages/analytics.php:21
msgid "Analytics Dashboard"
msgstr "داشبورد تحلیل و آمار"
```

- `msgid` = متن انگلیسی (اصلی)
- `msgstr` = ترجمه

### مرحله 2: تولید MO File

**روش 1: استفاده از Poedit**
- فایل PO را در Poedit باز کنید
- Save کنید (خودکار MO تولید می‌شود)

**روش 2: استفاده از Command Line**

```bash
# Windows
# ابتدا gettext را نصب کنید

# macOS
brew install gettext
msgfmt -o languages/ds-chat-fa_IR.mo languages/ds-chat-fa_IR.po

# Linux
msgfmt -o languages/ds-chat-fa_IR.mo languages/ds-chat-fa_IR.po
```

**روش 3: استفاده از PHP Script**

```bash
php compile-translations.php
```

## ترجمه‌های جدیدی که اضافه شدند

### Analytics Dashboard

- "Analytics Dashboard" → "داشبورد تحلیل و آمار"
- "Total Conversations" → "کل مکالمات"
- "Total Messages" → "کل پیام‌ها"
- "Total Leads" → "کل مخاطبین"
- "Conversion Rate" → "نرخ تبدیل"
- "Average Duration" → "مدت‌زمان متوسط"
- "Message Trends" → "روند پیام‌ها"
- "Language Distribution" → "توزیع زبان‌ها"

## فیچرهای تازه

✅ **خودکار شناسایی زبان** — از WPLANG وردپرس استفاده می‌کند  
✅ **دعم انگلیسی و فارسی** — هر دو زبان کامل پشتیبانی می‌شوند  
✅ **Analytics ترجمه‌شده** — تمام عناصر Analytics به فارسی ترجمه شده‌اند  
✅ **نیازی به تنظیمات نیست** — خودکار کار می‌کند

## تست کردن

### در وردپرس انگلیسی (en_US)

1. وردپرس را به انگلیسی تنظیم کنید
2. افزونه را فعال کنید
3. تمام متون به انگلیسی باید نمایش داده شود

### در وردپرس فارسی (fa_IR)

1. وردپرس را به فارسی تنظیم کنید
2. افزونه را فعال کنید
3. تمام متون به فارسی باید نمایش داده شود

## نیاز به کمک؟

اگر می‌خواهید ترجمه‌های بیشتری اضافه کنید:

1. فایل PO مورد نظر را باز کنید
2. ترجمه‌ها را اضافه کنید
3. MO file را تولید کنید
4. تست کنید

## فایل‌های مرتبط

- `includes/class-language-manager.php` — مدیریت زبان‌ها
- `deepseek-chat-plugin.php` — بوت‌اپ افزونه
- `admin/pages/analytics.php` — صفحه Analytics
