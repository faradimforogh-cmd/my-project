/**
 * DeepSeek Chat Widget - Clean & Modern JavaScript
 * Standardized functionality with proper form handling and accessibility
 *
 * @package DeepSeek_Chat
 * @version 6.0.0
 * @path assets/js/chat-modern-ui.js
 */

(function () {
    'use strict';

    if (typeof dsChatData === 'undefined') {
        console.warn('dsChatData is not defined. Chat widget will not initialize.');
        return;
    }

    /**
     * Chat Widget Manager
     */
    const DsChatWidget = {
        // State
        state: {
            isOpen: false,
            leadId: null,
            isLoading: false,
        },

        // Configuration
        config: {
            apiUrl: dsChatData.ajaxUrl,
            nonce: dsChatData.nonce,
            storagePrefix: 'ds_chat_',
        },

        // DOM Elements
        elements: {},

        /**
         * Initialize the widget
         */
        init() {
            this.cacheElements();
            this.bindEvents();
            this.restoreState();
            this.setupKeyboardNavigation();
            console.log('🚀 DeepSeek Chat Widget Initialized');
        },

        /**
         * Cache DOM elements
         */
        cacheElements() {
            this.elements = {
                bubble: document.getElementById('ds-chat-bubble'),
                widget: document.getElementById('ds-chat-widget'),
                chatBody: document.getElementById('ds-chat-body'),
                messageInput: document.getElementById('ds-message-input'),
                sendButton: document.querySelector('.ds-send-button'),
                closeButton: document.querySelector('.ds-close-button'),
                messageForm: document.getElementById('ds-message-form'),
                leadModal: document.getElementById('ds-lead-modal'),
                leadForm: document.getElementById('ds-lead-form'),
                modalClose: document.querySelector('.ds-modal-close'),
                suggestions: document.querySelectorAll('.ds-suggestion-chip'),
            };
        },

        /**
         * Bind event listeners
         */
        bindEvents() {
            // Bubble interactions
            if (this.elements.bubble) {
                this.elements.bubble.addEventListener('click', () => this.toggle());
                this.elements.bubble.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.toggle();
                    }
                });
            }

            // Widget interactions
            if (this.elements.closeButton) {
                this.elements.closeButton.addEventListener('click', () => this.close());
            }

            // Message form
            if (this.elements.messageForm) {
                this.elements.messageForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.sendMessage();
                });
            }

            // Message input
            if (this.elements.messageInput) {
                this.elements.messageInput.addEventListener('input', () => this.updateSendButton());
                this.elements.messageInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        this.sendMessage();
                    }
                });
            }

            // Suggestion chips
            this.elements.suggestions.forEach(chip => {
                chip.addEventListener('click', () => {
                    const question = chip.dataset.question;
                    if (question && this.elements.messageInput) {
                        this.elements.messageInput.value = question;
                        this.updateSendButton();
                        this.elements.messageInput.focus();
                    }
                });
            });

            // Lead modal
            if (this.elements.modalClose) {
                this.elements.modalClose.addEventListener('click', () => this.closeLeadModal());
            }

            if (this.elements.leadModal) {
                this.elements.leadModal.addEventListener('click', (e) => {
                    if (e.target === this.elements.leadModal) {
                        this.closeLeadModal();
                    }
                });
            }

            // Lead form
            if (this.elements.leadForm) {
                this.elements.leadForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.submitLeadForm();
                });
            }

            // Outside click to close
            document.addEventListener('click', (e) => this.handleOutsideClick(e));

            // Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (this.state.isOpen) {
                        this.close();
                    } else if (this.elements.leadModal && !this.elements.leadModal.hidden) {
                        this.closeLeadModal();
                    }
                }
            });
        },

        /**
         * Setup keyboard navigation
         */
        setupKeyboardNavigation() {
            // Focus trap for modal
            if (this.elements.leadModal) {
                this.elements.leadModal.addEventListener('keydown', (e) => {
                    if (e.key === 'Tab') {
                        this.trapFocus(e, this.elements.leadModal);
                    }
                });
            }
        },

        /**
         * Trap focus within modal
         */
        trapFocus(e, container) {
            const focusableElements = container.querySelectorAll(
                'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
            );
            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];

            if (e.shiftKey) {
                if (document.activeElement === firstElement) {
                    lastElement.focus();
                    e.preventDefault();
                }
            } else {
                if (document.activeElement === lastElement) {
                    firstElement.focus();
                    e.preventDefault();
                }
            }
        },

        /**
         * Toggle widget visibility
         */
        toggle() {
            if (this.state.isOpen) {
                this.close();
            } else {
                this.open();
            }
        },

        /**
         * Open the widget
         */
        open() {
            this.state.isOpen = true;
            this.elements.widget.hidden = false;
            this.elements.bubble.setAttribute('aria-expanded', 'true');

            // Focus management
            setTimeout(() => {
                if (this.elements.messageInput) {
                    this.elements.messageInput.focus();
                }
            }, 100);

            localStorage.setItem(this.config.storagePrefix + 'open', 'true');
        },

        /**
         * Close the widget
         */
        close() {
            this.state.isOpen = false;
            this.elements.widget.hidden = true;
            this.elements.bubble.setAttribute('aria-expanded', 'false');
            this.elements.bubble.focus();

            localStorage.setItem(this.config.storagePrefix + 'open', 'false');
        },

        /**
         * Handle outside clicks
         */
        handleOutsideClick(e) {
            if (this.state.isOpen &&
                !this.elements.widget.contains(e.target) &&
                !this.elements.bubble.contains(e.target)) {
                this.close();
            }
        },

        /**
         * Update send button state
         */
        updateSendButton() {
            if (!this.elements.sendButton || !this.elements.messageInput) return;

            const hasText = this.elements.messageInput.value.trim().length > 0;
            this.elements.sendButton.disabled = !hasText;
        },

        /**
         * Send a message
         */
        async sendMessage() {
            if (!this.elements.messageInput || this.state.isLoading) return;

            const message = this.elements.messageInput.value.trim();
            if (!message) return;

            // Check if lead form is needed
            if (!this.state.leadId) {
                this.showLeadModal();
                return;
            }

            // Clear input and disable
            this.elements.messageInput.value = '';
            this.updateSendButton();
            this.setLoading(true);

            // Add user message
            this.addMessage(message, 'user');

            try {
                const response = await fetch(this.config.apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ds_chat_message_frontend',
                        nonce: this.config.nonce,
                        lead_id: this.state.leadId,
                        message: message,
                    }),
                });

                const data = await response.json();

                if (data.success && data.data?.reply) {
                    this.addMessage(data.data.reply, 'assistant');
                } else {
                    this.addMessage('متأسفانه نتوانستم پاسخ دهم. لطفا دوباره تلاش کنید.', 'assistant');
                }
            } catch (error) {
                console.error('Message send error:', error);
                this.addMessage('خطا در ارسال پیام. لطفا اتصال اینترنت خود را بررسی کنید.', 'assistant');
            } finally {
                this.setLoading(false);
            }
        },

        /**
         * Add message to chat
         */
        addMessage(text, sender) {
            if (!this.elements.chatBody) return;

            const messageDiv = document.createElement('div');
            messageDiv.className = `ds-message ds-message-${sender}`;

            const now = new Date();
            const timeString = now.toLocaleTimeString('fa-IR', {
                hour: '2-digit',
                minute: '2-digit'
            });

            messageDiv.innerHTML = `
                <div class="ds-message-content">
                    ${this.escapeHtml(text)}
                    <time class="ds-message-time">${timeString}</time>
                </div>
            `;

            this.elements.chatBody.appendChild(messageDiv);
            this.scrollToBottom();

            // Announce to screen readers
            this.announceToScreenReader(`${sender === 'user' ? 'شما' : 'پشتیبانی'}: ${text}`);
        },

        /**
         * Scroll chat to bottom
         */
        scrollToBottom() {
            if (!this.elements.chatBody) return;

            setTimeout(() => {
                this.elements.chatBody.scrollTop = this.elements.chatBody.scrollHeight;
            }, 100);
        },

        /**
         * Show lead capture modal
         */
        showLeadModal() {
            if (!this.elements.leadModal) return;

            this.elements.leadModal.hidden = false;
            this.elements.leadModal.setAttribute('aria-hidden', 'false');

            // Focus first input
            setTimeout(() => {
                const firstInput = this.elements.leadModal.querySelector('input');
                if (firstInput) firstInput.focus();
            }, 100);
        },

        /**
         * Close lead modal
         */
        closeLeadModal() {
            if (!this.elements.leadModal) return;

            this.elements.leadModal.hidden = true;
            this.elements.leadModal.setAttribute('aria-hidden', 'true');

            // Return focus to trigger element
            if (this.elements.messageInput) {
                this.elements.messageInput.focus();
            }
        },

        /**
         * Submit lead form
         */
        async submitLeadForm() {
            if (!this.elements.leadForm || this.state.isLoading) return;

            const formData = new FormData(this.elements.leadForm);
            const submitButton = this.elements.leadForm.querySelector('.ds-submit-button');
            const buttonText = submitButton.querySelector('.ds-button-text');
            const buttonLoading = submitButton.querySelector('.ds-button-loading');

            // Validation
            const name = formData.get('name')?.trim();
            const phone = formData.get('phone')?.trim();

            if (!name || !phone) {
                this.showFormError('لطفا نام و شماره موبایل را وارد کنید.');
                return;
            }

            if (!/^09[0-9]{9}$/.test(phone)) {
                this.showFormError('شماره موبایل باید با 09 شروع شود و 11 رقم باشد.');
                return;
            }

            // Clear previous errors
            this.clearFormErrors();

            // Show loading
            this.setLoading(true, submitButton, buttonText, buttonLoading);

            try {
                const response = await fetch(this.config.apiUrl, {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ds_submit_lead_frontend',
                        nonce: this.config.nonce,
                        name: name,
                        phone: phone,
                        email: formData.get('email')?.trim() || '',
                        message: formData.get('message')?.trim() || '',
                    }),
                });

                const data = await response.json();

                if (data.success && data.data?.lead_id) {
                    this.state.leadId = data.data.lead_id;
                    localStorage.setItem(this.config.storagePrefix + 'lead_id', this.state.leadId);

                    // Close modal and show success
                    this.closeLeadModal();
                    this.addMessage('اطلاعات شما ثبت شد. حالا می‌توانید سوالتان را بپرسید.', 'assistant');

                    // Focus on message input
                    setTimeout(() => {
                        if (this.elements.messageInput) {
                            this.elements.messageInput.focus();
                        }
                    }, 500);
                } else {
                    this.showFormError(data.data?.message || 'خطا در ثبت اطلاعات. لطفا دوباره تلاش کنید.');
                }
            } catch (error) {
                console.error('Lead submission error:', error);
                this.showFormError('خطا در اتصال. لطفا اتصال اینترنت خود را بررسی کنید.');
            } finally {
                this.setLoading(false, submitButton, buttonText, buttonLoading);
            }
        },

        /**
         * Show form error
         */
        showFormError(message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'ds-form-error';
            errorDiv.setAttribute('role', 'alert');
            errorDiv.textContent = message;

            const form = this.elements.leadForm;
            const existingError = form.querySelector('.ds-form-error');
            if (existingError) {
                existingError.remove();
            }

            form.insertBefore(errorDiv, form.lastElementChild);
        },

        /**
         * Clear form errors
         */
        clearFormErrors() {
            const errors = this.elements.leadForm?.querySelectorAll('.ds-form-error');
            errors.forEach(error => error.remove());
        },

        /**
         * Set loading state
         */
        setLoading(loading, button = null, textElement = null, loadingElement = null) {
            this.state.isLoading = loading;

            if (button && textElement && loadingElement) {
                button.disabled = loading;
                textElement.hidden = loading;
                loadingElement.hidden = !loading;
            }

            // Update send button
            if (this.elements.sendButton) {
                this.elements.sendButton.disabled = loading || !this.elements.messageInput?.value.trim();
            }
        },

        /**
         * Restore state from localStorage
         */
        restoreState() {
            const savedOpen = localStorage.getItem(this.config.storagePrefix + 'open');
            const leadId = localStorage.getItem(this.config.storagePrefix + 'lead_id');

            if (leadId) {
                this.state.leadId = leadId;
            }

            if (savedOpen === 'true') {
                setTimeout(() => this.open(), 500);
            }
        },

        /**
         * Announce to screen readers
         */
        announceToScreenReader(message) {
            const announcement = document.createElement('div');
            announcement.setAttribute('aria-live', 'polite');
            announcement.setAttribute('aria-atomic', 'true');
            announcement.style.position = 'absolute';
            announcement.style.left = '-10000px';
            announcement.style.width = '1px';
            announcement.style.height = '1px';
            announcement.style.overflow = 'hidden';

            announcement.textContent = message;
            document.body.appendChild(announcement);

            setTimeout(() => {
                document.body.removeChild(announcement);
            }, 1000);
        },

        /**
         * Escape HTML
         */
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => DsChatWidget.init());
    } else {
        DsChatWidget.init();
    }

    // Expose for debugging
    window.DsChatWidget = DsChatWidget;
})();
