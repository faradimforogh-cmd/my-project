# تعمیر منطق باز شدن ویجت‌ها - Lead Form و Chat

## مشکل اصلی
وقتی کاربر روی bubble (بادکنک چت) کلیک می‌کند، **هر دو** Lead Modal و Chat Widget **یک‌جا** باز می‌شوند.

**رفتار مطلوب**:
1. ✅ اگر کاربر جدید است → فقط **Lead Form** باز شود
2. ✅ بعد از submit فرم → **Lead Form** بسته شود و فقط **Chat Widget** باز شود
3. ✅ اگر کاربر قبلاً ثبت‌نام کرده → فقط **Chat Widget** باز شود

---

## تغییرات اعمال‌شده

### 1. فایل: `assets/js/chat-script.js`

#### متد `open()`
**قبل:**
```javascript
if (this.state.leadId) {
    this.elements.widget.css('display', 'flex');
    // ... focus on input
} else {
    this.elements.leadModal.css('display', 'flex');
    // ... focus on name field
}
// مشکل: هر دو CSS display داده می‌شود اما دو modal یک‌جا نمایش داده می‌شوند
```

**بعد:**
```javascript
if (this.state.leadId) {
    // مطمئن شوید Lead Modal کاملاً پنهان است
    this.elements.leadModal.css('display', 'none');
    // فقط Widget را باز کنید
    this.elements.widget.css('display', 'flex');
} else {
    // مطمئن شوید Widget کاملاً پنهان است
    this.elements.widget.css('display', 'none');
    // فقط Lead Modal را باز کنید
    this.elements.leadModal.css('display', 'flex');
}
```

**نکات:**
- اضافه شدن `css('display', 'none')` برای مخفی کردن یکی از آن‌ها
- این تضمین می‌کند که فقط یک modal در یک زمان نمایش داده می‌شود

#### متد `close()`
**بهبود:**
- اضافه شدن `css('display', 'none')` بعد از fadeOut
- اضافه شدن `removeClass('show')` برای تمیز کردن state

**نتیجه:**
- هر دو widget و modal کاملاً پنهان می‌شوند
- حالات مختلط قطع می‌شوند

#### متد `submitLead()` - داخل `.done()` callback

**قبل:**
```javascript
this.elements.leadModal.fadeOut(200, () => {
    this.elements.widget.css('display', 'flex');
    this.elements.input.focus();
});
```

**بعد:**
```javascript
this.elements.leadModal.fadeOut(200, () => {
    this.elements.leadModal.css('display', 'none');  // مطمئن شوید پنهان است
    this.elements.widget.css('display', 'flex');
    this.elements.widget.addClass('show');           // اطمینان از animation درست
    setTimeout(() => {
        this.elements.input.focus();
    }, 100);
});
```

**نکات:**
- بعد از fadeOut، `display: none` تنظیم می‌شود
- اضافه شدن `addClass('show')` برای trigger CSS animations
- اضافه شدن `setTimeout` برای focus دقیق

---

### 2. فایل: `assets/js/embed.js`

#### متد `attachEvents()`
**بهبور:**
```javascript
// Bubble Toggle - فقط یک modal در یک زمان باز شود
this.bubble.addEventListener('click', () => {
    if (this.isOpen) {
        this.closeAll();
    } else {
        if (this.leadId) {
            this.openChat();    // Chat Widget
        } else {
            this.openLeadModal(); // Lead Form
        }
    }
});
```

**نتیجه:**
- bubble click منطق واضح تری دارد
- تصمیم‌گیری بر اساس `leadId` مشخص است

#### متد `openLeadModal()`
**بهبور:**
```javascript
// مطمئن شوید widget پنهان است
this.widget.style.display = 'none';
this.widget.classList.remove('show');

// فقط Lead Modal را باز کن
this.leadModal.style.display = 'flex';
```

#### متد `openChat()`
**بهبور:**
```javascript
// مطمئن شوید Lead Modal پنهان است
this.leadModal.style.display = 'none';
this.leadModal.classList.remove('show');

// فقط Chat Widget را باز کن
this.widget.style.display = 'flex';
```

