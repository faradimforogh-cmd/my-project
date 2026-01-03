# Modern UI - Quick Reference Guide

> **TL;DR**: New modern widget CSS/JS fully integrated. Assets loaded automatically. Ready for testing.

## 🚀 Quick Start

### For Users
✅ New modern widget automatically loads on your site  
✅ No action needed - updates apply immediately  
✅ Widget automatically detects dark mode  

### For Developers

#### View the Modern UI
```javascript
// Open browser console on frontend
window.DsChatModern         // Access widget manager
DsChatModern.init()         // Initialize
DsChatModern.toggle()       // Open/close widget
```

#### Customize Colors
Edit in `includes/frontend-output.php` line 51:
```php
--ds-primary: #your-color;
```

Or via WordPress admin:  
Settings → Chat → Primary Color

#### Disable Modern UI (if needed)
Edit `includes/core/class-plugin-core.php` line 315-317:
```php
// Comment these out:
// wp_enqueue_style('ds-chat-modern-ui', ...);
// wp_enqueue_script('ds-chat-modern-ui', ...);
```

#### Debug Mode
```javascript
window.DS_CHAT_DEBUG = true;
DsChatModern.init();
// Check console for debug logs
```

---

## 📁 Files at a Glance

### New Files
```
assets/css/chat-modern-ui.css      Modern styling (700+ lines)
assets/js/chat-modern-ui.js        Widget manager (450+ lines)
```

### Modified Files
```
includes/core/class-plugin-core.php   Enqueue modern assets (2 lines added)
includes/frontend-output.php          Version bump in comment
```

### Documentation
```
MODERN-UI-INTEGRATION.md              Full implementation guide
MODERN-UI-TESTING-CHECKLIST.md        60+ test cases
MODERN-UI-REDESIGN-SUMMARY.md         Project overview
MODERN-UI-QUICK-REFERENCE.md          This file
```

---

## 🎨 Color System (CSS Variables)

Quick color reference:

```css
/* Primary Color (customizable) */
--ds-primary: #2563eb

/* Semantic Colors */
--ds-success: #10b981
--ds-warning: #f59e0b
--ds-danger: #ef4444

/* Backgrounds */
--ds-bg-primary: #ffffff
--ds-bg-secondary: #f3f4f6

/* Text */
--ds-text-primary: #1f2937
--ds-text-secondary: #6b7280
```

To change primary color globally:
```css
#ds-chat-container {
  --ds-primary: #ff6b6b;  /* Red */
}
```

---

## 🎬 Animation Reference

| Animation | Usage | Duration |
|-----------|-------|----------|
| `widget-enter` | Widget open/close | 400ms |
| `modal-appear` | Lead modal shows | 500ms |
| `message-appear` | New messages | 300ms |
| `bounce` | Attention needed | 1000ms |
| `pulse` | Status indicator | 2000ms |
| `typing` | Typing indicator | 600ms |

Disable specific animation:
```css
#ds-chat-bubble {
  animation: none !important;
}
```

---

## 💾 LocalStorage Keys

Widget state persisted in browser:

```javascript
localStorage['ds_chat_isOpen']          // Boolean (true/false)
localStorage['ds_chat_leadId']         // String (lead ID or null)
localStorage['ds_chat_conversationId'] // String (conversation ID or null)
localStorage['ds_chat_theme']          // String ('light', 'dark', 'auto')
localStorage['ds_chat_language']       // String ('en', 'fa')
```

Clear all data:
```javascript
Object.keys(localStorage).forEach(key => {
  if (key.startsWith('ds_chat_')) localStorage.removeItem(key);
});
```

---

## 🌐 Browser Support

| Browser | Version | Status |
|---------|---------|--------|
| Chrome | 88+ | ✅ Full |
| Firefox | 85+ | ✅ Full |
| Safari | 14+ | ✅ Full |
| Edge | 88+ | ✅ Full |
| IE 11 | - | ⚠️ Graceful degradation |

---

## ♿ Accessibility Keyboard Shortcuts

```
Tab         → Move focus through form
Shift+Tab   → Move focus backwards
Enter       → Submit form / Send message
Escape      → Close widget
Space       → Activate button (when focused)
```

---

## 🔍 Common Issues & Solutions

### Issue: Widget doesn't appear
**Solution**: Check z-index in DevTools
```css
#ds-chat-container {
  z-index: 9999990 !important;  /* Must be high */
}
```

