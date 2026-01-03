(function() {
    'use strict';

    if (window.DSChatEmbed) return;

    const DSChatEmbed = {
        config: null,
        isOpen: false,
        container: null,
        bubble: null,
        widget: null,
        leadModal: null,
        leadId: null,
        conversationHistory: [],

        init: function(options) {
            this.config = Object.assign({
                agentId: 0,
                apiUrl: '',
                width: '380px',
                height: '600px',
                position: 'bottom-right',
                offsetX: '20px',
                offsetY: '20px',
                primaryColor: '#2563eb',
                welcomeMessage: 'سلام! چطور می‌توانم کمکتان کنم؟'
            }, options);

            if (!this.config.apiUrl) {
                console.error('DS Embed Error: apiUrl MUST be provided.');
                return;
            }

            this.leadId = localStorage.getItem('ds_lead_id');
            this.injectStyles();
            this.createElements();
            this.attachEvents();
        },

        injectStyles: function() {
            const style = document.createElement('style');
            style.id = 'ds-embed-css';
            style.textContent = `
                :root { --ds-primary: ${this.config.primaryColor}; }
                #ds-chat-root { font-family: 'Vazirmatn', Tahoma, sans-serif; direction: rtl; text-align: right; z-index: 2147483647; position: relative; line-height: 1.6; }
                #ds-chat-root * { box-sizing: border-box; }
                
                /* Bubble */
                #ds-chat-bubble { position: fixed; ${this.config.position.includes('bottom') ? 'bottom' : 'top'}: ${this.config.offsetY}; ${this.config.position.includes('right') ? 'right' : 'left'}: ${this.config.offsetX}; width: 60px; height: 60px; border-radius: 50%; background: var(--ds-primary); cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center; transition: transform 0.3s; z-index: 2147483647; border: 2px solid rgba(255,255,255,0.2); outline: none; }
                #ds-chat-bubble:hover { transform: scale(1.1); }
                
                /* Lead Modal */
                #ds-lead-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); z-index: 2147483647; display: none; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; direction: rtl; }
                #ds-lead-modal.show { opacity: 1; }
                .ds-modal-card { background: white; width: 90%; max-width: 380px; border-radius: 16px; padding: 25px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); transform: translateY(20px); transition: transform 0.3s; text-align: center; position: relative; }
                #ds-lead-modal.show .ds-modal-card { transform: translateY(0); }
                .ds-modal-card h3 { margin: 0 0 10px 0; color: #333; font-size: 1.2rem; font-weight: bold; }
                .ds-modal-card p { color: #666; margin-bottom: 20px; font-size: 0.9rem; }
                .ds-input { width: 100%; padding: 12px; margin-bottom: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem; transition: 0.2s; text-align: right; direction: rtl; }
                .ds-input:focus { outline: none; border-color: var(--ds-primary); background: #f9f9f9; }
                .ds-input.ds-input-error { border-color: #ef4444; background: #fef2f2; }
                .ds-field-error { display: flex; align-items: center; gap: 6px; color: #ef4444; font-size: 0.85rem; margin-bottom: 8px; margin-top: -8px; }
                .ds-field-error svg { flex-shrink: 0; }
                .ds-btn { width: 100%; padding: 12px; background: var(--ds-primary); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 0.95rem; transition: 0.2s; }
                .ds-btn:hover { filter: brightness(1.1); }
                .ds-btn:disabled { opacity: 0.7; cursor: not-allowed; }
                .ds-close-modal { position: absolute; top: 10px; left: 10px; background: transparent; border: none; font-size: 24px; cursor: pointer; color: #999; width: 30px; height: 30px; line-height: 1; }
                .ds-toast { position: fixed; top: 20px; right: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); padding: 12px 16px; z-index: 2147483647; transform: translateX(100%); opacity: 0; transition: all 0.3s; border-right: 4px solid; font-size: 0.9rem; direction: rtl; }
                .ds-toast.ds-toast-success { border-right-color: #10b981; }
                .ds-toast.ds-toast-error { border-right-color: #ef4444; }
                .ds-toast.ds-toast-info { border-right-color: var(--ds-primary); }
                .ds-toast.ds-toast-show { transform: translateX(0); opacity: 1; }
                .ds-toast-content { display: flex; align-items: center; gap: 8px; }

                /* Chat Widget */
                #ds-chat-widget { position: fixed; ${this.config.position.includes('bottom') ? 'bottom' : 'top'}: calc(${this.config.offsetY} + 80px); ${this.config.position.includes('right') ? 'right' : 'left'}: ${this.config.offsetX}; width: ${this.config.width}; height: ${this.config.height}; background: white; border-radius: 16px; box-shadow: 0 5px 30px rgba(0,0,0,0.15); display: none; flex-direction: column; overflow: hidden; z-index: 2147483646; opacity: 0; transform: translateY(10px); transition: all 0.3s; border: 1px solid #eee; direction: rtl; }
                #ds-chat-widget.show { opacity: 1; transform: translateY(0); }
                
                .ds-chat-header { background: var(--ds-primary); padding: 15px; color: white; display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
                .ds-chat-header span { font-weight: bold; font-size: 1rem; }
                
                .ds-chat-body { flex: 1; padding: 15px; overflow-y: auto; background: #f8f9fa; display: flex; flex-direction: column; gap: 10px; }
                .ds-chat-body::-webkit-scrollbar { width: 5px; }
                .ds-chat-body::-webkit-scrollbar-thumb { background: #ccc; border-radius: 3px; }
                
                /* Messages Styling */
                .ds-message-row { display: flex; width: 100%; }
                .ds-message-row.user { justify-content: flex-start; } /* کاربر سمت راست (در RTL یعنی start) */
                .ds-message-row.assistant { justify-content: flex-end; } /* ربات سمت چپ (در RTL یعنی end) */

                .ds-message { 
                    max-width: 85%; 
                    padding: 10px 14px; 
                    border-radius: 12px; 
                    font-size: 0.9rem; 
                    line-height: 1.6; 
                    word-wrap: break-word; 
                    text-align: justify; /* تراز متن */
                    text-justify: inter-word; 
                    position: relative; 
                }
                
                .ds-message.user { background: var(--ds-primary); color: white; border-bottom-right-radius: 2px; }
                .ds-message.assistant { background: white; color: #333; border: 1px solid #e5e7eb; border-bottom-left-radius: 2px; }
                
                .ds-chat-footer { padding: 12px; background: white; border-top: 1px solid #eee; display: flex; gap: 8px; align-items: center; flex-shrink: 0; }
                .ds-chat-footer input { flex: 1; padding: 10px 15px; border: 1px solid #ddd; border-radius: 20px; outline: none; font-size: 0.9rem; text-align: right; direction: rtl; }
                .ds-chat-footer input:focus { border-color: var(--ds-primary); }
                
                .ds-send-btn { width: 40px; height: 40px; border-radius: 50%; background: var(--ds-primary); color: white; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: transform 0.1s; flex-shrink: 0; padding: 0; }
                .ds-send-btn:active { transform: scale(0.95); }
                .ds-send-btn svg { width: 18px; height: 18px; transform: rotate(180deg); } /* Flip icon for RTL */
                .ds-send-btn:disabled { background: #ccc; cursor: default; }

                @media(max-width: 480px) {
                    #ds-chat-widget { width: 100% !important; height: 100% !important; bottom: 0 !important; right: 0 !important; left: 0 !important; top: 0 !important; border-radius: 0; }
                    #ds-lead-modal-content { width: 95%; }
                }
            `;
            document.head.appendChild(style);
        },

        createElements: function() {
            const root = document.createElement('div');
            root.id = 'ds-chat-root';
            
            // 1. Bubble
            this.bubble = document.createElement('button');
            this.bubble.id = 'ds-chat-bubble';
            this.bubble.innerHTML = `<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>`;
            root.appendChild(this.bubble);

            // 2. Lead Modal
            this.leadModal = document.createElement('div');
            this.leadModal.id = 'ds-lead-modal';
            this.leadModal.innerHTML = `
                <div class="ds-modal-card">
                    <button class="ds-close-modal">&times;</button>
                    <h3>شروع گفتگو</h3>
                    <p>لطفاً برای ادامه نام و شماره تماس خود را وارد کنید.</p>
                    <form id="ds-lead-form">
                        <input type="text" class="ds-input" id="ds-name" placeholder="نام و نام خانوادگی" required>
                        <input type="tel" class="ds-input" id="ds-phone" placeholder="شماره موبایل (مثلاً 0912...)" required pattern="09[0-9]{9}">
                        <button type="submit" class="ds-btn">شروع گفتگو</button>
                    </form>
                </div>
            `;
            root.appendChild(this.leadModal);

            // 3. Chat Widget
            this.widget = document.createElement('div');
            this.widget.id = 'ds-chat-widget';
            this.widget.innerHTML = `
                <div class="ds-chat-header">
                    <span>پشتیبانی آنلاین</span>
                    <button class="ds-close-modal" style="position:static; color:white; opacity:0.8;">&times;</button>
                </div>
                <div class="ds-chat-body" id="ds-chat-messages">
                    <div class="ds-message-row assistant">
                        <div class="ds-message assistant">${this.config.welcomeMessage}</div>
                    </div>
                </div>
                <div class="ds-chat-footer"> <!-- Changed from form to div to prevent auto-submit issues -->
                    <input type="text" id="ds-msg-input" placeholder="پیام خود را بنویسید..." autocomplete="off">
                    <button type="button" class="ds-send-btn" id="ds-send-btn"> <!-- type="button" is crucial -->
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    </button>
                </div>
            `;
            root.appendChild(this.widget);

            document.body.appendChild(root);
        },

        attachEvents: function() {
            // Bubble Toggle - only open appropriate modal
            this.bubble.addEventListener('click', () => {
                if (this.isOpen) {
                    this.closeAll();
                } else {
                    // اگر کاربر قبلاً ثبت‌نام کرده است، فقط Chat را باز کن
                    if (this.leadId) {
                        this.openChat();
                    } else {
                        // ورنه Lead Modal را باز کن
                        this.openLeadModal();
                    }
                }
            });

            // Close Buttons
            this.widget.querySelector('.ds-close-modal').addEventListener('click', () => this.closeAll());
            this.leadModal.querySelector('.ds-close-modal').addEventListener('click', () => this.closeAll());

            // Lead Form
            const leadForm = this.leadModal.querySelector('#ds-lead-form');
            leadForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitLead();
            });

            // Chat Elements
            const sendBtn = this.widget.querySelector('#ds-send-btn');
            const input = this.widget.querySelector('#ds-msg-input');
            
            // Handle Click
            sendBtn.addEventListener('click', (e) => {
                e.preventDefault();
                console.log('Send button clicked');
                this.sendMessage();
            });

            // Handle Enter Key
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    console.log('Enter key pressed');
                    this.sendMessage();
                }
            });
        },

        openLeadModal: function() {
            // مطمئن شوید widget پنهان است
            this.widget.style.display = 'none';
            this.widget.classList.remove('show');
            
            // Lead Modal را باز کن
            this.leadModal.style.display = 'flex';
            setTimeout(() => {
                this.leadModal.classList.add('show');
                this.isOpen = true;
            }, 10);
        },

        openChat: function() {
            // مطمئن شوید Lead Modal پنهان است
            this.leadModal.style.display = 'none';
            this.leadModal.classList.remove('show');
            
            // Chat Widget را باز کن
            this.widget.style.display = 'flex';
            setTimeout(() => {
                this.widget.classList.add('show');
                this.isOpen = true;
                this.bubble.style.transform = 'scale(0)';
            }, 10);
        },

        closeAll: function() {
            this.leadModal.classList.remove('show');
            this.widget.classList.remove('show');
            this.bubble.style.transform = 'scale(1)';
            this.isOpen = false;
            setTimeout(() => {
                this.leadModal.style.display = 'none';
                this.widget.style.display = 'none';
            }, 300);
        },

        submitLead: function() {
            const nameInput = document.getElementById('ds-name');
            const phoneInput = document.getElementById('ds-phone');
            const btn = this.leadModal.querySelector('.ds-btn');

            const name = nameInput.value.trim();
            const phone = phoneInput.value.trim();

            // Clear previous errors
            this.clearFormErrors();

            // Client-side validation
            let isValid = true;
            if (!name) {
                this.showFieldError(nameInput, 'نام الزامی است');
                isValid = false;
            } else if (name.length < 2) {
                this.showFieldError(nameInput, 'نام باید حداقل 2 کاراکتر باشد');
                isValid = false;
            } else if (!/^[\u0600-\u06FFa-zA-Z\s]+$/.test(name)) {
                this.showFieldError(nameInput, 'نام فقط می‌تواند شامل حروف باشد');
                isValid = false;
            }

            if (!phone) {
                this.showFieldError(phoneInput, 'شماره تماس الزامی است');
                isValid = false;
            } else if (!/^09\d{9}$/.test(phone)) {
                this.showFieldError(phoneInput, 'شماره تماس نامعتبر است (مثال: 09123456789)');
                isValid = false;
            }

            if (!isValid) return;

            // Show loading state
            btn.innerText = 'در حال پردازش...';
            btn.disabled = true;
            nameInput.disabled = true;
            phoneInput.disabled = true;

            this.apiRequest('/submit-lead', { name, phone })
                .then(res => {
                    if (res.success) {
                        this.leadId = res.lead_id;
                        localStorage.setItem('ds_lead_id', this.leadId);
                        this.showSuccessMessage('اطلاعات با موفقیت ثبت شد!');
                        this.leadModal.classList.remove('show');
                        setTimeout(() => {
                            this.leadModal.style.display = 'none';
                            this.openChat();
                        }, 300);
                    } else {
                        this.showErrorMessage(res.message || 'خطا در ثبت اطلاعات');
                    }
                })
                .catch((error) => {
                    console.error('Lead submission error:', error);
                    this.showErrorMessage('خطای ارتباط با سرور. لطفاً دوباره تلاش کنید.');
                })
                .finally(() => {
                    btn.innerText = 'شروع گفتگو';
                    btn.disabled = false;
                    nameInput.disabled = false;
                    phoneInput.disabled = false;
                });
        },

        showFieldError: function(input, message) {
            input.classList.add('ds-input-error');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'ds-field-error';
            errorDiv.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg><span>${message}</span>`;
            input.parentNode.insertBefore(errorDiv, input.nextSibling);
        },

        clearFormErrors: function() {
            const inputs = this.leadModal.querySelectorAll('.ds-input');
            const errors = this.leadModal.querySelectorAll('.ds-field-error');

            inputs.forEach(input => input.classList.remove('ds-input-error'));
            errors.forEach(error => error.remove());
        },

        showSuccessMessage: function(message) {
            this.showToast(message, 'success');
        },

        showErrorMessage: function(message) {
            this.showToast(message, 'error');
        },

        showToast: function(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `ds-toast ds-toast-${type}`;
            toast.innerHTML = `
                <div class="ds-toast-content">
                    <span class="ds-toast-message">${message}</span>
                </div>
            `;
            document.body.appendChild(toast);

            setTimeout(() => toast.classList.add('ds-toast-show'), 10);
            setTimeout(() => {
                toast.classList.remove('ds-toast-show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        },

        sendMessage: function() {
            const input = document.getElementById('ds-msg-input');
            const message = input.value.trim();
            
            if (!message) return;

            // Check for leadId
            if (!this.leadId) {
                console.warn('No lead ID found, reopening modal');
                this.closeAll();
                this.openLeadModal();
                return;
            }

            this.appendMessage('user', message);
            input.value = '';
            
            const sendBtn = document.getElementById('ds-send-btn');
            sendBtn.disabled = true;
            
            // Show typing indicator
            const typingId = 'typing-' + Date.now();
            this.appendTyping(typingId);

            this.apiRequest('/chat', { 
                message, 
                lead_id: this.leadId,
                history: this.conversationHistory.slice(-10)
            }).then(res => {
                this.removeTyping(typingId);
                if (res.success) {
                    this.appendMessage('assistant', res.reply);
                } else {
                    this.appendMessage('assistant', '⚠️ ' + (res.message || 'خطا در دریافت پاسخ'));
                }
            }).catch((err) => {
                 this.removeTyping(typingId);
                 console.error(err);
                 this.appendMessage('assistant', '⚠️ خطای ارتباط با سرور');
            }).finally(() => {
                sendBtn.disabled = false;
                input.focus();
            });
        },

        appendMessage: function(role, text) {
            const container = document.getElementById('ds-chat-messages');
            const rowDiv = document.createElement('div');
            rowDiv.className = `ds-message-row ${role}`;
            
            const msgDiv = document.createElement('div');
            msgDiv.className = `ds-message ${role}`;
            msgDiv.innerHTML = text.replace(/\n/g, '<br>'); // Simple HTML escape/format
            
            rowDiv.appendChild(msgDiv);
            container.appendChild(rowDiv);
            container.scrollTop = container.scrollHeight;
            
            this.conversationHistory.push({ role, content: text });
        },

        appendTyping: function(id) {
            const container = document.getElementById('ds-chat-messages');
            const rowDiv = document.createElement('div');
            rowDiv.id = id;
            rowDiv.className = `ds-message-row assistant`;
            rowDiv.innerHTML = `<div class="ds-message assistant">...</div>`;
            container.appendChild(rowDiv);
            container.scrollTop = container.scrollHeight;
        },

        removeTyping: function(id) {
            const el = document.getElementById(id);
            if(el) el.remove();
        },

        apiRequest: function(endpoint, data) {
            const url = this.config.apiUrl.replace(/\/$/, '') + '/wp-json/ds-chat/v1' + endpoint;
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            }).then(res => res.json());
        }
    };

    window.DSChatEmbed = DSChatEmbed;
})();