/**
 * TecDevs Scrubber - Admin JavaScript
 */

(function($) {
    'use strict';
    
    const TDCPAdmin = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
        },
        
        /**
         * Bind events
         */
        bindEvents: function() {
            $('#tdcp-run-scan').on('click', this.runScan.bind(this));
            $('#tdcp-quarantine-selected').on('click', this.quarantineSelected.bind(this));
            $(document).on('click', '.tdcp-restore-btn', this.restoreMedia.bind(this));
        },
        
        /**
         * Run scan
         */
        runScan: function(e) {
            e.preventDefault();
            
            const $button = $(e.currentTarget);
            const $progress = $('#tdcp-scan-progress');
            const $progressFill = $('.tdcp-progress-fill');
            const $progressText = $('.tdcp-progress-text');
            const $results = $('#tdcp-results-section');
            
            // Disable button
            $button.prop('disabled', true).html(
                '<span class="dashicons dashicons-update"></span> ' + 
                tdcpAjax.strings.scanning + 
                '<span class="tdcp-spinner"></span>'
            );
            
            // Show progress
            $progress.show();
            $results.hide();
            $progressFill.css('width', '0%');
            $progressText.text('Starting scan...');
            
            // Start scan
            this.runScanBatch(0, $button, $progress, $progressFill, $progressText, $results);
        },
        
        /**
         * Run scan batch
         */
        runScanBatch: function(offset, $button, $progress, $progressFill, $progressText, $results) {
            const self = this;
            
            $.ajax({
                url: tdcpAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tdcp_run_scan',
                    nonce: tdcpAjax.nonce,
                    offset: offset
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        
                        // Update progress
                        $progressFill.css('width', data.progress + '%');
                        $progressText.text(
                            'Scanned ' + data.scanned + ' of ' + data.total + ' files (' + data.progress + '%)'
                        );
                        
                        if (data.complete) {
                            // Scan complete
                            $progressText.text(tdcpAjax.strings.complete);
                            
                            setTimeout(function() {
                                $button.prop('disabled', false).html(
                                    '<span class="dashicons dashicons-search"></span> Run Deep Scan'
                                );
                                $progress.hide();
                                location.reload();
                            }, 1000);
                        } else {
                            // Continue scanning
                            self.runScanBatch(
                                data.offset, 
                                $button, 
                                $progress, 
                                $progressFill, 
                                $progressText, 
                                $results
                            );
                        }
                    } else {
                        self.showError(response.data.message || tdcpAjax.strings.error);
                        $button.prop('disabled', false).html(
                            '<span class="dashicons dashicons-search"></span> Run Deep Scan'
                        );
                        $progress.hide();
                    }
                },
                error: function() {
                    self.showError(tdcpAjax.strings.error);
                    $button.prop('disabled', false).html(
                        '<span class="dashicons dashicons-search"></span> Run Deep Scan'
                    );
                    $progress.hide();
                }
            });
        },
        
        /**
         * Quarantine selected media
         */
        quarantineSelected: function(e) {
            e.preventDefault();
            
            // Updated selector to match the actual checkbox names in the table
            const $checked = $('input[type="checkbox"][name^="bulk-action"]:checked');
            
            if ($checked.length === 0) {
                alert('Please select at least one media file.');
                return;
            }
            
            if (!confirm(tdcpAjax.strings.confirm_quarantine)) {
                return;
            }
            
            const mediaIds = [];
            $checked.each(function() {
                mediaIds.push($(this).val());
            });
            
            const $button = $(e.currentTarget);
            $button.prop('disabled', true).text('Processing...');
            
            $.ajax({
                url: tdcpAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tdcp_quarantine_media',
                    nonce: tdcpAjax.nonce,
                    media_ids: mediaIds
                },
                success: function(response) {
                    if (response.success) {
                        TDCPAdmin.showSuccess(response.data.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        TDCPAdmin.showError(response.data.message || tdcpAjax.strings.error);
                        $button.prop('disabled', false).text('Move Selected to Quarantine');
                    }
                },
                error: function() {
                    TDCPAdmin.showError(tdcpAjax.strings.error);
                    $button.prop('disabled', false).text('Move Selected to Quarantine');
                }
            });
        },
        
        /**
         * Restore media
         */
        restoreMedia: function(e) {
            e.preventDefault();
            
            if (!confirm(tdcpAjax.strings.confirm_restore)) {
                return;
            }
            
            const $button = $(e.currentTarget);
            const mediaId = $button.data('id');
            
            $button.prop('disabled', true).text('Restoring...');
            
            $.ajax({
                url: tdcpAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tdcp_restore_media',
                    nonce: tdcpAjax.nonce,
                    media_id: mediaId
                },
                success: function(response) {
                    if (response.success) {
                        TDCPAdmin.showSuccess(response.data.message);
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        TDCPAdmin.showError(response.data.message || tdcpAjax.strings.error);
                        $button.prop('disabled', false).text('Restore');
                    }
                },
                error: function() {
                    TDCPAdmin.showError(tdcpAjax.strings.error);
                    $button.prop('disabled', false).text('Restore');
                }
            });
        },
        
        /**
         * Show success message
         */
        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },
        
        /**
         * Show error message
         */
        showError: function(message) {
            this.showNotice(message, 'error');
        },
        
        /**
         * Show notice
         */
        showNotice: function(message, type) {
            const $notice = $('<div>')
                .addClass('tdcp-notice notice-' + type)
                .html('<p>' + message + '</p>')
                .hide();
            
            $('.tdcp-tab-content').prepend($notice);
            $notice.slideDown();
            
            setTimeout(function() {
                $notice.slideUp(function() {
                    $(this).remove();
                });
            }, 5000);
        }
    };
    
    // Initialize on document ready
    $(document).ready(function() {
        TDCPAdmin.init();
    });
    
})(jQuery);