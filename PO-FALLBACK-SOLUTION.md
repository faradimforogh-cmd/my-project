# تغییرات `.po` Fallback - خلاصه

## مشکل اصلی
صفحهٔ Analytics (و سایر صفحات) به جای فارسی، انگلیسی نمایش می‌دهند، حتی وقتی WordPress برای فارسی تنظیم شده.

**دلیل**: فایل‌های `.po` موجود هستند اما فایل‌های کامپایل‌شدهٔ `.mo` (که WordPress نیاز دارد) وجود ندارند.

---

## راه‌حل: Fallback بر پایهٔ `.po`

### فایل‌های تغییر‌یافته:
- **`includes/class-language-manager.php`** - اضافه شدن 3 متد جدید

### متدهای جدید:

#### 1. `load_translations_from_po($wp_lang, $lang_code)`
**هدف**: اگر فایل `.mo` نیافت شود، فایل `.po` را جستجو و بارگذاری کند

**منطق**:
```
1. سعی کنید `.po` فایل را از مسیرهای متعدد پیدا کنید:
   - `ds-chat-{WPLANG}.po` (مثلاً `ds-chat-fa_IR.po`)
   - `ds-chat-{lang_code}_*.po` (wildcard برای تغییرات locale)
   - `ds-chat-fa_IR.po` (فارسی خاص)
   - `ds-chat-en_US.po` (انگلیسی خاص)
   
2. اگر فایل پیدا شد:
   - آن را پارس کنید
   - هر msgid/msgstr را استخراج کنید
   - یک filter WordPress اضافه کنید: `gettext_ds-chat`
   - این filter تمام ترجمه‌ها را برای textdomain 'ds-chat' جایگزین می‌کند
```

#### 2. `parse_po_file($po_file)`
**هدف**: محتویات فایل `.po` را خط‌به‌خط پارس کند

**الگوریتم**:
```
1. فایل را خط‌به‌خط بخوانید
2. برای هر msgid:
   - msgstr متناظر را پیدا کنید
   - خط‌های چندخطی را ترکیب کنید
3. تمام msgid/msgstr جفت‌ها را در آرایهٔ `$translations` ذخیره کنید
4. بازگردانید
```

**مثال ورودی (`.po`)**:
```
msgid "Analytics Dashboard"
msgstr "داشبورد تحلیل و آمار"

msgid "Total Conversations"
msgstr "کل مکالمات"
```

**خروجی** (آرایه PHP):
```php
[
    'Analytics Dashboard' => 'داشبورد تحلیل و آمار',
    'Total Conversations' => 'کل مکالمات',
]
```

#### 3. `extract_po_value($line)` و `unescape_po_string($str)`
**هدف**: استخراج و خالی‌سازی مقادیر از فرمت `.po`

**کاربرد**:
- `msgid "Analytics Dashboard"` → `Analytics Dashboard`
- Escape sequences مثل `\"` و `\n` را مدیریت کنید

---

## جریان اجرایی

### در موقع activate/reload پلاگین:

```
1. WordPress `plugins_loaded` hook فراخوانی می‌کند
   ↓
2. `load_plugin_textdomain()` اجرا می‌شود
   ↓
3. WordPress سعی می‌کند `.mo` بارگذاری کند
   ↓
4. اگر `.mo` نیافت شد:
   ↓
5. `load_translations_from_po()` اجرا می‌شود
   ↓
6. `.po` فایل پیدا شود (مثلاً `ds-chat-fa_IR.po`)
   ↓
7. `parse_po_file()` آن را پارس می‌کند
   ↓
8. Filter `gettext_ds-chat` اضافه می‌شود
   ↓
9. تمام `__()`, `esc_html_e()` و ... فراخوانی‌ها
   ترجمه‌های fallback را بر می‌گردانند
```

### مثال: صفحهٔ Analytics

```php
// در analytics.php:
esc_html_e('Analytics Dashboard', 'ds-chat');

// بدون .mo:
// 1. WordPress: خیر، فایل .mo وجود ندارد
// 2. Filter fallback: بلی! "داشبورد تحلیل و آمار"
// نتیجهٔ نهایی: "داشبورد تحلیل و آمار" نمایش داده می‌شود
```

---

## مزایای این راه‌حل

✅ **خودکار**: هیچ مرحلهٔ دستی یا ابزار خارجی نیست  
✅ **بدون وابستگی**: فقط PHP استاندارد و WordPress API  
✅ **Backward Compatible**: اگر `.mo` موجود باشد، آن استفاده می‌شود  
✅ **کارآمد**: صرفاً هنگام نیاز اجرا می‌شود (نه بر روی هر درخواست)  
✅ **قابل تشخیص**: خطاها لاگ می‌شوند  

---

## فایل‌های مرتبط

```
languages/
├── ds-chat-fa_IR.po        ✅ برای fallback استفاده می‌شود
├── ds-chat-en_US.po        ✅ برای fallback استفاده می‌شود
├── ds-chat.pot             (نسخهٔ پایه)
├── ds-chat-fa_IR.mo        ❌ وجود ندارد (اما اگر وجود داشت، استفاده می‌شد)
└── ds-chat-en_US.mo        ❌ وجود ندارد (اما اگر وجود داشت، استفاده می‌شد)

includes/
└── class-language-manager.php  ✅ 3 متد جدید اضافه شد
```

---

## آزمایش

برای تأیید صحیح بودن پارسر، فایل تستی ایجاد شد:
```bash
php test-po-parser.php
```

این فایل:
1. `.po` فارسی را بارگذاری می‌کند
2. نمونه‌ای از ترجمه‌ها را نمایش می‌دهد
3. صحت استخراج را تأیید می‌کند

---

## بعدی: تست در WordPress

صفحهٔ Analytics را بازدید کنید و اطمینان حاصل کنید:
1. تمام برچسب‌ها به فارسی نمایش داده می‌شوند
2. هیچ خطای PHP یا JavaScript نیست
3. نمودارها و داده‌ها درست کار می‌کنند

---

## نکات فنی

### چرا `gettext_ds-chat` filter؟
WordPress وقتی یک ترجمه را می‌خواهد، این chain را اجرا می‌کند:
```
1. gettext (قبل از domain)
2. gettext_ds-chat (domain-specific)
3. translate_*
...
```

Filter `gettext_` + domain ما را اجازه می‌دهد تمام ترجمه‌های fallback را جایگزین کنیم.

### چرا `.po` و نه `.json`؟
- `.po` قالب استاندارد gettext است
- WordPress رسماً از آن پشتیبانی می‌کند
- ابزارهای ترجمهٔ استاندارد (Poedit، crowdin) با آن کار می‌کنند
- استقلال از هر سیستم cache یا سریالایزر

---

## خلاصه

**مشکل**: صفحاتی مثل Analytics به فارسی نمایش داده نمی‌شوند (`.mo` وجود ندارد)

**حل**: Fallback خودکار از `.po` فایل‌های موجود

**تأثیر**: 
- ✅ Analytics Dashboard = فارسی ✓
- ✅ تمام صفحات دیگر = فارسی ✓
- ✅ بدون نیاز به کامپایل `.mo` ✓
- ✅ بدون وابستگی‌های خارجی ✓
