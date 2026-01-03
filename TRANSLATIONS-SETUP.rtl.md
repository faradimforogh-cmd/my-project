# نحوه تولید MO Files برای افزونه DeepSeek AI Chat

## نیاز دارید به:

**Windows:**
- Poedit (https://poedit.net/)
- یا: wp-cli (Windows برای WordPress)

**macOS:**
```bash
brew install gettext
```

**Linux:**
```bash
sudo apt-get install gettext
```

## روش 1: استفاده از Poedit (آسان‌ترین)

1. Poedit را دانلود و نصب کنید
2. فایل `ds-chat-fa_IR.po` را باز کنید
3. Ctrl+S را فشار دهید (Save)
4. Poedit خودکار `ds-chat-fa_IR.mo` را می‌سازد

## روش 2: استفاده از Command Line

### Windows (با gettext):
```cmd
msgfmt -o "languages\ds-chat-fa_IR.mo" "languages\ds-chat-fa_IR.po"
msgfmt -o "languages\ds-chat-en_US.mo" "languages\ds-chat-en_US.po"
```

### macOS / Linux:
```bash
msgfmt -o languages/ds-chat-fa_IR.mo languages/ds-chat-fa_IR.po
msgfmt -o languages/ds-chat-en_US.mo languages/ds-chat-en_US.po
```

## روش 3: استفاده از Python

اگر Python نصب دارید:

```bash
# دانلود Babel
pip install babel

# تولید MO files
pybabel compile -f -i languages/ds-chat-fa_IR.po -o languages/ds-chat-fa_IR.mo
pybabel compile -f -i languages/ds-chat-en_US.po -o languages/ds-chat-en_US.mo
```

## روش 4: استفاده از WP-CLI (اگر WordPress نصب دارید)

```bash
wp i18n make-mo languages/
```

## تأیید کردن

بعد از تولید MO files، باید این فایل‌ها موجود باشند:

```
languages/
├── ds-chat.pot
├── ds-chat-en_US.po
├── ds-chat-en_US.mo     ✓ (جدید)
├── ds-chat-fa_IR.po
├── ds-chat-fa_IR.mo     ✓ (جدید)
└── README.md
```

## استفاده در وردپرس

بعد از تولید MO files:

1. افزونه را فعال کنید
2. زبان وردپرس را تغییر دهید:
   - **انگلیسی** → شامل en_US
   - **فارسی** → شامل fa_IR
3. صفحه Analytics را ببینید - باید ترجمه شده باشد!

## نکات مهم

⚠️ فایل‌های PO و MO باید **در یک پوشه** باشند  
⚠️ نام‌گذاری باید دقیق باشد (`ds-chat-fa_IR.mo`)  
⚠️ بعد از تغییر PO، حتماً MO را دوباره تولید کنید  
⚠️ کش وردپرس را پاک کنید اگر تغییرات نمایش داده نشد

## فایل‌های مرتبط

- `languages/ds-chat-fa_IR.po` — ترجمه فارسی (قابل ویرایش)
- `languages/ds-chat-en_US.po` — ترجمه انگلیسی (قابل ویرایش)
- `languages/README.md` — توضیحات کامل ترجمه‌ها