#### متد `closeAll()`
**نکات:**
- قبلاً درست تنظیم‌شده بود
- هر دو modal و widget را می‌بندد

#### متد `submitLead()`
**نکات:**
- قبلاً درست تنظیم‌شده بود
- Lead Modal را بسته و Chat Widget را باز می‌کند

---

## جریان اجرایی

### سناریو 1: کاربر جدید (بدون leadId)

```
1. کاربر روی Bubble کلیک می‌کند
   ↓
2. this.state.leadId = null (یا undefined)
   ↓
3. open() → leadId نیست
   → widget.display = 'none'
   → leadModal.display = 'flex'
   ↓
4. فرم لیدز نمایش داده می‌شود ✓
```

### سناریو 2: بعد از submit فرم

```
1. کاربر فرم را پر می‌کند و submit می‌کند
   ↓
2. submitLead() → API request
   ↓
3. res.success = true
   → this.state.leadId = res.data.lead_id (ذخیره شد)
   → leadModal.fadeOut()
   → widget.display = 'flex'
   ↓
4. Chat Widget نمایش داده می‌شود ✓
   ↓
5. input focus شد ✓
```

### سناریو 3: کاربر بعدی (با leadId)

```
1. صفحه بارگذاری شود
   ↓
2. checkLead() → leadId از localStorage بارگذاری شود
   ↓
3. کاربر روی Bubble کلیک می‌کند
   ↓
4. open() → leadId موجود است
   → leadModal.display = 'none'
   → widget.display = 'flex'
   ↓
5. فقط Chat Widget نمایش داده می‌شود ✓
```

### سناریو 4: کاربر close بزند

```
1. کاربر روی دکمهٔ close کلیک می‌کند
   ↓
2. close() / closeAll()
   → widget.display = 'none'
   → leadModal.display = 'none'
   ↓
3. هر دو پنجره بسته می‌شود ✓
```

---

## تست‌های پیشنهادی

### ✅ تست 1: کاربر جدید
1. پاک کنید localStorage
2. صفحه را refresh کنید
3. روی bubble کلیک کنید
4. **انتظار**: فقط Lead Form نمایش داده شود

### ✅ تست 2: Submit فرم
1. نام و شماره را وارد کنید
2. روی دکمهٔ "شروع گفتگو" کلیک کنید
3. **انتظار**: 
   - Lead Form بسته شود
   - Chat Widget باز شود
   - input focus شود

### ✅ تست 3: بازدید دوباره
1. صفحه را refresh کنید (leadId در localStorage)
2. روی bubble کلیک کنید
3. **انتظار**: فقط Chat Widget نمایش داده شود

### ✅ تست 4: Close و دوباره باز کردن
1. Chat Widget را باز کنید
2. دکمهٔ close را کلیک کنید
3. دوباره روی bubble کلیک کنید
4. **انتظار**: Chat Widget دوباره باز شود

### ✅ تست 5: چند بار toggle کردن
1. چند بار bubble را کلیک کنید (toggle)
2. **انتظار**: هیچ تعداد دو modal با هم نمایش داده نشود

---

## خلاصهٔ تغییرات

| فایل | متد | تغییر |
|------|------|--------|
| chat-script.js | `open()` | اضافه شدن `display: none` برای مخفی یکی از آن‌ها |
| chat-script.js | `close()` | بهبور بستن مناسب هر دو |
| chat-script.js | `submitLead()` | اضافه شدن `display: none` و `addClass('show')` |
| embed.js | `attachEvents()` | بهبور منطق bubble click |
| embed.js | `openLeadModal()` | اضافه شدن `widget.display = 'none'` |
| embed.js | `openChat()` | اضافه شدن `leadModal.display = 'none'` |

---

## حاصل

✅ Lead Form و Chat Widget **هیچ‌وقت** یک‌جا نمایش داده نمی‌شوند  
✅ منطق روشن و قابل پیش‌بینی است  
✅ UX بهتر برای کاربران جدید و موجود  
✅ کامل‌تر و مطمئن‌تر از قبل
