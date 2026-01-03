/**
 * Voice Manager JavaScript
 * Handles Speech-to-Text and Text-to-Speech
 */

(function($) {
    'use strict';

    const VoiceManager = {
        recognition: null,
        synthesis: window.speechSynthesis,
        isListening: false,
        isSpeaking: false,
        currentUtterance: null,

        init() {
            this.initSpeechRecognition();
            this.initTextToSpeech();
            this.initVoiceButton();
        },

        initSpeechRecognition() {
            if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
                console.warn('Speech Recognition not supported');
                return;
            }

            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            this.recognition = new SpeechRecognition();
            
            // Configure recognition
            this.recognition.continuous = false;
            this.recognition.interimResults = true;
            this.recognition.lang = this.getLanguageCode();

            // Events
            this.recognition.onstart = () => {
                this.isListening = true;
                this.updateVoiceButton('listening');
                $(document).trigger('ds:voice:recognition:start');
            };

            this.recognition.onresult = (event) => {
                let interimTranscript = '';
                let finalTranscript = '';

                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const transcript = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        finalTranscript += transcript + ' ';
                    } else {
                        interimTranscript += transcript;
                    }
                }

                // Update input with interim results
                if (interimTranscript) {
                    $('#ds-message-input').val(interimTranscript);
                }

                // Final result
                if (finalTranscript) {
                    $('#ds-message-input').val(finalTranscript.trim());
                    $(document).trigger('ds:voice:recognition:result', [finalTranscript.trim()]);
                }
            };

            this.recognition.onerror = (event) => {
                console.error('Speech recognition error:', event.error);
                this.isListening = false;
                this.updateVoiceButton('idle');
                
                let errorMsg = 'خطا در تشخیص گفتار';
                switch (event.error) {
                    case 'no-speech':
                        errorMsg = 'صدایی تشخیص داده نشد';
                        break;
                    case 'audio-capture':
                        errorMsg = 'میکروفون در دسترس نیست';
                        break;
                    case 'not-allowed':
                        errorMsg = 'دسترسی به میکروفون مجاز نیست';
                        break;
                }
                
                if (typeof DSChat !== 'undefined' && DSChat.showToast) {
                    DSChat.showToast(errorMsg, 'error');
                }
                
                $(document).trigger('ds:voice:recognition:error', [event.error]);
            };

            this.recognition.onend = () => {
                this.isListening = false;
                this.updateVoiceButton('idle');
                $(document).trigger('ds:voice:recognition:end');
            };
        },

        initTextToSpeech() {
            if (!this.synthesis) {
                console.warn('Text-to-Speech not supported');
                return;
            }

            // Get available voices
            this.loadVoices();
            
            // Chrome loads voices asynchronously
            if (this.synthesis.onvoiceschanged !== undefined) {
                this.synthesis.onvoiceschanged = () => this.loadVoices();
            }
        },

        loadVoices() {
            const voices = this.synthesis.getVoices();
            // Store voices for later use
            this.voices = voices;
        },

        getLanguageCode() {
            // Get current language from Language Manager
            if (window.DSLanguageManager) {
                return window.DSLanguageManager.currentLang || 'en-US';
            }
            return 'en-US';
        },

        getVoiceForLanguage(langCode) {
            if (!this.voices || this.voices.length === 0) {
                return null;
            }

            // Try to find a voice matching the language
            const langPrefix = langCode.split('-')[0];
            
            // Priority: exact match > language match > default
            let voice = this.voices.find(v => v.lang.startsWith(langCode));
            if (!voice) {
                voice = this.voices.find(v => v.lang.startsWith(langPrefix));
            }
            if (!voice) {
                voice = this.voices.find(v => v.default);
            }
            
            return voice || this.voices[0];
        },

        startListening() {
            if (!this.recognition) {
                if (typeof DSChat !== 'undefined' && DSChat.showToast) {
                    DSChat.showToast('تشخیص گفتار در این مرورگر پشتیبانی نمی‌شود', 'error');
                }
                return;
            }

            if (this.isListening) {
                this.stopListening();
                return;
            }

            // Request microphone permission
            navigator.mediaDevices.getUserMedia({ audio: true })
                .then(() => {
                    this.recognition.lang = this.getLanguageCode();
                    this.recognition.start();
                })
                .catch((error) => {
                    console.error('Microphone permission denied:', error);
                    if (typeof DSChat !== 'undefined' && DSChat.showToast) {
                        DSChat.showToast('دسترسی به میکروفون مجاز نیست', 'error');
                    }
                });
        },

        stopListening() {
            if (this.recognition && this.isListening) {
                this.recognition.stop();
            }
        },

        speak(text, options = {}) {
            if (!this.synthesis) {
                console.warn('Text-to-Speech not supported');
                return;
            }

            // Stop any current speech
            this.stopSpeaking();

            const utterance = new SpeechSynthesisUtterance(text);
            
            // Configure voice
            const langCode = options.lang || this.getLanguageCode();
            const voice = this.getVoiceForLanguage(langCode);
            if (voice) {
                utterance.voice = voice;
                utterance.lang = voice.lang;
            } else {
                utterance.lang = langCode;
            }

            // Configure options
            utterance.rate = options.rate || 1.0;
            utterance.pitch = options.pitch || 1.0;
            utterance.volume = options.volume || 1.0;

            // Events
            utterance.onstart = () => {
                this.isSpeaking = true;
                this.currentUtterance = utterance;
                this.updateVoiceButton('speaking');
                $(document).trigger('ds:voice:speak:start', [text]);
            };

            utterance.onend = () => {
                this.isSpeaking = false;
                this.currentUtterance = null;
                this.updateVoiceButton('idle');
                $(document).trigger('ds:voice:speak:end');
            };

            utterance.onerror = (event) => {
                console.error('Speech synthesis error:', event.error);
                this.isSpeaking = false;
                this.currentUtterance = null;
                this.updateVoiceButton('idle');
                $(document).trigger('ds:voice:speak:error', [event.error]);
            };

            this.synthesis.speak(utterance);
        },

        stopSpeaking() {
            if (this.synthesis && this.isSpeaking) {
                this.synthesis.cancel();
                this.isSpeaking = false;
                this.currentUtterance = null;
                this.updateVoiceButton('idle');
            }
        },

        initVoiceButton() {
            // Add voice button to chat footer
            const voiceButtonHTML = `
                <button 
                    type="button" 
                    id="ds-voice-btn" 
                    class="ds-voice-btn"
                    aria-label="گفتار به متن"
                    title="گفتار به متن">
                    <svg class="ds-voice-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                        <line x1="12" y1="19" x2="12" y2="23"></line>
                        <line x1="8" y1="23" x2="16" y2="23"></line>
                    </svg>
                    <span class="ds-voice-pulse"></span>
                </button>
            `;

            $('.ds-input-wrapper').prepend(voiceButtonHTML);

            // Bind click event
            $('#ds-voice-btn').on('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.startListening();
            });

            // Add speak button for assistant messages
            $(document).on('click', '.ds-speak-btn', (e) => {
                e.preventDefault();
                const $message = $(e.currentTarget).closest('.ds-message-row');
                const text = $message.find('.ds-chat-message').text().trim();
                if (text) {
                    this.speak(text);
                }
            });
        },

        updateVoiceButton(state) {
            const $btn = $('#ds-voice-btn');
            const $icon = $btn.find('.ds-voice-icon');
            const $pulse = $btn.find('.ds-voice-pulse');

            $btn.removeClass('listening speaking');
            $pulse.removeClass('active');

            switch (state) {
                case 'listening':
                    $btn.addClass('listening');
                    $pulse.addClass('active');
                    $btn.attr('aria-label', 'در حال گوش دادن...');
                    break;
                case 'speaking':
                    $btn.addClass('speaking');
                    $btn.attr('aria-label', 'در حال پخش صدا...');
                    break;
                default:
                    $btn.attr('aria-label', 'گفتار به متن');
            }
        },

        // Auto-speak assistant messages (optional)
        enableAutoSpeak(enabled = true) {
            this.autoSpeak = enabled;
        }
    };

    // Initialize on document ready
    $(document).ready(() => {
        VoiceManager.init();
    });

    // Auto-speak assistant messages if enabled
    $(document).on('ds:message:received', (e, message) => {
        if (VoiceManager.autoSpeak && message.role === 'assistant') {
            VoiceManager.speak(message.text);
        }
    });

    // Expose globally
    window.DSVoiceManager = VoiceManager;

})(jQuery);

