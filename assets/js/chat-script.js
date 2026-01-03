/**
 * DeepSeek Chat Frontend Script
 * Handles chat interactions, lead capture, and API communication.
 * Updated for Modern UI with new selectors.
 * * @package DeepSeek_Chat
 * @version 4.3.0
 * @path assets/js/chat-script.js
 */

(function ($) {
    'use strict';

    if (typeof dsChatData === 'undefined') return;

    // PERFORMANCE: Lazy load external libraries only when chat is opened
    let librariesLoaded = false;
    
    const loadLibraries = () => {
        if (librariesLoaded) return Promise.resolve();
        
        return new Promise((resolve) => {
            let loadedCount = 0;
            const totalLibs = 3;
            
            const checkComplete = () => {
                loadedCount++;
                if (loadedCount === totalLibs) {
                    librariesLoaded = true;
                    resolve();
                }
            };
            
            // Load scripts with defer
            const loadScript = (src, callback) => {
                const script = document.createElement('script');
                script.src = src;
                script.async = true;
                script.defer = true;
                script.onload = callback;
                script.onerror = callback; // Continue even if one fails
                document.head.appendChild(script);
            };
            
            loadScript('https://cdn.jsdelivr.net/npm/marked/marked.min.js', checkComplete);
            loadScript('https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.8/purify.min.js', checkComplete);
            loadScript('https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js', checkComplete);

            // Add Highlight.js CSS (non-blocking)
            const hljsStyle = document.createElement('link');
            hljsStyle.rel = 'stylesheet';
            hljsStyle.href = 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/default.min.css';
            hljsStyle.media = 'print';
            hljsStyle.onload = function() { this.media = 'all'; };
            document.head.appendChild(hljsStyle);
        });
    };

    const DSChat = {
        config: {
            apiUrl: dsChatData.ajaxUrl,
            nonce: dsChatData.nonce,
            storagePrefix: 'ds_chat_'
        },
        state: { 
            isOpen: false, 
            leadId: null,
            isTyping: false
        },
        elements: {},

        init() {
            this.cacheElements();
            if (!this.elements.bubble.length) return;
            this.bindEvents();
            this.checkLead();
            this.initTheme();
            this.applyAppearanceSettings();

            // Ensure send button is disabled initially if no lead
            if (!this.state.leadId) {
                this.elements.sendBtn.prop('disabled', true);
            }

            // باز کردن خودکار اگر در تنظیمات فعال باشد و کاربر قبلاً بسته باشد
            if (dsChatData.settings?.smartTrigger && !sessionStorage.getItem('ds_chat_closed')) {
                setTimeout(() => {
                    if (!this.state.isOpen) this.toggle();
                }, dsChatData.settings.smartTriggerDelay * 1000);
            }
        },

        initTheme() {
            // Load saved theme or use system preference
            const savedTheme = localStorage.getItem('ds-theme');
            const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = savedTheme || (systemPrefersDark ? 'dark' : 'light');
            
            document.documentElement.setAttribute('data-theme', theme);
            
            // Add theme toggle button to chat header
            const toggleBtn = $(`
                <button class="ds-theme-toggle" aria-label="تغییر تم" title="تغییر تم">
                    <svg class="sun-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="moon-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>
            `);
            
            toggleBtn.on('click', () => this.toggleTheme());
            $('.ds-chat-header').append(toggleBtn);
        },

        toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('ds-theme', newTheme);

            this.showToast(
                newTheme === 'dark' ? 'حالت تاریک فعال شد' : 'حالت روشن فعال شد',
                'info'
            );
        },

        applyAppearanceSettings() {
            const settings = dsChatData.settings;
            if (!settings) return;

            // Apply chat position
            this.applyChatPosition(settings.chatPosition);

            // Apply chat size
            this.applyChatSize(settings.chatSize);

            // Apply chat theme
            this.applyChatTheme(settings.chatTheme);

            // Apply animations
            this.applyAnimations(settings.enableAnimations);

            // Apply custom CSS
            this.applyCustomCss(settings.customCss);
        },

        applyChatPosition(position) {
            const bubble = this.elements.bubble[0];
            const widget = this.elements.widget[0];

            if (!bubble || !widget) return;

            // Remove existing position classes
            bubble.classList.remove('ds-position-bottom-right', 'ds-position-bottom-left', 'ds-position-top-right', 'ds-position-top-left');
            widget.classList.remove('ds-position-bottom-right', 'ds-position-bottom-left', 'ds-position-top-right', 'ds-position-top-left');

            // Add new position class
            const positionClass = `ds-position-${position}`;
            bubble.classList.add(positionClass);
            widget.classList.add(positionClass);

            // Apply inline styles based on position
            const positions = {
                'bottom-right': { bubble: { bottom: '30px', right: '30px', left: 'auto', top: 'auto' }, widget: { bottom: '110px', right: '30px', left: 'auto', top: 'auto' } },
                'bottom-left': { bubble: { bottom: '30px', left: '30px', right: 'auto', top: 'auto' }, widget: { bottom: '110px', left: '30px', right: 'auto', top: 'auto' } },
                'top-right': { bubble: { top: '30px', right: '30px', left: 'auto', bottom: 'auto' }, widget: { top: '110px', right: '30px', left: 'auto', bottom: 'auto' } },
                'top-left': { bubble: { top: '30px', left: '30px', right: 'auto', bottom: 'auto' }, widget: { top: '110px', left: '30px', right: 'auto', bottom: 'auto' } }
            };

            const pos = positions[position] || positions['bottom-right'];

            Object.assign(bubble.style, pos.bubble);
            Object.assign(widget.style, pos.widget);
        },

        applyChatSize(size) {
            const widget = this.elements.widget[0];
            if (!widget) return;

            // Remove existing size classes
            widget.classList.remove('ds-size-small', 'ds-size-medium', 'ds-size-large');

            // Add new size class
            widget.classList.add(`ds-size-${size}`);
        },

        applyChatTheme(theme) {
            // Set the theme attribute on document element
            document.documentElement.setAttribute('data-theme', theme);

            // If theme is 'auto', use system preference
            if (theme === 'auto') {
                const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.setAttribute('data-theme', systemPrefersDark ? 'dark' : 'light');
            }
        },

        applyAnimations(enabled) {
            const widget = this.elements.widget[0];
            if (!widget) return;

            if (enabled) {
                widget.classList.remove('ds-no-animations');
            } else {
                widget.classList.add('ds-no-animations');
            }
        },

        applyCustomCss(css) {
            if (!css) return;

            // Remove existing custom CSS
            const existingStyle = document.getElementById('ds-custom-css');
            if (existingStyle) {
                existingStyle.remove();
            }

            // Add new custom CSS
            const style = document.createElement('style');
            style.id = 'ds-custom-css';
            style.textContent = css;
            document.head.appendChild(style);
        },

        cacheElements() {            this.elements = {                bubble: $('#ds-chat-bubble'),                bubbleIcon: $('#ds-chat-bubble .ds-bubble-icon-open'),                widget: $('#ds-chat-widget'),                closeButtons: $('.ds-close-chat, .ds-modal-close-btn'),                chatForm: $('#ds-message-form'),                chatBody: $('#ds-chat-body'),                input: $('#ds-message-input'),                sendBtn: $('#ds-chat-send'),                chatFooter: $('#ds-chat-footer'),                startersContainer: $('#ds-starters-container'),                leadModal: $('#ds-lead-modal'),                leadForm: $('#ds-lead-form'),                leadFormSection: $('#ds-lead-form-section'),                leadFormInline: $('#ds-lead-form-inline'),                emojiBtn: $('#ds-emoji-btn'),                emojiPanel: $('#ds-emoji-panel'),                fileBtn: $('#ds-file-btn'),                fileInput: $('#ds-file-input'),                voiceBtn: $('#ds-voice-btn')            };        },

        bindEvents() {            // Toggle Chat            this.elements.bubble.on('click', () => this.toggle());            // Close Actions            this.elements.closeButtons.on('click', (e) => {                e.stopPropagation();                this.close();                sessionStorage.setItem('ds_chat_closed', 'true');            });            // Send Message            this.elements.chatForm.on('submit', (e) => {                e.preventDefault();                this.sendMessage();            });            // Starters Click            $(document).on('click', '.ds-starter-chip', (e) => {                const question = $(e.currentTarget).data('question');                if (question) {                    this.elements.input.val(question);                    this.sendMessage();                }            });            // Lead Form Submit (Old Modal - kept for compatibility)            this.elements.leadForm.on('submit', (e) => {                e.preventDefault();                this.submitLead();            });            // Lead Form Submit (Inline inside Widget)            this.elements.leadFormInline.on('submit', (e) => {                e.preventDefault();                this.submitLead();            });            // Emoji Button            this.elements.emojiBtn.on('click', (e) => {                e.stopPropagation();                this.toggleEmojiPanel();            });            // Emoji Selection            $(document).on('click', '.ds-emoji', (e) => {                const emoji = $(e.currentTarget).data('emoji');                this.insertEmoji(emoji);            });            // File Upload Button            this.elements.fileBtn.on('click', () => {                this.elements.fileInput[0].click();            });            // File Selection            this.elements.fileInput.on('change', (e) => {                this.handleFileUpload(e.target.files[0]);            });            // Voice Button            this.elements.voiceBtn.on('click', () => {                this.toggleVoiceRecording();            });            // Click outside to close emoji panel            $(document).on('click', (e) => {                if (!$(e.target).closest('.ds-input-wrapper, .ds-emoji-panel').length) {                    this.closeEmojiPanel();                }            });            // Keyboard Navigation            $(document).on('keydown', (e) => {                // Escape to close                if (e.key === 'Escape' && this.state.isOpen) {                    this.close();                }                // Escape to close emoji panel                if (e.key === 'Escape' && this.elements.emojiPanel.is(':visible')) {                    this.closeEmojiPanel();                }            });            // Enable/disable send button based on input AND lead verification            this.elements.input.on('input', () => {                const hasText = this.elements.input.val().trim().length > 0;                const canSend = hasText && this.state.leadId;                this.elements.sendBtn.prop('disabled', !canSend);            });            // Focus trap in modals            this.setupFocusTrap();        },

        setupFocusTrap() {
            const trapFocus = (element) => {
                const focusableElements = element.find(
                    'button:visible, [href]:visible, input:visible, select:visible, textarea:visible, [tabindex]:not([tabindex="-1"]):visible'
                );
                
                if (focusableElements.length === 0) return;
                
                const firstElement = focusableElements.first();
                const lastElement = focusableElements.last();
                
                element.on('keydown', (e) => {
                    if (e.key === 'Tab') {
                        if (e.shiftKey && document.activeElement === firstElement[0]) {
                            e.preventDefault();
                            lastElement.focus();
                        } else if (!e.shiftKey && document.activeElement === lastElement[0]) {
                            e.preventDefault();
                            firstElement.focus();
                        }
                    }
                });
            };
            
            trapFocus(this.elements.leadModal);
            trapFocus(this.elements.widget);
        },

        toggle() {
            this.state.isOpen ? this.close() : this.open();
        },

        open() {
            this.state.isOpen = true;
            this.elements.bubble.addClass('ds-bubble-active').attr('aria-expanded', 'true');

            // همیشه modal لیدز را مخفی کن (فقط فرم داخل ویجت نمایش داده شود)
            this.elements.leadModal.hide();

            // PERFORMANCE: Load libraries when chat opens
            loadLibraries();

            // آیکون ضربدر (Close)
            this.elements.bubbleIcon.html('<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>');

            // نمایش widget
            this.elements.widget.css('display', 'flex');

            // اگر کاربر قبلاً ثبت‌نام کرده است، فقط Chat را نمایش بده
            if (this.state.leadId) {
                // Hide Lead Form Section
                this.elements.leadFormSection.css('display', 'none');
                // Show Chat Body
                this.elements.chatBody.css('display', 'flex');
                // Enable Chat Footer
                this.elements.chatFooter.removeClass('disabled');
                setTimeout(() => {
                    this.elements.input[0]?.focus();
                    this.announceToScreenReader('پنجره چت باز شد');
                }, 100);
            } else {
                // Hide Chat Body
                this.elements.chatBody.css('display', 'none');
                // Show Lead Form Section
                this.elements.leadFormSection.css('display', 'flex');
                // Disable Chat Footer until form is submitted
                this.elements.chatFooter.addClass('disabled');
                setTimeout(() => {
                    document.getElementById('ds-lead-name-inline')?.focus();
                    this.announceToScreenReader('فرم ثبت‌نام باز شد');
                }, 100);
            }
        },

        close() {
            this.state.isOpen = false;
            this.elements.bubble.removeClass('ds-bubble-active').attr('aria-expanded', 'false');
            
            // آیکون چت (Default)
            this.elements.bubbleIcon.html('<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>');

            // بستن widget
            this.elements.widget.fadeOut(200, () => {
                this.elements.widget.css('display', 'none').removeClass('show');
                // Reset to show lead form on next open
                if (!this.state.leadId) {
                    this.elements.leadFormSection.css('display', 'flex');
                    this.elements.chatBody.css('display', 'none');
                }
            });
            
            // Return focus to bubble
            setTimeout(() => this.elements.bubble[0]?.focus(), 250);
            this.announceToScreenReader('پنجره چت بسته شد');
        },

        announceToScreenReader(message) {
            const announcement = $(`<div class="sr-only" role="status" aria-live="polite">${message}</div>`);
            $('body').append(announcement);
            setTimeout(() => announcement.remove(), 1000);
        },


        checkLead() {
            const storedId = localStorage.getItem(this.config.storagePrefix + 'lead_id');
            if (storedId) {
                this.state.leadId = storedId;
            }
        },

        submitLead() {
            const name = $('#ds-lead-name-inline').val().trim();
            const phone = $('#ds-lead-phone-inline').val().trim();
            const email = $('#ds-lead-email-inline').val().trim();
            const btn = $('#ds-lead-submit-inline');

            // Clear previous errors
            this.elements.leadFormInline.find('.ds-field-error').text('').hide();
            this.elements.leadFormInline.find('.ds-lead-input-inline').removeClass('ds-field-invalid').attr('aria-invalid', 'false');

            // Validate
            let isValid = true;

            if (!name) {
                this.showFieldError('#ds-lead-name-inline', 'نام الزامی است');
                isValid = false;
            } else if (name.length < 2) {
                this.showFieldError('#ds-lead-name-inline', 'نام باید حداقل 2 کاراکتر باشد');
                isValid = false;
            } else if (!/^[\u0600-\u06FFa-zA-Z\s]+$/.test(name)) {
                this.showFieldError('#ds-lead-name-inline', 'نام فقط می‌تواند شامل حروف باشد');
                isValid = false;
            }

            if (!phone) {
                this.showFieldError('#ds-lead-phone-inline', 'شماره تماس الزامی است');
                isValid = false;
            } else if (!/^09\d{9}$/.test(phone)) {
                this.showFieldError('#ds-lead-phone-inline', 'شماره تماس نامعتبر است (مثال: 09123456789)');
                isValid = false;
            }

            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                this.showFieldError('#ds-lead-email-inline', 'ایمیل نامعتبر است');
                isValid = false;
            }

            if (!isValid) return;

            // Show loading state
            btn.prop('disabled', true);
            btn.find('.ds-btn-text').hide();
            btn.find('.ds-btn-loading').show();
            this.elements.leadFormInline.find('input').prop('disabled', true);

            $.post(this.config.apiUrl, {
                action: 'ds_submit_lead_frontend',
                nonce: this.config.nonce,
                name: name,
                phone: phone,
                email: email
            })
            .done((res) => {
                if (res.success) {
                    this.state.leadId = res.data.lead_id;
                    localStorage.setItem(this.config.storagePrefix + 'lead_id', res.data.lead_id);
                    
                    // DEBUG: Log lead ID
                    console.log('Lead submitted successfully. Lead ID:', this.state.leadId);
                    console.log('Stored in localStorage:', localStorage.getItem(this.config.storagePrefix + 'lead_id'));
                    
                    this.showToast('ثبت‌نام موفق!', 'success');
                    
                    // Enable Chat Footer
                    this.elements.chatFooter.removeClass('disabled');
                    
                    // Reset send button state (will be enabled when text is entered)
                    this.elements.sendBtn.prop('disabled', true);
                    
                    // Hide Lead Form and Show Chat Body
                    this.elements.leadFormSection.fadeOut(200, () => {
                        this.elements.leadFormSection.css('display', 'none');
                        this.elements.chatBody.css('display', 'flex');
                        setTimeout(() => {
                            this.elements.input[0]?.focus();
                        }, 100);
                    });
                } else {
                    this.showToast(res.data.message || 'خطا در ثبت اطلاعات', 'error');
                }
            })
            .fail((xhr) => {
                let errorMsg = 'خطا در ارتباط با سرور';
                if (xhr.status === 429) {
                    errorMsg = 'تعداد درخواست‌های شما بیش از حد است. لطفاً کمی صبر کنید.';
                }
                this.showToast(errorMsg, 'error');
            })
            .always(() => {
                btn.prop('disabled', false);
                btn.find('.ds-btn-text').show();
                btn.find('.ds-btn-loading').hide();
                this.elements.leadFormInline.find('input').prop('disabled', false);
            });
        },

        showFieldError(fieldSelector, message) {
            const $field = $(fieldSelector);
            const $error = $field.next('.ds-field-error');
            
            $field.addClass('ds-field-invalid').attr('aria-invalid', 'true');
            $error.html(`
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>${message}</span>
            `).show();
            
            // Focus on first error
            if ($('.ds-field-invalid').length === 1) {
                $field[0]?.focus();
            }
        },

        sendMessage() {
            // اول بررسی: اگر leadId وجود ندارد، ارسال مجاز نیست
            if (!this.state.leadId) {
                console.error('ERROR: Lead ID is not set!');
                this.showError('خطا: ابتدا فرم ثبت‌نام را تکمیل کنید');
                return;
            }

            const msg = this.elements.input.val().trim();
            if (!msg) return;

            // Store for retry
            this.lastMessage = msg;

            // مخفی کردن سوالات پیشنهادی بعد از اولین پیام
            this.elements.startersContainer.slideUp();

            this.appendMessage('user', msg);
            this.elements.input.val('');
            this.elements.sendBtn.prop('disabled', true);

            this.state.isTyping = true;
            const typingId = 'typing-' + Date.now();
            this.appendTyping(typingId);

            // جمع‌آوری تاریخچه (۱۰ پیام آخر)
            const history = [];
            this.elements.chatBody.find('.ds-message-row').slice(-10).each(function() {
                const role = $(this).hasClass('user') ? 'user' : 'assistant';
                const text = $(this).find('.ds-chat-message').text();
                if (text && text !== '...') history.push({ role, content: text });
            });

            $.post(this.config.apiUrl, {
                action: 'ds_chat_message_frontend',
                nonce: this.config.nonce,
                message: msg,
                lead_id: this.state.leadId,
                history: JSON.stringify(history)
            })
            .done((res) => {
                this.removeTyping(typingId);
                if (res.success) {
                    this.appendMessage('assistant', res.data.reply);
                } else {
                    this.showError(res.data.message || 'مشکلی پیش آمد');
                }
            })
            .fail((xhr) => {
                this.removeTyping(typingId);
                let errorMsg = 'خطا در ارتباط با سرور';
                
                if (xhr.status === 429) {
                    errorMsg = 'تعداد درخواست‌های شما بیش از حد است';
                } else if (xhr.status === 403) {
                    errorMsg = 'دسترسی غیرمجاز';
                } else if (xhr.status === 500) {
                    errorMsg = 'خطای سرور';
                }
                
                this.showError(errorMsg, true);
            })
            .always(() => {
                this.state.isTyping = false;
                this.elements.sendBtn.prop('disabled', false);
                this.elements.input[0]?.focus();
            });
        },

        showError(message, showRetry = false) {
            const errorHTML = `
                <div class="ds-error-banner" role="alert">
                    <div class="ds-error-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <div class="ds-error-content">
                        <h4>خطا رخ داد</h4>
                        <p>${message}</p>
                        ${showRetry ? '<button class="ds-retry-btn" onclick="DSChat.retryLastMessage()">تلاش مجدد</button>' : ''}
                    </div>
                    <button class="ds-error-close" aria-label="بستن">×</button>
                </div>
            `;
            
            this.elements.chatBody.append(errorHTML);
            this.scrollToBottom();
            
            // Auto-hide after 10 seconds
            setTimeout(() => {
                $('.ds-error-banner').fadeOut(() => $(this).remove());
            }, 10000);
            
            // Close button
            $('.ds-error-close').on('click', function() {
                $(this).closest('.ds-error-banner').fadeOut(() => $(this).remove());
            });
        },

        retryLastMessage() {
            if (this.lastMessage) {
                this.elements.input.val(this.lastMessage);
                $('.ds-error-banner').remove();
                this.sendMessage();
            }
        },

        showToast(message, type = 'info') {
            const icons = {
                success: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>',
                error: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
                warning: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
                info: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
            };
            
            const toast = $(`
                <div class="ds-toast ds-toast-${type}" role="alert" aria-live="assertive">
                    <div class="ds-toast-icon">${icons[type]}</div>
                    <div class="ds-toast-message">${message}</div>
                </div>
            `);
            
            $('body').append(toast);
            
            setTimeout(() => toast.addClass('ds-toast-show'), 10);
            
            setTimeout(() => {
                toast.removeClass('ds-toast-show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        },

        appendMessage(role, text) {
            let contentHtml = this.escapeHtml(text);

            // پردازش Markdown اگر کتابخانه لود شده باشد
            if (typeof marked !== 'undefined' && typeof DOMPurify !== 'undefined') {
                contentHtml = DOMPurify.sanitize(marked.parse(text));
            }

            const currentTime = new Date().toLocaleTimeString('fa-IR', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });

            const row = $(`
                <div class="ds-message-row ${role}">
                    <div class="ds-chat-message">
                        ${contentHtml}
                        <span class="ds-message-time">${currentTime}</span>
                        <div class="ds-message-actions">
                            <button type="button" class="ds-message-action-btn" aria-label="کپی پیام" title="کپی" data-message="${this.escapeHtml(text)}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `);

            // انیمیشن ورود پیام
            row.css({ opacity: 0, transform: 'translateY(20px) scale(0.95)' });
            this.elements.chatBody.append(row);
            
            // Highlight Code Blocks
            if (typeof hljs !== 'undefined') {
                row.find('pre code').each((i, block) => hljs.highlightElement(block));
            }

            // انیمیشن نرم
            setTimeout(() => {
                row.css({
                    opacity: 1,
                    transform: 'translateY(0) scale(1)'
                });
            }, 10);

            // Copy button handler
            row.find('.ds-message-action-btn').on('click', (e) => {
                e.stopPropagation();
                const messageText = $(e.currentTarget).data('message');
                this.copyToClipboard(messageText);
            });

            this.scrollToBottom();
        },

        copyToClipboard(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast('پیام کپی شد', 'success');
                }).catch(() => {
                    this.fallbackCopyToClipboard(text);
                });
            } else {
                this.fallbackCopyToClipboard(text);
            }
        },

        fallbackCopyToClipboard(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.opacity = '0';
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                this.showToast('پیام کپی شد', 'success');
            } catch (err) {
                this.showToast('خطا در کپی کردن', 'error');
            }
            document.body.removeChild(textArea);
        },

        appendTyping(id) {
            const html = `
                <div class="ds-message-row assistant" id="${id}">
                    <div class="ds-chat-message" style="padding: 10px 14px;">
                        <div class="typing-dots"><span></span><span></span><span></span></div>
                    </div>
                </div>`;
            this.elements.chatBody.append(html);
            this.scrollToBottom();
        },

        removeTyping(id) {
            $('#' + id).fadeOut(200, function() { $(this).remove(); });
        },

        scrollToBottom() {
            const body = this.elements.chatBody[0];
            setTimeout(() => {
                body.scrollTo({ top: body.scrollHeight, behavior: 'smooth' });
            }, 50);
        },

        escapeHtml(text) {
            if (!text) return '';
            return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;").replace(/\n/g, '<br>');
        }
    };

    $(document).ready(() => DSChat.init());

})(jQuery);

