/**
 * DeepSeek Chat Admin Script
 * Updated for Drag & Drop and Unified Tree Navigation.
 * Refactored: Replaced deprecated jQuery methods (e.g., .click(), .submit()) with .on('click', ...) for modern standards.
 * Fixed: Added Success Notice after file upload.
 *
 * @package DeepSeek_Chat
 * @since 4.3.14
 * @path assets/js/admin-script.js
 */
(function($) {
    'use strict';

    if (typeof dsAdminData === 'undefined') return;

    $(document).ready(function() {
        initKnowledgeBase();
        initConversations(); 
        initWebCrawler();
        initSettings(); 
        initAgentManagement();
        initKnowledgeGroups();
    });

    // --- Utility Functions ---
    function dsShowNotice(message, type = 'info') { 
        const noticeClass = `notice-${type}`;
        $('.ds-admin-notice').remove();
        const $notice = $(`
            <div class="notice ${noticeClass} is-dismissible ds-admin-notice" role="alert" aria-live="polite" style="margin-top:15px">
                <p>${message}</p>
            </div>
        `);
        $('.wrap h1').first().after($notice);
        $notice.append('<button type="button" class="notice-dismiss" aria-label="بستن اعلان"><span class="screen-reader-text">Dismiss</span></button>');
        $notice.find('.notice-dismiss').on('click', () => $notice.remove());
        if(type==='success' || type==='info') setTimeout(() => $notice.fadeOut(()=>$notice.remove()), 7000);
    }
    
    function dsToggleButtonLoading($btn, state) {
        if(state) {
            $btn.prop('disabled', true).attr('aria-busy', 'true');
            $btn.find('.spinner').addClass('is-active');
            if ($btn.find('.button-text').length === 0) {
                const text = $btn.text();
                $btn.html(`<span class="button-text">${text}</span><span class="spinner is-active"></span>`);
            } else {
                $btn.find('.spinner').addClass('is-active');
            }
        } else {
            $btn.prop('disabled', false).attr('aria-busy', 'false');
            $btn.find('.spinner').removeClass('is-active');
        }
    }
    
    // Confirmation Dialog
    function dsConfirm(message, callback) {
        const $modal = $(`
            <div class="ds-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="ds-confirm-title">
                <div class="ds-confirm-backdrop"></div>
                <div class="ds-confirm-content">
                    <h3 id="ds-confirm-title">تأیید عملیات</h3>
                    <p>${message}</p>
                    <div class="ds-confirm-actions">
                        <button class="button button-primary ds-confirm-yes">بله، ادامه بده</button>
                        <button class="button ds-confirm-no">انصراف</button>
                    </div>
                </div>
            </div>
        `);
        
        $('body').append($modal);
        $modal.fadeIn(200);
        
        $modal.find('.ds-confirm-yes').on('click', () => {
            $modal.fadeOut(200, () => $modal.remove());
            callback(true);
        });
        
        $modal.find('.ds-confirm-no, .ds-confirm-backdrop').on('click', () => {
            $modal.fadeOut(200, () => $modal.remove());
            callback(false);
        });
        
        // Focus first button
        setTimeout(() => $modal.find('.ds-confirm-yes')[0]?.focus(), 250);
    }
    
    // Progress Bar
    function dsShowProgress(percent, message = '') {
        let $progress = $('.ds-progress-bar');
        
        if ($progress.length === 0) {
            $progress = $(`
                <div class="ds-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div class="ds-progress-fill"></div>
                    <div class="ds-progress-text"></div>
                </div>
            `);
            $('.wrap h1').first().after($progress);
        }
        
        $progress.attr('aria-valuenow', percent);
        $progress.find('.ds-progress-fill').css('width', percent + '%');
        $progress.find('.ds-progress-text').text(message || `${percent}%`);
        
        if (percent >= 100) {
            setTimeout(() => $progress.fadeOut(() => $progress.remove()), 1000);
        }
    }
    
    // Bulk Actions Handler
    function dsInitBulkActions(selector, actions) {
        const $container = $(selector);
        const $bulkSelect = $container.find('.ds-bulk-select');
        const $bulkAction = $container.find('.ds-bulk-action');
        const $bulkApply = $container.find('.ds-bulk-apply');
        
        // Select All
        $bulkSelect.on('change', function() {
            const isChecked = $(this).is(':checked');
            $container.find('.ds-item-checkbox').prop('checked', isChecked);
            dsUpdateBulkCount($container);
        });
        
        // Individual checkbox
        $container.on('change', '.ds-item-checkbox', function() {
            dsUpdateBulkCount($container);
        });
        
        // Apply bulk action
        $bulkApply.on('click', function() {
            const action = $bulkAction.val();
            const $checked = $container.find('.ds-item-checkbox:checked');
            
            if (!action || $checked.length === 0) {
                dsShowNotice('لطفاً یک عملیات و حداقل یک مورد انتخاب کنید', 'warning');
                return;
            }
            
            const ids = $checked.map(function() {
                return $(this).val();
            }).get();
            
            if (actions[action]) {
                dsConfirm(`آیا مطمئن هستید که می‌خواهید این عملیات را روی ${ids.length} مورد انجام دهید؟`, (confirmed) => {
                    if (confirmed) {
                        actions[action](ids);
                    }
                });
            }
        });
    }
    
    function dsUpdateBulkCount($container) {
        const count = $container.find('.ds-item-checkbox:checked').length;
        const $count = $container.find('.ds-bulk-count');
        
        if (count > 0) {
            if ($count.length === 0) {
                $container.find('.ds-bulk-actions').append(`<span class="ds-bulk-count">${count} مورد انتخاب شده</span>`);
            } else {
                $count.text(`${count} مورد انتخاب شده`);
            }
        } else {
            $count.remove();
        }
    }

     function dsEscapeHtml(text) {
         if (typeof text !== 'string') return '';
         const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
         return text.replace(/[&<>"']/g, m => map[m]);
     }

     function dsFormatMessageContent(text) {
         if (!text) return '';
         text = dsEscapeHtml(text);
         const urlPattern = /(https?:\/\/[^\s<>"]+)/gi;
         text = text.replace(urlPattern, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>');
         text = text.replace(/\n/g, '<br>');
         return text;
     }

    /**
     * Knowledge Base Module
     */
    function initKnowledgeBase() {
        const $page = $('#ds-knowledge-base-page');
        if (!$page.length) return;

        const $filesGridContainer = $('#ds-files-grid-container');
        const $fileCards = $filesGridContainer.find('.ds-file-card');
        const $viewTitle = $('#ds-current-view-title');
        const $searchFiles = $('#ds-search-files');
        const $folderItems = $('.ds-tree-content');
        const $uploadForm = $('#ds-upload-form');
        const $fileInput = $('#ds-knowledge-file');
        const $uploadSubmitBtn = $('#ds-upload-submit-btn');


        // --- 1. Tree Navigation (Filtering) ---
        
        // Toggle Group Accordion & Filter on Group/Folder Click
        $folderItems.on('click', function(e) {
            e.stopPropagation();
            const $this = $(this);
            const $parentLi = $this.closest('li');
            const type = $this.data('type'); 

            // 1. Toggle Accordion
            if ($this.hasClass('ds-group-header')) {
                const $subUl = $parentLi.find('.ds-tree-folders');
                $parentLi.toggleClass('open');
                $subUl.slideToggle(200);
            }
            
            // 2. Handle Filtering Logic
            let groupId = null;
            let folder = null;
            let titleText = 'همه فایل‌ها';

            if (type === 'all') {
                groupId = null;
            } else {
                groupId = $this.data('group') || $parentLi.data('group-id');
                folder = $this.data('folder'); 
                
                if (typeof folder === 'undefined') {
                    folder = null;
                }
                titleText = $this.find('.text').text();
            }

            filterFiles(groupId, folder);

            // 3. Update Active State
            $('.ds-tree-content').removeClass('active');
            $this.addClass('active');
            $viewTitle.text(titleText);
            
            $searchFiles.val('');
        });

        function filterFiles(groupId, folder) {
            $fileCards.each(function() {
                const fGid = $(this).data('group-id');
                const fFolder = $(this).data('folder');
                
                let show = true;

                if (groupId !== null && fGid != groupId) {
                    show = false;
                }

                if (show && folder !== null) {
                    show = (fFolder == folder);
                }

                $(this).toggle(show);
            });
        }
        
        // Search within all loaded files
        $searchFiles.on('keyup', function() {
            const term = $(this).val().toLowerCase();
            $fileCards.each(function() {
                const name = $(this).data('filename').toLowerCase();
                $(this).toggle(name.includes(term));
            });
        });

        // --- 2. Drag & Drop Logic ---
        
        // Source: File Card
        $(document).on('dragstart', '.ds-file-card', function(e) {
            const fileId = $(this).data('file-id');
            $(this).addClass('is-dragging');
            if(e.originalEvent && e.originalEvent.dataTransfer) {
                e.originalEvent.dataTransfer.setData('text/plain', fileId);
                e.originalEvent.dataTransfer.effectAllowed = 'move';
            }
        });

        $(document).on('dragend', '.ds-file-card', function() {
            $(this).removeClass('is-dragging');
            $('.ds-drop-target').removeClass('drag-over');
        });

        // Target: Sidebar Items (Groups & Folders)
        const $dropTargets = $('.ds-drop-target');

        $dropTargets.on('dragover', function(e) {
            e.preventDefault(); 
            $(this).addClass('drag-over');
            if(e.originalEvent && e.originalEvent.dataTransfer) {
                 e.originalEvent.dataTransfer.dropEffect = 'move';
            }
        });

        $dropTargets.on('dragleave', function() {
            $(this).removeClass('drag-over');
        });

        $dropTargets.on('drop', function(e) {
            e.preventDefault();
            $(this).removeClass('drag-over');
            
            let fileId = null;
            if(e.originalEvent && e.originalEvent.dataTransfer) {
                 fileId = e.originalEvent.dataTransfer.getData('text/plain');
            }
            if (!fileId) return;

            const targetGroup = $(this).data('group'); 
            const targetFolder = $(this).data('folder'); 
            const dropType = $(this).data('drop-type');

            const finalFolder = (dropType === 'group' || targetFolder === '') ? '' : targetFolder;
            
            updateFileLocation(fileId, targetGroup, finalFolder);
        });

        function updateFileLocation(fileId, groupId, folder) {
            const $card = $(`.ds-file-card[data-file-id="${fileId}"]`);
            $card.fadeOut(200); 

            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_update_file_folder',
                nonce: dsAdminData.nonce,
                file_id: fileId,
                group_id: groupId,
                folder: folder
            }, function(res) {
                if (res.success) {
                    dsShowNotice('فایل با موفقیت منتقل شد.', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                    dsShowNotice('خطا در انتقال: ' + res.data.message, 'error');
                    $card.fadeIn();
                }
            }).fail(function() {
                 dsShowNotice('خطای سرور در انتقال فایل.', 'error');
                 $card.fadeIn();
            });
        }

        // --- 3. Upload & Other Actions ---
        
        // Toggle Upload
        $('.ds-toggle-upload').on('click', function() {
            $(this).closest('.ds-upload-card').find('.ds-upload-content').slideToggle();
            $(this).find('.dashicons').toggleClass('dashicons-arrow-down-alt2 dashicons-arrow-up-alt2');
        });
        
        // File selection
        $(document).on('click', '.ds-upload-trigger', () => $fileInput.trigger('click'));
        $fileInput.on('change', function() { 
            if(this.files.length) {
                $('#ds-upload-filename').text(this.files[0].name);
                $uploadSubmitBtn.prop('disabled', false);
            } else {
                $('#ds-upload-filename').text('');
                $uploadSubmitBtn.prop('disabled', true);
            }
        });

        // Form submission (UPDATED to show success notice)
        $uploadForm.on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'ds_upload_knowledge_file');
            formData.append('nonce', dsAdminData.nonce);
            
            dsToggleButtonLoading($uploadSubmitBtn, true);

            $.ajax({
                url: dsAdminData.ajaxUrl, type: 'POST', data: formData,
                processData: false, contentType: false,
                success: function(res) {
                    if (res.success) {
                        // SHOW SUCCESS MESSAGE
                        dsShowNotice(res.data.message || 'فایل با موفقیت آپلود و پردازش شد.', 'success');
                        
                        // HIDE UPLOAD CONTENT AND RELOAD
                        $('.ds-upload-content').slideUp(200);
                        $('.ds-toggle-upload').find('.dashicons').removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
                        setTimeout(() => location.reload(), 1500);
                    }
                    else dsShowNotice(res.data.message || 'خطا در آپلود', 'error');
                },
                error: function() {
                    dsShowNotice('خطای سرور در آپلود.', 'error');
                },
                complete: () => dsToggleButtonLoading($uploadSubmitBtn, false)
            });
        });

        // Delete File
        $(document).on('click', '.ds-delete-file', function() {
            if(!confirm(dsAdminData.i18n.confirm_delete)) return;
            const $btn = $(this);
            const id = $btn.closest('.ds-file-card').data('file-id');
             dsToggleButtonLoading($btn, true, '<span class="dashicons dashicons-trash"></span>');
            $.post(dsAdminData.ajaxUrl, { action: 'ds_delete_knowledge_file', nonce: dsAdminData.nonce, file_id: id }, function(res) {
                dsToggleButtonLoading($btn, false, '<span class="dashicons dashicons-trash"></span>');
                if(res.success) {
                    $btn.closest('.ds-file-card').fadeOut();
                    dsShowNotice('فایل حذف شد.', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                     dsShowNotice(res.data.message || 'خطا در حذف', 'error');
                }
            });
        });
        
        // Edit logic (standard)
        const $editModal = $('#ds-edit-file-modal');
        $(document).on('click', '.ds-edit-file', function() {
            const id = $(this).closest('.ds-file-card').data('file-id');
            if (!id) {
                dsShowNotice('شناسه فایل نامعتبر است.', 'error');
                return;
            }
            
            $('#ds-edit-file-id').val(id);
            $editModal.fadeIn(200);
            $('#ds-edit-file-content').val('در حال بارگذاری...');
            
            $.post(dsAdminData.ajaxUrl, { 
                action: 'ds_get_file_content', 
                nonce: dsAdminData.nonce, 
                file_id: id 
            })
            .done(function(res) {
                if(res.success && res.data && res.data.content !== undefined) {
                    $('#ds-edit-file-content').val(res.data.content);
                } else {
                    dsShowNotice(res.data?.message || 'خطا در بارگذاری محتوا', 'error');
                    $('#ds-edit-file-content').val('');
                }
            })
            .fail(function() {
                dsShowNotice('خطای سرور در بارگذاری محتوا', 'error');
                $('#ds-edit-file-content').val('');
            });
        });
        
        $('.ds-modal-close').on('click', function() {
            $('.ds-modal').fadeOut();
        });
        
        // Close modal on background click
        $('.ds-modal').on('click', function(e) {
            if ($(e.target).hasClass('ds-modal')) {
                $(this).fadeOut();
            }
        });
        
        $('#ds-save-file-content').on('click', function() {
            const btn = $(this);
            const id = $('#ds-edit-file-id').val();
            const content = $('#ds-edit-file-content').val();
            
            if (!id) {
                dsShowNotice('شناسه فایل نامعتبر است.', 'error');
                return;
            }
            
            dsToggleButtonLoading(btn, true);
            
            $.post(dsAdminData.ajaxUrl, { 
                action: 'ds_save_file_content', 
                nonce: dsAdminData.nonce, 
                file_id: id, 
                content: content 
            })
            .done(function(res) {
                dsToggleButtonLoading(btn, false);
                if(res.success) {
                    dsShowNotice(res.data?.message || 'محتوای فایل با موفقیت ذخیره شد.', 'success');
                    $editModal.fadeOut();
                    // Reload page after 1 second to show updated content
                    setTimeout(() => location.reload(), 1000);
                } else {
                    dsShowNotice(res.data?.message || 'خطا در ذخیره محتوا', 'error');
                }
            })
            .fail(function() {
                dsToggleButtonLoading(btn, false);
                dsShowNotice('خطای سرور در ذخیره محتوا', 'error');
            });
        });
    }

    // Placeholders
    function initConversations() {}
    function initWebCrawler() {}
    function initSettings() {
        const $page = $('#ds-settings-page');
        if (!$page.length) return;

        // Test DeepSeek API
        $('#ds-test-deepseek-api').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-api-test-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال تست اتصال...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_test_deepseek_api',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'اتصال موفق بود.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'خطا در اتصال.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در تست اتصال.</p></div>');
            });
        });

        // Test OpenAI API (if button exists)
        $('#ds-test-openai-api').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-api-test-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال تست اتصال...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_test_openai_api',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'اتصال موفق بود.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'خطا در اتصال.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در تست اتصال.</p></div>');
            });
        });

        // Test Claude API (if button exists)
        $('#ds-test-claude-api').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-api-test-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال تست اتصال...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_test_claude_api',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'اتصال موفق بود.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'خطا در اتصال.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در تست اتصال.</p></div>');
            });
        });

        // Test Gemini API (if button exists)
        $('#ds-test-gemini-api').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-api-test-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال تست اتصال...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_test_gemini_api',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'اتصال موفق بود.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'خطا در اتصال.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در تست اتصال.</p></div>');
            });
        });

        // Test Database Connection
        $('#ds-test-connection').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-connection-test-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال تست اتصال...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_test_connection',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'اتصال موفق بود.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data.message || 'خطا در اتصال.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در تست اتصال.</p></div>');
            });
        });

        // Export Settings
        $('#ds-export-settings').on('click', function() {
            const $btn = $(this);
            dsToggleButtonLoading($btn, true);
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_export_settings',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success && res.data && res.data.content) {
                    const blob = new Blob([res.data.content], { type: 'application/json;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = res.data.filename || 'ds-chat-settings.json';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                    $('#ds-import-export-result').html('<div class="notice notice-success is-dismissible"><p>تنظیمات با موفقیت صادر شد.</p></div>');
                } else {
                    $('#ds-import-export-result').html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'خطا در صادرات.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $('#ds-import-export-result').html('<div class="notice notice-error is-dismissible"><p>خطای سرور در صادرات.</p></div>');
            });
        });

        // Import Settings
        $('#ds-import-settings').on('click', function() {
            $('#ds-import-file').click();
        });

        $('#ds-import-file').on('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const content = e.target.result;
                const $result = $('#ds-import-export-result');
                
                if (!confirm('آیا از واردات این تنظیمات اطمینان دارید؟ تنظیمات فعلی جایگزین خواهند شد.')) {
                    return;
                }

                $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال واردات...</p>');
                
                $.post(dsAdminData.ajaxUrl, {
                    action: 'ds_import_settings',
                    nonce: dsAdminData.nonce,
                    json_content: content
                })
                .done(function(res) {
                    if (res.success) {
                        $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'تنظیمات با موفقیت وارد شدند.') + '</p></div>');
                        setTimeout(() => location.reload(), 2000);
                    } else {
                        $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'خطا در واردات.') + '</p></div>');
                    }
                })
                .fail(function() {
                    $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور در واردات.</p></div>');
                });
            };
            reader.readAsText(file);
        });

        // Clear Cache
        $('#ds-clear-cache').on('click', function() {
            const $btn = $(this);
            const $result = $('#ds-advanced-actions-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال پاک کردن کش...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_clear_cache',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'کش پاک شد.') + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'خطا در پاک کردن کش.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور.</p></div>');
            });
        });

        // Reset Settings
        $('#ds-reset-settings').on('click', function() {
            if (!confirm('آیا از بازنشانی تمام تنظیمات به پیش‌فرض اطمینان دارید؟ این عمل قابل بازگشت نیست!')) {
                return;
            }
            
            if (!confirm('این عمل تمام تنظیمات را پاک می‌کند. آیا مطمئن هستید؟')) {
                return;
            }

            const $btn = $(this);
            const $result = $('#ds-advanced-actions-result');
            
            dsToggleButtonLoading($btn, true);
            $result.html('<p style="color: #666;"><span class="spinner is-active" style="float: none; margin: 0 5px;"></span>در حال بازنشانی...</p>');
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_reset_settings',
                nonce: dsAdminData.nonce,
                confirm: 'yes'
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    $result.html('<div class="notice notice-success is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'تنظیمات بازنشانی شدند.') + '</p></div>');
                    setTimeout(() => location.reload(), 2000);
                } else {
                    $result.html('<div class="notice notice-error is-dismissible"><p>' + dsEscapeHtml(res.data?.message || 'خطا در بازنشانی.') + '</p></div>');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                $result.html('<div class="notice notice-error is-dismissible"><p>خطای سرور.</p></div>');
            });
        });
    }
    function initAgentManagement() {
        const $page = $('#ds-agents-page');
        if (!$page.length) return;

        const $modal = $('#ds-create-agent-modal');
        const $form = $('#ds-create-agent-form');

        // Create Agent Button - Open Modal
        $('#ds-create-agent-btn').on('click', function() {
            // Reset form
            $form[0].reset();
            $('#ds-new-starters-wrapper').html(`
                <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                    <input type="text" name="starters[]" class="regular-text" placeholder="مثلاً: قیمت سرویس‌ها چقدر است؟">
                    <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                </div>
                <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                    <input type="text" name="starters[]" class="regular-text" placeholder="مثلاً: چگونه می‌توانم ثبت نام کنم؟">
                    <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                </div>
            `);
            // Reset model provider and update model list
            $('#ds-create-model-provider').val('deepseek').trigger('change');
            $modal.fadeIn(200);
        });

        // Close Modal
        $modal.find('.ds-modal-close, .ds-modal-backdrop').on('click', function() {
            $modal.fadeOut(200);
        });

        // Prevent modal close when clicking inside content
        $modal.find('.ds-modal-content').on('click', function(e) {
            e.stopPropagation();
        });

        // Model Provider Change Handler for Create Modal
        $('#ds-create-model-provider').on('change', function() {
            const provider = $(this).val();
            const $modelSelect = $('#ds-create-model-name');
            
            if (dsAdminData.aiModels && dsAdminData.aiModels[provider]) {
                const models = dsAdminData.aiModels[provider];
                $modelSelect.empty();
                $.each(models, function(key, value) {
                    $modelSelect.append($('<option>', {
                        value: key,
                        text: value
                    }));
                });
            }
        });

        // Add New Starter in Create Modal
        $(document).on('click', '#ds-add-new-starter', function() {
            const row = `
                <div class="ds-starter-row" style="margin-bottom: 10px; display: flex; gap: 10px;">
                    <input type="text" name="starters[]" class="regular-text" placeholder="سوال جدید...">
                    <button type="button" class="button ds-remove-starter"><span class="dashicons dashicons-no-alt" style="margin-top: 4px;"></span></button>
                </div>
            `;
            $('#ds-new-starters-wrapper').append(row);
        });

        // Remove Starter in Create Modal
        $(document).on('click', '#ds-new-starters-wrapper .ds-remove-starter', function() {
            const $wrapper = $('#ds-new-starters-wrapper');
            if ($wrapper.find('.ds-starter-row').length > 1) {
                $(this).closest('.ds-starter-row').remove();
            } else {
                dsShowNotice('حداقل یک سوال باید وجود داشته باشد.', 'warning');
            }
        });

        // Create Agent Form Submission
        $form.on('submit', function(e) {
            e.preventDefault();
            const $submitBtn = $form.find('button[type="submit"]');
            dsToggleButtonLoading($submitBtn, true);

            // Collect form data
            let formData = $form.serializeArray();
            let data = {
                action: 'ds_create_agent',
                nonce: dsAdminData.nonce,
                knowledge_group_ids: [],
                starters: []
            };

            // Process form data
            formData.forEach(item => {
                if (item.name === 'knowledge_group_ids[]') {
                    data.knowledge_group_ids.push(item.value);
                } else if (item.name === 'starters[]') {
                    if (item.value && item.value.trim()) {
                        data.starters.push(item.value.trim());
                    }
                } else {
                    data[item.name] = item.value;
                }
            });

            // Set defaults if not provided
            if (!data.model_provider) data.model_provider = 'deepseek';
            if (!data.model_name) data.model_name = 'deepseek-chat';
            if (!data.status) data.status = 'active';
            if (!data.temperature) data.temperature = '0.7';
            if (!data.max_tokens) data.max_tokens = '2000';

            $.post(dsAdminData.ajaxUrl, data)
            .done(function(response) {
                dsToggleButtonLoading($submitBtn, false);
                if (response.success) {
                    dsShowNotice(response.data?.message || 'عامل با موفقیت ایجاد شد.', 'success');
                    $modal.fadeOut(200);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    dsShowNotice(response.data?.message || 'خطا در ایجاد عامل.', 'error');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($submitBtn, false);
                dsShowNotice('خطای سرور در ایجاد عامل.', 'error');
            });
        });

        // Delete Agent
        $(document).on('click', '.ds-delete-agent', function() {
            const $btn = $(this);
            const agentId = $btn.data('agent-id');
            
            if (!agentId) {
                dsShowNotice('شناسه عامل نامعتبر است.', 'error');
                return;
            }

            dsConfirm('آیا از حذف این عامل اطمینان دارید؟', function(confirmed) {
                if (!confirmed) return;

                dsToggleButtonLoading($btn, true);
                
                $.post(dsAdminData.ajaxUrl, {
                    action: 'ds_delete_agent',
                    nonce: dsAdminData.nonce,
                    agent_id: agentId
                })
                .done(function(response) {
                    dsToggleButtonLoading($btn, false);
                    if (response.success) {
                        dsShowNotice(response.data?.message || 'عامل با موفقیت حذف شد.', 'success');
                        $btn.closest('tr').fadeOut(300, function() {
                            $(this).remove();
                            if ($('#ds-agents-page tbody tr').length === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        dsShowNotice(response.data?.message || 'خطا در حذف عامل.', 'error');
                    }
                })
                .fail(function() {
                    dsToggleButtonLoading($btn, false);
                    dsShowNotice('خطای سرور در حذف عامل.', 'error');
                });
            });
        });
    }
    function initKnowledgeGroups() {
        const $page = $('#ds-knowledge-groups-page');
        if (!$page.length) return;

        const $groupModal = $('#ds-group-modal');
        const $filesModal = $('#ds-files-modal');

        // Create Group Button
        $('#ds-create-group-btn').on('click', function() {
            $('#ds-group-id').val('');
            $('#ds-group-name').val('');
            $('#ds-group-description').val('');
            $('#ds-group-icon').val('dashicons-book');
            $('#ds-group-status').val('active');
            $('#ds-group-status-field').hide();
            $('#ds-group-modal-title').text('ایجاد گروه جدید');
            $groupModal.fadeIn(200);
        });

        // Edit Group Button
        $(document).on('click', '.ds-edit-group', function() {
            const $btn = $(this);
            const groupId = $btn.data('group-id');
            if (!groupId) {
                dsShowNotice('شناسه گروه نامعتبر است.', 'error');
                return;
            }

            // Get group data from the card or make AJAX call
            const $card = $btn.closest('.ds-group-card');
            const groupName = $card.find('.ds-group-name').text().trim();
            const groupDesc = $card.find('.ds-group-description').text().trim();
            const groupIcon = $card.find('.ds-group-icon').attr('class').replace('dashicons', '').trim();
            const groupStatus = $card.find('.ds-status-badge').hasClass('active') ? 'active' : 'inactive';
            
            // Try to get full data via AJAX, but use card data as fallback
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_get_all_groups',
                nonce: dsAdminData.nonce
            })
            .done(function(res) {
                let group = null;
                // Check different response formats
                if (res.success && res.data) {
                    if (Array.isArray(res.data)) {
                        group = res.data.find(g => g.id == groupId);
                    } else if (res.data.groups && Array.isArray(res.data.groups)) {
                        group = res.data.groups.find(g => g.id == groupId);
                    }
                }
                
                if (group) {
                    $('#ds-group-id').val(group.id);
                    $('#ds-group-name').val(group.name || '');
                    $('#ds-group-description').val(group.description || '');
                    $('#ds-group-icon').val(group.icon || 'dashicons-book');
                    $('#ds-group-status').val(group.status || 'active');
                } else {
                    // Use data from card as fallback
                    $('#ds-group-id').val(groupId);
                    $('#ds-group-name').val(groupName);
                    $('#ds-group-description').val(groupDesc === 'بدون توضیحات' ? '' : groupDesc);
                    $('#ds-group-icon').val(groupIcon || 'dashicons-book');
                    $('#ds-group-status').val(groupStatus);
                }
                
                $('#ds-group-status-field').show();
                $('#ds-group-modal-title').text('ویرایش گروه');
                $groupModal.fadeIn(200);
            })
            .fail(function() {
                // Use data from card as fallback
                $('#ds-group-id').val(groupId);
                $('#ds-group-name').val(groupName);
                $('#ds-group-description').val(groupDesc === 'بدون توضیحات' ? '' : groupDesc);
                $('#ds-group-icon').val(groupIcon || 'dashicons-book');
                $('#ds-group-status').val(groupStatus);
                $('#ds-group-status-field').show();
                $('#ds-group-modal-title').text('ویرایش گروه');
                $groupModal.fadeIn(200);
            });
        });

        // View Files Button
        $(document).on('click', '.ds-view-files', function() {
            const groupId = $(this).data('group-id');
            if (!groupId) {
                dsShowNotice('شناسه گروه نامعتبر است.', 'error');
                return;
            }

            $filesModal.fadeIn(200);
            $('#ds-files-list').html('<p class="loading-text">در حال بارگذاری...</p>');
            $('#ds-files-modal-title').text('فایل‌های گروه');

            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_get_group_files',
                nonce: dsAdminData.nonce,
                group_id: groupId
            })
            .done(function(res) {
                if (res.success && res.data && res.data.files) {
                    const files = res.data.files;
                    if (files.length > 0) {
                        let html = '<ul style="list-style: none; padding: 0;">';
                        files.forEach(function(file) {
                            html += `<li style="padding: 10px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong>${dsEscapeHtml(file.name || 'بدون نام')}</strong>
                                    <br>
                                    <small style="color: #666;">${file.file_type || ''} - ${file.char_count || 0} کاراکتر</small>
                                </div>
                            </li>`;
                        });
                        html += '</ul>';
                        $('#ds-files-list').html(html);
                    } else {
                        $('#ds-files-list').html('<p style="text-align: center; padding: 20px; color: #666;">هیچ فایلی در این گروه وجود ندارد.</p>');
                    }
                } else {
                    $('#ds-files-list').html('<p style="text-align: center; padding: 20px; color: #666;">خطا در بارگذاری فایل‌ها.</p>');
                }
            })
            .fail(function() {
                $('#ds-files-list').html('<p style="text-align: center; padding: 20px; color: #d32f2f;">خطای سرور در بارگذاری فایل‌ها.</p>');
            });
        });

        // Delete Group Button
        $(document).on('click', '.ds-delete-group', function() {
            if (!confirm(dsAdminData.i18n.confirm_delete || 'آیا از حذف این گروه اطمینان دارید؟')) {
                return;
            }

            const $btn = $(this);
            const groupId = $btn.data('group-id');
            
            if (!groupId) {
                dsShowNotice('شناسه گروه نامعتبر است.', 'error');
                return;
            }

            dsToggleButtonLoading($btn, true);
            
            $.post(dsAdminData.ajaxUrl, {
                action: 'ds_delete_knowledge_group',
                nonce: dsAdminData.nonce,
                group_id: groupId
            })
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    dsShowNotice(res.data?.message || 'گروه با موفقیت حذف شد.', 'success');
                    $btn.closest('.ds-group-card').fadeOut(300, function() {
                        $(this).remove();
                        // Reload if no groups left
                        if ($('.ds-group-card').length === 0) {
                            setTimeout(() => location.reload(), 500);
                        }
                    });
                } else {
                    dsShowNotice(res.data?.message || 'خطا در حذف گروه.', 'error');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                dsShowNotice('خطای سرور در حذف گروه.', 'error');
            });
        });

        // Save Group (Create/Update)
        $('#ds-save-group').on('click', function() {
            const $btn = $(this);
            const groupId = $('#ds-group-id').val();
            const name = $('#ds-group-name').val().trim();
            const description = $('#ds-group-description').val().trim();
            const icon = $('#ds-group-icon').val();
            const status = $('#ds-group-status').val();

            if (!name) {
                dsShowNotice('نام گروه الزامی است.', 'error');
                return;
            }

            dsToggleButtonLoading($btn, true);

            const action = groupId ? 'ds_update_knowledge_group' : 'ds_create_knowledge_group';
            const data = {
                action: action,
                nonce: dsAdminData.nonce,
                group_data: {
                    name: name,
                    description: description,
                    icon: icon,
                    status: status
                }
            };

            if (groupId) {
                data.group_id = groupId;
            }

            $.post(dsAdminData.ajaxUrl, data)
            .done(function(res) {
                dsToggleButtonLoading($btn, false);
                if (res.success) {
                    dsShowNotice(res.data?.message || 'گروه با موفقیت ذخیره شد.', 'success');
                    $groupModal.fadeOut(200);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    dsShowNotice(res.data?.message || 'خطا در ذخیره گروه.', 'error');
                }
            })
            .fail(function() {
                dsToggleButtonLoading($btn, false);
                dsShowNotice('خطای سرور در ذخیره گروه.', 'error');
            });
        });

        // Close Modals
        $('.ds-modal-close').on('click', function() {
            $(this).closest('.ds-modal').fadeOut(200);
        });

        // Close modal on background click
        $('.ds-modal').on('click', function(e) {
            if ($(e.target).hasClass('ds-modal')) {
                $(this).fadeOut(200);
            }
        });
    }

})(jQuery);