### Issue: Dark mode not working
**Solution**: Check system preference
```javascript
window.matchMedia('(prefers-color-scheme: dark)').matches
// Should return true/false
```

### Issue: Animations stuttering
**Solution**: Check Device Performance
```javascript
// Disable animations on low-end devices
if (window.navigator.deviceMemory < 4) {
  document.body.classList.add('reduce-motion');
}
```

### Issue: Form not validating
**Solution**: Check JavaScript console for errors
```javascript
console.log(dsChatData);  // Should show nonce and settings
```

### Issue: Messages not sending
**Solution**: Verify REST API endpoint
```javascript
console.log(dsChatData.restUrl);  // Should be /wp-json/ds-chat/v1/
```

---

## 🧪 Quick Testing Commands

Test widget in browser console:

```javascript
// Initialize widget
DsChatModern.init();

// Toggle open/close
DsChatModern.toggle();

// Show lead form
DsChatModern.showLeadForm();

// Send test message
DsChatModern.sendMessage('Hello!');

// Toggle dark mode
DsChatModern.setTheme('dark');

// Clear state
Object.keys(localStorage)
  .filter(k => k.startsWith('ds_chat_'))
  .forEach(k => localStorage.removeItem(k));

// View state
console.log(DsChatModern.state);

// Check CSS variables
const root = document.documentElement;
console.log(window.getComputedStyle(root).getPropertyValue('--ds-primary'));
```

---

## 📦 File Organization

```
📂 DeepSeek-AI-Chat/
├── assets/
│   ├── css/
│   │   ├── chat-style.css           (existing)
│   │   └── chat-modern-ui.css       ✨ NEW
│   └── js/
│       ├── chat-script.js           (existing)
│       └── chat-modern-ui.js        ✨ NEW
├── includes/
│   ├── core/
│   │   └── class-plugin-core.php    (updated)
│   └── frontend-output.php          (already modern)
└── 📄 MODERN-UI-* (documentation)
```

---

## 🚀 Deployment Checklist

- [ ] Files exist: `assets/css/chat-modern-ui.css`
- [ ] Files exist: `assets/js/chat-modern-ui.js`
- [ ] Code updated: `class-plugin-core.php` (lines 315-317)
- [ ] No PHP syntax errors: `composer lint`
- [ ] Tests pass: `composer test`
- [ ] Widget loads on frontend
- [ ] Dark mode works
- [ ] Forms validate
- [ ] Messages send/receive
- [ ] Mobile responsive
- [ ] No console errors

---

## 📞 Quick Support

**For full documentation:**
- 📖 [MODERN-UI-INTEGRATION.md](MODERN-UI-INTEGRATION.md)

**For testing guide:**
- ✅ [MODERN-UI-TESTING-CHECKLIST.md](MODERN-UI-TESTING-CHECKLIST.md)

**For project overview:**
- 📊 [MODERN-UI-REDESIGN-SUMMARY.md](MODERN-UI-REDESIGN-SUMMARY.md)

**For code architecture:**
- 💻 [.github/copilot-instructions.md](.github/copilot-instructions.md)

---

## 🎯 Next Steps

1. **Verify Files Exist**
   ```bash
   ls -la assets/css/chat-modern-ui.css
   ls -la assets/js/chat-modern-ui.js
   ```

2. **Test Widget**
   - Open site frontend
   - Chat bubble should appear bottom-right
   - Click to open (should animate)
   - Toggle dark mode (system preference)

3. **Run Tests**
   ```bash
   composer lint && composer test
   ```

4. **Check Performance**
   - Lighthouse score should remain ≥ 90
   - No new JavaScript errors

5. **Deploy**
   - Update version number: `DS_CHAT_VERSION`
   - Clear browser cache
   - Monitor for issues

---

**Quick Reference Version**: 1.0  
**Last Updated**: January 2025  
**Status**: Ready to Use

---

### Version Info
- **Plugin Version**: 4.2.2 → 5.0.0 (v5.0)
- **Modern UI**: 1.0
- **Compatible**: WordPress 5.0+
- **PHP**: 7.4+

---

*For urgent issues, check [MODERN-UI-TESTING-CHECKLIST.md](MODERN-UI-TESTING-CHECKLIST.md#known-limitations)*
