/**
 * Admin JavaScript for Database Table Inspector.
 *
 * @package DatabaseTableInspector
 */

(function($) {
    'use strict';

    // Initialize when document is ready.
    $(document).ready(function() {
        initModal();
        initDeleteButtons();
        initViewDetailsButtons();
        initClearCacheButton();
        initBulkSelection();
    });

    /**
     * Initialize modal functionality.
     */
    function initModal() {
        const modal = $('#table-details-modal');
        const closeBtn = modal.find('.close');

        // Close modal when clicking the X button.
        closeBtn.on('click', function() {
            modal.hide();
        });

        // Close modal when clicking outside of it.
        $(window).on('click', function(event) {
            if (event.target === modal[0]) {
                modal.hide();
            }
        });

        // Close modal with Escape key.
        $(document).on('keydown', function(event) {
            if (event.key === 'Escape' && modal.is(':visible')) {
                modal.hide();
            }
        });
    }

    /**
     * Initialize delete buttons.
     */
    function initDeleteButtons() {
        $('.delete-table').on('click', function() {
            const tableName = $(this).data('table');
            const button = $(this);
            
            if (confirm(dbInspector.confirmDelete + '\n\nTable: ' + tableName)) {
                deleteTable(tableName, button);
            }
        });
    }

    /**
     * Initialize view details buttons.
     */
    function initViewDetailsButtons() {
        $('.view-details').on('click', function() {
            const tableName = $(this).data('table');
            showTableDetails(tableName);
        });
    }

    /**
     * Initialize clear cache button.
     */
    function initClearCacheButton() {
        $('#clear-cache').on('click', function() {
            const button = $(this);
            const originalText = button.text();
            
            if (confirm('Are you sure you want to clear the cache? This will refresh the analysis data.')) {
                button.prop('disabled', true).text('Clearing...');
                showLoadingOverlay();
                
                $.ajax({
                    url: dbInspector.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'db_inspector_clear_cache',
                        nonce: dbInspector.nonce
                    },
                    success: function(response) {
                        hideLoadingOverlay();
                        
                        if (response.success) {
                            showNotice('success', 'Cache cleared successfully. Refreshing page...');
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            showNotice('error', response.data || 'Error clearing cache');
                            button.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function() {
                        hideLoadingOverlay();
                        showNotice('error', 'Error clearing cache');
                        button.prop('disabled', false).text(originalText);
                    }
                });
            }
        });
    }

    /**
     * Delete a table via AJAX.
     *
     * @param {string} tableName Name of the table to delete.
     * @param {jQuery} button Button element that triggered the action.
     */
    function deleteTable(tableName, button) {
        const originalText = button.text();
        
        // Show loading state.
        button.prop('disabled', true).text(dbInspector.deleting);
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_delete_table',
                table_name: tableName,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    // Remove the table row.
                    button.closest('tr').fadeOut(300, function() {
                        $(this).remove();
                        
                        // Check if this was the last table in a plugin section.
                        const pluginSection = button.closest('.plugin-section');
                        if (pluginSection.find('tbody tr').length === 0) {
                            pluginSection.fadeOut(300, function() {
                                $(this).remove();
                            });
                        }
                    });
                    
                    showNotice('success', dbInspector.success);
                } else {
                    showNotice('error', response.data || dbInspector.error);
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                hideLoadingOverlay();
                showNotice('error', dbInspector.error);
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Show table details in modal.
     *
     * @param {string} tableName Name of the table to show details for.
     */
    function showTableDetails(tableName) {
        const modal = $('#table-details-modal');
        const content = $('#table-details-content');
        
        // Show modal with loading state.
        modal.show();
        content.html('<p>' + dbInspector.loading + '</p>');
        
        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_get_table_details',
                table_name: tableName,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayTableDetails(tableName, response.data, content);
                } else {
                    content.html('<p class="error">' + (response.data || 'Error loading table details') + '</p>');
                }
            },
            error: function() {
                content.html('<p class="error">' + dbInspector.error + '</p>');
            }
        });
    }

    /**
     * Display table details in the modal content.
     *
     * @param {string} tableName Name of the table.
     * @param {Object} data Table details data.
     * @param {jQuery} content Content container element.
     */
    function displayTableDetails(tableName, data, content) {
        const details = data.details;
        const usage = data.usage;
        
        let html = '<div class="details-section">';
        html += '<h4>' + dbInspector.tableInfo + '</h4>';
        html += '<div class="details-grid">';
        
        // Table name.
        html += '<div class="detail-item">';
        html += '<strong>' + dbInspector.tableName + '</strong>';
        html += '<code>' + escapeHtml(tableName) + '</code>';
        html += '</div>';
        
        // Table size.
        html += '<div class="detail-item">';
        html += '<strong>' + dbInspector.tableSize + '</strong>';
        html += details.size + ' MB';
        html += '</div>';
        
        // Row count.
        html += '<div class="detail-item">';
        html += '<strong>' + dbInspector.rowCount + '</strong>';
        html += formatNumber(details.rows);
        html += '</div>';
        
        // Created date.
        html += '<div class="detail-item">';
        html += '<strong>' + dbInspector.createdDate + '</strong>';
        if (details.created) {
            html += formatDate(details.created);
        } else {
            html += '<em>' + dbInspector.unknown + '</em>';
        }
        html += '</div>';
        
        html += '</div>';
        html += '</div>';
        
        // Usage information.
        html += '<div class="details-section">';
        html += '<h4>' + dbInspector.usageInfo + '</h4>';
        
        if (usage.found) {
            html += '<p><span class="status-badge status-in-use">' + dbInspector.inUse + '</span></p>';
            
            if (usage.manual_override) {
                html += '<p><em>Manually marked as in use</em></p>';
            } else {
                html += '<p>' + sprintf(dbInspector.foundInFiles, usage.references.length) + '</p>';
                
                if (usage.references.length > 0) {
                    html += '<div class="references-list">';
                    usage.references.forEach(function(reference) {
                        html += '<div class="reference-item">';
                        html += '<div class="reference-file">' + escapeHtml(reference.file) + '</div>';
                        if (reference.lines && reference.lines.length > 0) {
                            html += '<div class="reference-lines">';
                            html += dbInspector.lines + ': ' + reference.lines.join(', ');
                            html += '</div>';
                        }
                        html += '</div>';
                    });
                    html += '</div>';
                }
            }
        } else {
            html += '<p><span class="status-badge status-unused">' + dbInspector.potentiallyUnused + '</span></p>';
            html += '<p>' + sprintf(dbInspector.searchedFiles, usage.files_searched) + '</p>';
            
            // Add "Mark as In Use" button for potentially unused tables.
            html += '<div style="margin-top: 15px;">';
            html += '<button type="button" class="button button-primary mark-as-in-use" data-table="' + escapeHtml(tableName) + '">';
            html += dbInspector.markInUse;
            html += '</button>';
            html += '</div>';
        }
        
        // Add "Set Plugin Name" button for all tables (except core tables).
        if (!usage.found || usage.manual_override) {
            html += '<div style="margin-top: 10px;">';
            html += '<button type="button" class="button button-secondary set-plugin-name" data-table="' + escapeHtml(tableName) + '">';
            html += dbInspector.setPluginName;
            html += '</button>';
            html += '</div>';
        }
        
        html += '</div>';
        
        content.html(html);
        
        // Initialize the mark as in use button.
        $('.mark-as-in-use').on('click', function() {
            const tableName = $(this).data('table');
            const button = $(this);
            
            if (confirm('Are you sure you want to mark this table as in use? This will prevent it from being deleted.')) {
                markTableAsInUse(tableName, button);
            }
        });
        
    // Initialize the set plugin name button.
    $('.set-plugin-name').on('click', function() {
        const tableName = $(this).data('table');
        const button = $(this);
        
        showPluginNameDialog(tableName, button);
    });
    }

    /**
     * Mark table as in use via AJAX.
     *
     * @param {string} tableName Name of the table to mark as in use.
     * @param {jQuery} button Button element that triggered the action.
     */
    function markTableAsInUse(tableName, button) {
        const originalText = button.text();
        
        // Show loading state.
        button.prop('disabled', true).text(dbInspector.marking);
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_mark_table_in_use',
                table_name: tableName,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', dbInspector.markedSuccess);
                    
                    // Update the modal content to reflect the change.
                    setTimeout(function() {
                        showTableDetails(tableName);
                    }, 1000);
                } else {
                    showNotice('error', response.data || 'Error marking table as in use');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                hideLoadingOverlay();
                showNotice('error', 'Error marking table as in use');
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Set custom plugin name via AJAX.
     *
     * @param {string} tableName Name of the table.
     * @param {string} pluginName Name of the plugin.
     * @param {jQuery} button Button element that triggered the action.
     */
    function showPluginNameDialog(tableName, button) {
        // Create modal HTML.
        const modalHtml = `
            <div id="plugin-name-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100000; display: flex; align-items: center; justify-content: center;">
                <div style="background: white; padding: 20px; border-radius: 5px; min-width: 400px; max-width: 500px;">
                    <h3>${dbInspector.selectPluginName}</h3>
                    <div style="margin: 15px 0;">
                        <select id="plugin-name-select" style="width: 100%; padding: 8px; margin-bottom: 10px;">
                            <option value="">Choose a plugin</option>
                            <option value="custom">${dbInspector.customName}</option>
                        </select>
                        <input type="text" id="plugin-name-input" placeholder="${dbInspector.enterPluginName}" style="width: 100%; padding: 8px; display: none;">
                    </div>
                    <div style="text-align: right;">
                        <button type="button" id="cancel-plugin-name" class="button" style="margin-right: 10px;">Cancel</button>
                        <button type="button" id="save-plugin-name" class="button button-primary">Save</button>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to page.
        $('body').append(modalHtml);
        
        // Load existing plugin names.
        loadExistingPluginNamesForBulk('#plugin-name-select');
        
        // Handle dropdown change.
        $('#plugin-name-select').on('change', function() {
            const selectedValue = $(this).val();
            if (selectedValue === 'custom') {
                $('#plugin-name-input').show();
                $('#plugin-name-input').focus();
                $('#plugin-name-input').val(''); // Clear the input for new custom name
            } else if (selectedValue === '') {
                $('#plugin-name-input').hide();
                $('#plugin-name-input').val('');
            } else {
                $('#plugin-name-input').hide();
                $('#plugin-name-input').val(selectedValue);
            }
        });
        
        // Handle cancel.
        $('#cancel-plugin-name').on('click', function() {
            $('#plugin-name-modal').remove();
        });
        
        // Handle save.
        $('#save-plugin-name').on('click', function() {
            const selectedValue = $('#plugin-name-select').val();
            const inputValue = $('#plugin-name-input').val().trim();
            
            let pluginName = '';
            if (selectedValue === 'custom') {
                pluginName = inputValue;
            } else if (selectedValue !== '' && selectedValue !== 'custom') {
                pluginName = selectedValue;
            }
            
            if (pluginName !== '') {
                $('#plugin-name-modal').remove();
                setPluginName(tableName, pluginName, button);
            } else {
                alert('Please select or enter a plugin name.');
            }
        });
        
        // Handle escape key.
        $(document).on('keyup.plugin-name-modal', function(e) {
            if (e.keyCode === 27) { // Escape key.
                $('#plugin-name-modal').remove();
                $(document).off('keyup.plugin-name-modal');
            }
        });
    }
    

    function setPluginName(tableName, pluginName, button) {
        const originalText = button.text();
        
        // Show loading state.
        button.prop('disabled', true).text(dbInspector.saving);
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_set_custom_plugin_name',
                table_name: tableName,
                plugin_name: pluginName,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', dbInspector.savedSuccess);
                    
                    // Close modal and refresh page to show updated grouping.
                    setTimeout(function() {
                        $('#table-details-modal').hide();
                        location.reload();
                    }, 1500);
                } else {
                    showNotice('error', response.data || 'Error saving plugin name');
                    button.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                hideLoadingOverlay();
                showNotice('error', 'Error saving plugin name');
                button.prop('disabled', false).text(originalText);
            }
        });
    }

    /**
     * Initialize bulk selection functionality.
     */
    function initBulkSelection() {
        // Handle individual checkbox changes.
        $(document).on('change', '.table-checkbox', function() {
            updateBulkToolbar();
        });

        // Handle "select all" checkboxes for plugin sections.
        $(document).on('change', '.select-all-plugin', function() {
            const pluginSection = $(this).closest('.plugin-section');
            const isChecked = $(this).is(':checked');
            
            pluginSection.find('.table-checkbox').prop('checked', isChecked);
            updateBulkToolbar();
        });

        // Handle "select all" checkbox for unknown tables.
        $(document).on('change', '.select-all-unknown', function() {
            const isChecked = $(this).is(':checked');
            $('.unknown-section .table-checkbox').prop('checked', isChecked);
            updateBulkToolbar();
        });

        // Handle WordPress standard bulk actions.
        $(document).on('click', '#doaction', function() {
            const action = $('#bulk-action-selector-top').val();
            const selectedTables = getSelectedTables();
            
            if (selectedTables.length === 0) {
                alert(dbInspector.noTablesSelected);
                return;
            }
            
            if (action === 'set-plugin-name') {
                showBulkPluginNameDialog(selectedTables);
            } else if (action === 'mark-in-use') {
                if (confirm('Are you sure you want to mark the selected tables as in use? This will prevent them from being deleted.')) {
                    bulkMarkTablesInUse(selectedTables);
                }
            } else if (action === 'reset-status') {
                if (confirm('Are you sure you want to reset the status of the selected tables? This will remove manual overrides and let the system re-analyze them.')) {
                    bulkResetTableStatus(selectedTables);
                }
            } else if (action === 'delete') {
                if (confirm(dbInspector.bulkDeleteConfirm)) {
                    bulkDeleteTables(selectedTables);
                }
            } else if (action === '-1') {
                alert('Please select a bulk action.');
            }
        });
    }

    /**
     * Update bulk actions toolbar visibility and content.
     */
    function updateBulkToolbar() {
        const selectedTables = getSelectedTables();
        const countSpan = $('#bulk-selection-count');

        if (selectedTables.length > 0) {
            countSpan.text(selectedTables.length + ' item(s)').show();
        } else {
            countSpan.hide();
        }
    }

    /**
     * Get array of selected table names.
     */
    function getSelectedTables() {
        const selectedTables = [];
        $('.table-checkbox:checked').each(function() {
            selectedTables.push($(this).val());
        });
        return selectedTables;
    }

    /**
     * Clear all checkbox selections.
     */
    function clearAllSelections() {
        $('.table-checkbox, .select-all-plugin, .select-all-unknown').prop('checked', false);
        updateBulkToolbar();
    }

    /**
     * Show bulk plugin name dialog.
     */
    function showBulkPluginNameDialog(tableNames) {
        const modalHtml = `
            <div id="bulk-plugin-name-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100000; display: flex; align-items: center; justify-content: center;">
                <div style="background: white; padding: 20px; border-radius: 5px; min-width: 400px; max-width: 500px;">
                    <h3>${dbInspector.bulkSetPluginName}</h3>
                    <p>Selected tables: ${tableNames.length}</p>
                    <div style="margin: 15px 0;">
                        <select id="bulk-plugin-name-select" style="width: 100%; padding: 8px; margin-bottom: 10px;">
                            <option value="">Choose a plugin</option>
                            <option value="custom">${dbInspector.customName}</option>
                        </select>
                        <input type="text" id="bulk-plugin-name-input" placeholder="${dbInspector.enterPluginName}" style="width: 100%; padding: 8px; display: none;">
                    </div>
                    <div style="text-align: right;">
                        <button type="button" id="cancel-bulk-plugin-name" class="button" style="margin-right: 10px;">Cancel</button>
                        <button type="button" id="save-bulk-plugin-name" class="button button-primary">Save</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Load existing plugin names and populate dropdown.
        loadExistingPluginNamesForBulk('#bulk-plugin-name-select');
        
        // Handle dropdown change.
        $('#bulk-plugin-name-select').on('change', function() {
            const selectedValue = $(this).val();
            if (selectedValue === 'custom') {
                $('#bulk-plugin-name-input').show();
                $('#bulk-plugin-name-input').focus();
                $('#bulk-plugin-name-input').val(''); // Clear the input for new custom name
            } else if (selectedValue === '') {
                $('#bulk-plugin-name-input').hide();
                $('#bulk-plugin-name-input').val('');
            } else {
                $('#bulk-plugin-name-input').hide();
                $('#bulk-plugin-name-input').val(selectedValue);
            }
        });
        
        // Handle cancel.
        $('#cancel-bulk-plugin-name').on('click', function() {
            $('#bulk-plugin-name-modal').remove();
        });
        
        // Handle save.
        $('#save-bulk-plugin-name').on('click', function() {
            const selectedValue = $('#bulk-plugin-name-select').val();
            const inputValue = $('#bulk-plugin-name-input').val().trim();
            
            let pluginName = '';
            if (selectedValue === 'custom') {
                pluginName = inputValue;
            } else if (selectedValue !== '' && selectedValue !== 'custom') {
                pluginName = selectedValue;
            }
            
            if (pluginName !== '') {
                $('#bulk-plugin-name-modal').remove();
                bulkSetPluginName(tableNames, pluginName);
            } else {
                alert('Please select or enter a plugin name.');
            }
        });
        
        // Handle escape key.
        $(document).on('keyup.bulk-plugin-name-modal', function(e) {
            if (e.keyCode === 27) { // Escape key.
                $('#bulk-plugin-name-modal').remove();
                $(document).off('keyup.bulk-plugin-name-modal');
            }
        });
    }

    /**
     * Load existing plugin names into select element.
     */
    function loadExistingPluginNames(selectSelector) {
        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_get_custom_plugin_names',
                nonce: dbInspector.nonce
            },
            success: function(response) {
                if (response.success && response.data.length > 0) {
                    const select = $(selectSelector);
                    response.data.forEach(function(name) {
                        select.append(`<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`);
                    });
                }
            },
            error: function() {
            }
        });
    }

    /**
     * Load existing plugin names for bulk dialog.
     */
    function loadExistingPluginNamesForBulk(selectSelector) {
        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_get_custom_plugin_names',
                nonce: dbInspector.nonce
            },
            success: function(response) {
                const select = $(selectSelector);
                
                if (response.success && response.data.length > 0) {
                    // Add existing plugin names to dropdown after the placeholder and custom options
                    response.data.forEach(function(name) {
                        select.append(`<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`);
                    });
                }
                // Note: The "Choose a plugin" placeholder and "Custom name" options are already in the HTML
            },
            error: function() {
                const select = $(selectSelector);
                select.append(`<option value="" disabled>Error loading plugin names</option>`);
            }
        });
    }

    /**
     * Bulk set plugin name for selected tables.
     */
    function bulkSetPluginName(tableNames, pluginName) {
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_bulk_set_plugin_name',
                table_names: tableNames,
                plugin_name: pluginName,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', response.data);
                    clearAllSelections();
                    
                    // Refresh page to show updated grouping.
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showNotice('error', response.data || 'Error updating plugin names');
                }
            },
            error: function() {
                hideLoadingOverlay();
                showNotice('error', 'Error updating plugin names');
            }
        });
    }

    /**
     * Bulk mark selected tables as in use.
     */
    function bulkMarkTablesInUse(tableNames) {
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_bulk_mark_tables_in_use',
                table_names: tableNames,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', response.data);
                    clearAllSelections();
                    
                    // Refresh page to show updated status.
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotice('error', response.data || 'Error marking tables as in use');
                }
            },
            error: function(xhr, status, error) {
                hideLoadingOverlay();
                showNotice('error', 'Error marking tables as in use: ' + error);
            }
        });
    }

    /**
     * Bulk reset selected tables status.
     */
    function bulkResetTableStatus(tableNames) {
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_bulk_reset_table_status',
                table_names: tableNames,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', response.data);
                    clearAllSelections();
                    
                    // Refresh page to show updated status.
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotice('error', response.data || 'Error resetting table status');
                }
            },
            error: function(xhr, status, error) {
                hideLoadingOverlay();
                showNotice('error', 'Error resetting table status: ' + error);
            }
        });
    }

    /**
     * Bulk delete selected tables.
     */
    function bulkDeleteTables(tableNames) {
        showLoadingOverlay();

        $.ajax({
            url: dbInspector.ajaxUrl,
            type: 'POST',
            data: {
                action: 'db_inspector_bulk_delete_tables',
                table_names: tableNames,
                nonce: dbInspector.nonce
            },
            success: function(response) {
                hideLoadingOverlay();
                
                if (response.success) {
                    showNotice('success', response.data);
                    clearAllSelections();
                    
                    // Refresh page to show updated table list.
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotice('error', response.data || 'Error deleting tables');
                }
            },
            error: function(xhr, status, error) {
                hideLoadingOverlay();
                showNotice('error', 'Error deleting tables: ' + error);
            }
        });
    }

    /**
     * Show loading overlay.
     */
    function showLoadingOverlay() {
        $('#loading-overlay').show();
    }

    /**
     * Hide loading overlay.
     */
    function hideLoadingOverlay() {
        $('#loading-overlay').hide();
    }

    /**
     * Show admin notice.
     *
     * @param {string} type Notice type (success, error, warning, info).
     * @param {string} message Notice message.
     */
    function showNotice(type, message) {
        
        const noticeClass = 'notice-' + type;
        const notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + escapeHtml(message) + '</p></div>');
        
        // Insert notice after the page title.
        $('.wrap h1').after(notice);
        
        
        // Auto-dismiss after 5 seconds.
        setTimeout(function() {
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
        
        // Make dismissible.
        notice.on('click', '.notice-dismiss', function() {
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }

    /**
     * Escape HTML entities.
     *
     * @param {string} text Text to escape.
     * @return {string} Escaped text.
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        
        return text.replace(/[&<>"']/g, function(m) {
            return map[m];
        });
    }

    /**
     * Format number with commas.
     *
     * @param {number} num Number to format.
     * @return {string} Formatted number.
     */
    function formatNumber(num) {
        // Handle null, undefined, or non-numeric values.
        if (num === null || num === undefined || isNaN(num)) {
            return '0';
        }
        
        // Convert to number and then to string.
        const number = Number(num);
        return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    /**
     * Format date string.
     *
     * @param {string} dateString Date string to format.
     * @return {string} Formatted date.
     */
    function formatDate(dateString) {
        // Handle null, undefined, or empty values.
        if (!dateString || dateString === null || dateString === undefined) {
            return 'Unknown';
        }
        
        const date = new Date(dateString);
        
        // Check if date is valid.
        if (isNaN(date.getTime())) {
            return 'Invalid Date';
        }
        
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }

    /**
     * Simple sprintf implementation.
     *
     * @param {string} str String with placeholders.
     * @param {...*} args Arguments to replace placeholders.
     * @return {string} Formatted string.
     */
    function sprintf(str) {
        const args = Array.prototype.slice.call(arguments, 1);
        return str.replace(/%[sdj%]/g, function(match) {
            if (match === '%%') return '%';
            if (args.length === 0) return match;
            const arg = args.shift();
            switch (match) {
                case '%s': return String(arg);
                case '%d': return Number(arg);
                case '%j': return JSON.stringify(arg);
                default: return match;
            }
        });
    }

})(jQuery);
