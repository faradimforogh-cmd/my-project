/**
 * Language Manager JavaScript
 * Handles language detection, translation, and RTL/LTR switching
 */

(function($) {
    'use strict';

    if (typeof dsLanguageData === 'undefined') return;

    const LanguageManager = {
        currentLang: dsLanguageData.currentLang || 'en',
        supportedLangs: dsLanguageData.supportedLangs || {},
        isRTL: false,

        init() {
            this.currentLang = this.getStoredLanguage();
            this.isRTL = this.checkRTL(this.currentLang);
            this.applyLanguage(this.currentLang);
            this.initLanguageSelector();
            this.autoDetectLanguage();
        },

        getStoredLanguage() {
            const stored = localStorage.getItem('ds_chat_language');
            if (stored && this.supportedLangs[stored]) {
                return stored;
            }
            return dsLanguageData.currentLang || 'en';
        },

        setLanguage(langCode) {
            if (!this.supportedLangs[langCode]) {
                console.error('Unsupported language:', langCode);
                return;
            }

            this.currentLang = langCode;
            this.isRTL = this.checkRTL(langCode);
            localStorage.setItem('ds_chat_language', langCode);
            
            // Set cookie
            document.cookie = `ds_chat_lang=${langCode}; path=/; max-age=${365 * 24 * 60 * 60}`;
            
            this.applyLanguage(langCode);
            this.updateLanguageSelector(langCode);
            
            // Trigger custom event
            $(document).trigger('ds:language:changed', [langCode, this.isRTL]);
        },

        applyLanguage(langCode) {
            const $container = $('#ds-chat-container');
            const $widget = $('#ds-chat-widget');
            
            // Update RTL/LTR
            if (this.isRTL) {
                $container.addClass('ds-rtl');
                $widget.addClass('ds-rtl');
                document.documentElement.setAttribute('dir', 'rtl');
            } else {
                $container.removeClass('ds-rtl');
                $widget.removeClass('ds-rtl');
                document.documentElement.setAttribute('dir', 'ltr');
            }

            // Update lang attribute
            $container.attr('lang', langCode);
            $widget.attr('lang', langCode);
        },

        checkRTL(langCode) {
            const rtlLangs = ['ar', 'he', 'fa', 'ur', 'yi'];
            return rtlLangs.includes(langCode);
        },

        autoDetectLanguage() {
            if (!dsLanguageData.autoDetect) return;

            // Check if already set
            if (this.getStoredLanguage() !== dsLanguageData.defaultLang) {
                return; // User has manually selected
            }

            // Detect from browser
            const browserLang = navigator.language || navigator.userLanguage;
            const langCode = browserLang.split('-')[0].toLowerCase();

            if (this.supportedLangs[langCode] && langCode !== this.currentLang) {
                this.setLanguage(langCode);
            }
        },

        initLanguageSelector() {
            const selectorHTML = `
                <div id="ds-language-selector" class="ds-language-selector">
                    <button type="button" class="ds-lang-btn" aria-label="تغییر زبان" aria-haspopup="true" aria-expanded="false">
                        <span class="ds-lang-flag">${this.supportedLangs[this.currentLang]?.flag || '🌐'}</span>
                        <span class="ds-lang-code">${this.currentLang.toUpperCase()}</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="ds-lang-dropdown" role="menu">
                        ${this.buildLanguageList()}
                    </div>
                </div>
            `;

            // Add to chat header
            $('.ds-chat-header').prepend(selectorHTML);

            // Bind events
            $('.ds-lang-btn').on('click', (e) => {
                e.stopPropagation();
                $('.ds-lang-dropdown').toggleClass('show');
                $('.ds-lang-btn').attr('aria-expanded', $('.ds-lang-dropdown').hasClass('show'));
            });

            $(document).on('click', (e) => {
                if (!$(e.target).closest('.ds-language-selector').length) {
                    $('.ds-lang-dropdown').removeClass('show');
                    $('.ds-lang-btn').attr('aria-expanded', 'false');
                }
            });

            // Language item click
            $(document).on('click', '.ds-lang-item', (e) => {
                const langCode = $(e.currentTarget).data('lang');
                if (langCode) {
                    this.setLanguage(langCode);
                    $('.ds-lang-dropdown').removeClass('show');
                    $('.ds-lang-btn').attr('aria-expanded', 'false');
                }
            });
        },

        buildLanguageList() {
            let html = '';
            for (const [code, lang] of Object.entries(this.supportedLangs)) {
                const isActive = code === this.currentLang;
                html += `
                    <div class="ds-lang-item ${isActive ? 'active' : ''}" 
                         data-lang="${code}" 
                         role="menuitem"
                         aria-label="${lang.native}">
                        <span class="ds-lang-flag">${lang.flag}</span>
                        <span class="ds-lang-name">${lang.native}</span>
                        ${isActive ? '<span class="ds-lang-check">✓</span>' : ''}
                    </div>
                `;
            }
            return html;
        },

        updateLanguageSelector(langCode) {
            $('.ds-lang-flag').first().text(this.supportedLangs[langCode]?.flag || '🌐');
            $('.ds-lang-code').first().text(langCode.toUpperCase());
            
            $('.ds-lang-item').removeClass('active');
            $(`.ds-lang-item[data-lang="${langCode}"]`).addClass('active');
        },

        detectTextLanguage(text) {
            return new Promise((resolve, reject) => {
                $.post(dsLanguageData.ajaxUrl, {
                    action: 'ds_detect_language',
                    nonce: dsLanguageData.nonce,
                    text: text
                })
                .done((res) => {
                    if (res.success) {
                        resolve(res.data);
                    } else {
                        reject(res.data);
                    }
                })
                .fail(() => reject('Network error'));
            });
        },

        translateText(text, targetLang, sourceLang = null) {
            return new Promise((resolve, reject) => {
                $.post(dsLanguageData.ajaxUrl, {
                    action: 'ds_translate_message',
                    nonce: dsLanguageData.nonce,
                    text: text,
                    target_lang: targetLang,
                    source_lang: sourceLang
                })
                .done((res) => {
                    if (res.success) {
                        resolve(res.data.translated_text);
                    } else {
                        reject(res.data);
                    }
                })
                .fail(() => reject('Network error'));
            });
        }
    };

    // Initialize on document ready
    $(document).ready(() => {
        LanguageManager.init();
    });

    // Expose globally
    window.DSLanguageManager = LanguageManager;

})(jQuery);

