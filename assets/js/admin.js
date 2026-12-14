/**
 * CodeCaste Role and Menu Access Control Admin JavaScript
 *
 * All handlers are delegated so they keep working after the page content is
 * swapped by the instant-navigation (no full reload) layer below.
 *
 * @package CodeCaste\RoleAccessManager
 */

(function($) {
	'use strict';

	var APP_ID = 'durmac-app';
	var pendingActionCallback = null;
	var pendingCancelCallback = null;
	var currentRequest = null;
	var modalTrigger = null;

	// Localized string lookup with an English fallback for older cached pages.
	window.durmacT = function(key, fallback) {
		var data = window.durmacData || {};
		return (data[key] !== undefined && data[key] !== '') ? data[key] : fallback;
	};

	// Ask whether this plugin's rules should survive its deletion. Both buttons
	// are labelled with their outcome; closing the dialog aborts the deletion.
	$(document).on('click', 'a[href*="action=delete-selected"]', function(e) {
		var data = window.durmacData || {};
		var href = $(this).attr('href') || '';
		var decodedHref;
		try { decodedHref = decodeURIComponent(href); } catch (err) { decodedHref = href; }
		if (!data.uninstallPlugin || decodedHref.indexOf(data.uninstallPlugin) === -1) {
			return;
		}
		e.preventDefault();
		var proceed = function(choice) {
			$.post(window.ajaxurl, {
				action: 'durmac_prepare_uninstall',
				nonce: data.uninstallNonce,
				choice: choice
			}).always(function() {
				window.location.href = href;
			});
		};
		showModal(
			window.durmacT('uninstallMessage', 'Delete CodeCaste Role and Menu Access Control? Choose whether to keep your roles, rules and settings or remove all of its data.'),
			function() { proceed('purge'); },
			{
				title: window.durmacT('uninstallTitle', 'Delete plugin?'),
				confirmLabel: window.durmacT('uninstallDelete', 'Delete everything'),
				cancelLabel: window.durmacT('uninstallKeep', 'Keep my rules & settings'),
				danger: true,
				onCancel: function() { proceed('preserve'); }
			}
		);
	});

	/* ------------------------------------------------------------------
	 * 1. Role Configuration Tab Switching (client-side, no reload)
	 * ------------------------------------------------------------------ */
	function activateTab(targetTab) {
		$('.durmac-tab-btn').removeClass('active').attr('aria-selected', 'false').filter('[data-tab="' + targetTab + '"]').addClass('active').attr('aria-selected', 'true');
		$('.durmac-tab-pane').removeClass('active').attr('aria-hidden', 'true');
		var $pane = $('#durmac-tab-' + targetTab).addClass('active').attr('aria-hidden', 'false');
		$('.durmac-tab-btn').filter('[data-tab="' + targetTab + '"]').attr('aria-controls', $pane.attr('id'));
		$('#durmac_active_tab_input').val(targetTab);
		$('#durmac-save-bar').toggle(targetTab !== 'users');

		// Keep the URL in sync so a manual refresh stays on the same tab.
		try {
			var url = new URL(window.location.href);
			if (url.searchParams.get('page') === 'durmac-roles' && url.searchParams.get('role')) {
				url.searchParams.set('tab', targetTab);
				window.history.replaceState(window.history.state, '', url.toString());
			}
		} catch (err) { /* old browser: ignore */ }
	}

	$(document).on('click', '.durmac-tab-btn', function(e) {
		e.preventDefault();
		activateTab($(this).data('tab'));
	});

	/* WAI-ARIA tab pattern: Left/Right arrows move between tabs. */
	$(document).on('keydown', '.durmac-tab-btn', function(e) {
		if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') {
			return;
		}
		var $tabs = $('.durmac-tab-btn');
		var index = $tabs.index(this);
		var next = 'ArrowRight' === e.key ? index + 1 : index - 1;
		if (next < 0) {
			next = $tabs.length - 1;
		} else if (next >= $tabs.length) {
			next = 0;
		}
		e.preventDefault();
		activateTab($tabs.eq(next).data('tab'));
		$tabs.eq(next).trigger('focus');
	});

	/* ------------------------------------------------------------------
	 * 2. Live Table Search Filter
	 * ------------------------------------------------------------------ */
	$(document).on('input', '.durmac-search-table', function() {
		var query = $(this).val().toLowerCase().trim();
		var $table = $('#' + $(this).data('table'));
		if (!$table.length) {
			return;
		}
		$table.find('tbody tr').each(function() {
			var $row = $(this);
			$row.toggle(!query || $row.text().toLowerCase().indexOf(query) > -1);
		});
		if ($table.attr('id') === 'durmac-plugins-table') {
			syncPluginColHeaders();
		}
		syncPermColHeaders();
	});

	/* ------------------------------------------------------------------
	 * 3. Dynamic Permission Selector Styling
	 * ------------------------------------------------------------------ */
	$(document).on('change', '.durmac-perm-select', function() {
		var val = $(this).val();
		$(this).removeClass('allow deny');
		if (val === 'allow' || val === 'deny') {
			$(this).addClass(val);
		}
	});

	function syncPermissionCheckbox($checkbox) {
		var value = $checkbox.prop('indeterminate') ? '' : ($checkbox.prop('checked') ? 'deny' : 'allow');
		var $hidden = $checkbox.closest('td').find('.durmac-perm-value, .durmac-plugin-perm-value');
		$hidden.val(value);
		var name = $hidden.attr('name');
		if (name) {
			var $form = $checkbox.closest('form');
			$form.find('.durmac-perm-value, .durmac-plugin-perm-value').filter(function() {
				return this !== $hidden[0] && $(this).attr('name') === name;
			}).each(function() {
				$(this).val(value);
				var $sibCb = $(this).closest('td').find('.durmac-perm-checkbox, .durmac-plugin-perm-checkbox');
				if ($sibCb.length) {
					$sibCb.prop('indeterminate', false).prop('checked', value === 'deny');
				}
			});
		}
	}

	function markPermissionFormDirty(element) {
		var $form = $(element).closest('.durmac-permissions-form');
		$form.find('.durmac-submit-bar').addClass('is-dirty').attr('aria-hidden', 'false');
	}

	function initPermissionCheckboxes() {
		// Convert all permission dropdowns (content, menus and role-editor plugins)
		// to compact checkboxes where checked = Block (deny), unchecked = Allow.
		$('.durmac-perm-select').each(function() {
			var $select = $(this);
			var value = $select.val() || '';
			var $hidden = $('<input type="hidden" class="durmac-perm-value">').attr({
				name: $select.attr('name'),
				value: value,
				'data-content-action': $select.attr('data-content-action') || ''
			});
			var $checkbox = $('<input type="checkbox" class="durmac-perm-checkbox">').attr({
				'aria-label': $select.attr('aria-label') || '',
				'data-value': value
			}).prop('checked', value === 'deny');
			$checkbox[0].indeterminate = false;
			$select.replaceWith($hidden);
			$hidden.after($checkbox);
		});

		$('.durmac-plugin-perm-checkbox, .durmac-perm-checkbox').each(function() {
			this.indeterminate = false;
		});
		syncPluginRowToggles();
	}

	$(document).on('click', '.durmac-content-preset-btn', function() {
		var presets = {
			writer:   { view: 'allow', create: 'allow', edit: 'allow', delete: 'deny', publish: 'allow', edit_others: 'deny', delete_others: 'deny', private: 'deny' },
			editor:   { view: 'allow', create: 'allow', edit: 'allow', delete: 'allow', publish: 'allow', edit_others: 'allow', delete_others: 'allow', private: 'allow' },
			readonly: { view: 'allow', create: 'deny', edit: 'deny', delete: 'deny', publish: 'deny', edit_others: 'deny', delete_others: 'deny', private: 'deny' },
			reset:    { view: '', create: '', edit: '', delete: '', publish: '', edit_others: '', delete_others: '', private: '' }
		};
		var map = presets[$(this).data('preset')];
		if (!map) {
			return;
		}
		$('#durmac-content-table tbody tr:visible').each(function() {
			$(this).find('input.durmac-perm-value[data-content-action]').each(function() {
				var $hidden = $(this);
				var act = $hidden.attr('data-content-action');
				if (Object.prototype.hasOwnProperty.call(map, act)) {
					var val = map[act];
					$hidden.val(val);
					var $cb = $hidden.next('.durmac-perm-checkbox');
					if ($cb.length) {
						$cb.prop('indeterminate', false).prop('checked', val === 'deny');
					}
				}
			});
		});
		syncPermColHeaders();
		markPermissionFormDirty(this);
	});

	$(document).on('change', '.durmac-perm-checkbox', function() {
		this.indeterminate = false;
		syncPermissionCheckbox($(this));
		syncPermColHeaders();
		syncPluginRowToggles();
		markPermissionFormDirty(this);
	});

	function syncPluginCheckbox($checkbox) {
		var value = $checkbox.prop('checked') ? 'deny' : 'allow';
		$checkbox.closest('td').find('.durmac-plugin-perm-value').val(value);
	}

	function syncPluginColHeaders() {
		var $table = $('#durmac-plugins-table');
		if (!$table.length) {
			return;
		}
		$table.find('.durmac-plugin-col-toggle').each(function() {
			var action = $(this).data('action');
			var $boxes = $table.find('tbody tr:visible .durmac-plugin-perm-checkbox[data-action="' + action + '"]');
			var total = $boxes.length;
			var checkedCount = 0;
			var indeterminateCount = 0;

			$boxes.each(function() {
				if (this.checked) {
					checkedCount++;
				} else if (this.indeterminate) {
					indeterminateCount++;
				}
			});

			this.indeterminate = false;
			this.checked = (total > 0 && checkedCount === total);
		});
	}

	function syncPluginRowToggles() {
		$('#durmac-plugins-table tbody tr, #durmac-content-table tbody tr').each(function() {
			var $row = $(this);
			var $toggle = $row.find('.durmac-plugin-row-toggle, .durmac-perm-row-toggle');
			var $boxes = $row.find('.durmac-plugin-perm-checkbox, .durmac-perm-checkbox');
			if (!$toggle.length || !$boxes.length) {
				return;
			}
			var checked = $boxes.filter(':checked').length;
			$toggle.prop('checked', checked === $boxes.length);
			$toggle.prop('indeterminate', checked > 0 && checked < $boxes.length);
		});
	}

	$(document).on('change', '.durmac-plugin-row-toggle, .durmac-perm-row-toggle', function() {
		var $row = $(this).closest('tr');
		var checked = this.checked;
		this.indeterminate = false;
		$row.find('.durmac-plugin-perm-checkbox, .durmac-perm-checkbox').each(function() {
			this.indeterminate = false;
			this.checked = checked;
			if ($(this).hasClass('durmac-plugin-perm-checkbox')) {
				syncPluginCheckbox($(this));
			} else {
				syncPermissionCheckbox($(this));
			}
		});
		markPermissionFormDirty(this);
		syncPluginColHeaders();
		syncPluginRowToggles();
	});

	function initPluginCheckboxes() {
		$('.durmac-plugin-perm-checkbox').each(function() {
			var value = $(this).data('value');
			this.checked = value === 'deny';
			this.indeterminate = false;
		});
		syncPluginColHeaders();
		syncPluginRowToggles();
	}

	$(document).on('change', '.durmac-plugin-perm-checkbox', function() {
		this.indeterminate = false;
		syncPluginCheckbox($(this));
		syncPluginColHeaders();
		syncPluginRowToggles();
		markPermissionFormDirty(this);
	});

	$(document).on('change', '.durmac-plugin-col-toggle', function() {
		var $table = $('#durmac-plugins-table');
		var action = $(this).data('action');
		var isChecked = this.checked;
		var value = isChecked ? 'deny' : 'allow';

		this.indeterminate = false;
		$table.find('tbody tr:visible .durmac-plugin-perm-checkbox[data-action="' + action + '"]').each(function() {
			this.indeterminate = false;
			this.checked = isChecked;
			syncPluginCheckbox($(this));
		});

		$table.closest('.durmac-permissions-form').find('.durmac-submit-bar').addClass('is-dirty').attr('aria-hidden', 'false');
		$('.durmac-bulk-plugin-action').removeClass('is-active is-deny').attr('aria-pressed', 'false');
		syncPluginColHeaders();
	});

	$(document).on('change', '.durmac-perm-select', function() {
		markPermissionFormDirty(this);
	});

	/* ------------------------------------------------------------------
	 * 3b. Bulk actions
	 *     - "Set all" drop-down in each column header (visible rows only,
	 *       so it respects the table filter)
	 *     - only changed rows are submitted when saving (keeps requests
	 *       small on sites with hundreds of menus / plugins)
	 * ------------------------------------------------------------------ */
	function syncPermColHeaders() {
		$('.durmac-permissions-table[data-bulk]').each(function() {
			var $table = $(this);
			$table.find('.durmac-perm-col-toggle').each(function() {
				var col = $(this).data('col');
				var $boxes = $table.find('tbody tr:visible').children(':nth-child(' + (col + 1) + ')').find('.durmac-perm-checkbox');
				var total = $boxes.length;
				var checkedCount = 0;
				$boxes.each(function() {
					if (this.checked) {
						checkedCount++;
					}
				});
				this.indeterminate = false;
				this.checked = (total > 0 && checkedCount === total);
			});
		});
	}

	function initBulkHeaders() {
		var bulkLabel   = window.durmacData ? durmacData.bulkLabel : 'Set all…';

		$('.durmac-permissions-table[data-bulk]').each(function(tableIndex) {
			var $table = $(this);
			if ($table.data('bulkReady') || $table.closest('.durmac-locked').length) {
				return;
			}
			$table.data('bulkReady', true);
			if (!$table.attr('id')) {
				$table.attr('id', 'durmac-bulk-table-' + tableIndex);
			}

			$table.find('thead th').each(function(index) {
				if (!$table.find('tbody tr').children(':nth-child(' + (index + 1) + ')').find('.durmac-perm-checkbox').length) {
					return;
				}
				var $th = $(this);
				var column = $.trim($th.clone().children().remove().end().text());
				var aria   = column ? column + ' — ' + bulkLabel : bulkLabel;

				var $toggle = $('<input type="checkbox" class="durmac-perm-col-toggle">')
					.data('col', index)
					.attr('aria-label', aria);
				var $label = $('<label class="durmac-col-check-label"></label>')
					.append($toggle)
					.append($('<span></span>').text(column));

				$th.addClass('durmac-plugin-col-th').empty().append($label);
			});
		});
		syncPermColHeaders();
		// Remember the saved value of every control.
		$('select.durmac-perm-select').each(function() {
			if (this.getAttribute('data-orig') === null) {
				this.setAttribute('data-orig', $(this).val());
			}
		});
	}

	$(document).on('change', '.durmac-perm-col-toggle', function() {
		var $table = $(this).closest('table');
		var col = $(this).data('col');
		var isChecked = this.checked;
		this.indeterminate = false;
		$table.find('tbody tr:visible').each(function() {
			var $control = $(this).children().eq(col).find('.durmac-perm-checkbox').first();
			if ($control.length) {
				$control.prop('indeterminate', false).prop('checked', isChecked);
				syncPermissionCheckbox($control);
			}
		});
		markPermissionFormDirty(this);
		syncPermColHeaders();
	});

	// Plugin Access screen: set every permission for every visible plugin at once.
	$(document).on('click', '.durmac-bulk-plugin-action', function() {
		var value = $(this).data('value');
		var $table = $('#durmac-plugins-table');
		if (!$table.length || (value !== 'allow' && value !== 'deny')) {
			return;
		}
		$table.find('tbody tr:visible .durmac-plugin-perm-checkbox, tbody tr:visible .durmac-perm-checkbox').each(function() {
			this.indeterminate = false;
			this.checked = value === 'deny';
			if ($(this).hasClass('durmac-plugin-perm-checkbox')) {
				syncPluginCheckbox($(this));
			} else {
				syncPermissionCheckbox($(this));
			}
		});
		$table.find('tbody tr:visible .durmac-plugin-perm-value, tbody tr:visible .durmac-perm-value').val(value);
		$table.closest('.durmac-permissions-form').find('.durmac-submit-bar').addClass('is-dirty').attr('aria-hidden', 'false');
		$('.durmac-bulk-plugin-action').removeClass('is-active is-deny').attr('aria-pressed', 'false');
		$(this).addClass('is-active' + (value === 'deny' ? ' is-deny' : '')).attr('aria-pressed', 'true');
		syncPluginColHeaders();
	});

	// Remember the saved value of every hidden permission input so unchanged
	// ones can be left out of the POST (keeps large forms under
	// max_input_vars; missing keys are treated as "no change" server-side).
	function markPermOriginals() {
		$('.durmac-perm-value, .durmac-plugin-perm-value').each(function() {
			if (this.getAttribute('data-orig') === null) {
				this.setAttribute('data-orig', this.value);
			}
		});
	}

	$(document).on('submit', '#durmac-role-form, .durmac-permissions-form', function() {
		var $form = $(this);
		$form.find('.durmac-plugin-perm-checkbox').each(function() {
			syncPluginCheckbox($(this));
		});
		$form.find('.durmac-perm-checkbox').each(function() {
			syncPermissionCheckbox($(this));
		});
		$form.find('select.durmac-perm-select').each(function() {
			if (this.getAttribute('data-orig') === $(this).val()) {
				this.disabled = true; // unchanged: do not send
			}
		});
		$form.find('input.durmac-perm-value, input.durmac-plugin-perm-value').each(function() {
			if (this.getAttribute('data-orig') !== null && this.getAttribute('data-orig') === this.value) {
				this.disabled = true; // unchanged: do not send
			}
		});
		// Safety timeout: re-enable fields if page unload is cancelled or prevented
		setTimeout(function() {
			$form.find('select.durmac-perm-select, input.durmac-perm-value, input.durmac-plugin-perm-value').prop('disabled', false);
		}, 1000);
	});

	// Coming back with the browser Back button: make sure nothing stays disabled.
	window.addEventListener('pageshow', function(e) {
		if (e.persisted) {
			$('#durmac-role-form select.durmac-perm-select, .durmac-permissions-form select.durmac-perm-select, #durmac-role-form input.durmac-perm-value, .durmac-permissions-form input.durmac-perm-value, #durmac-role-form input.durmac-plugin-perm-value, .durmac-permissions-form input.durmac-plugin-perm-value').prop('disabled', false);
		}
	});

	function initLocked() {
		$('.durmac-locked').find('select, input, textarea, button').prop('disabled', true);
	}

	/* Give every permission <select> an accessible name built from its row
	 * (the content type / menu / plugin) and column (the action) headers, so
	 * screen readers announce e.g. "Edit permission for Posts". */
	function initPermSelectLabels() {
		$('.durmac-permissions-table').each(function() {
			var $table = $(this);
			var headers = $table.find('thead th').map(function() {
				return $.trim($(this).clone().children().remove().end().text());
			}).get();
			$table.find('tbody tr').each(function() {
				var $row = $(this);
				var target = $.trim($row.children('td').first().text());
				$row.find('select.durmac-perm-select, .durmac-plugin-perm-checkbox, .durmac-perm-checkbox').each(function() {
					var $select = $(this);
					var colIndex = $select.closest('td').index();
					var column = headers[colIndex] || '';
					if (column && target && !$select.attr('aria-label')) {
						$select.attr('aria-label', column + ' — ' + target);
					}
				});
			});
		});
	}

	/* Add data-labels so tables can collapse into labelled cards on small screens. */
	function initResponsiveTables() {
		$('.durmac-table, .durmac-roles-table, .durmac-permissions-table').each(function() {
			var $table = $(this);
			if ($table.data('labelsReady')) {
				return;
			}
			$table.data('labelsReady', true);
			var labels = [];
			$table.find('thead th').each(function() {
				labels.push($.trim($(this).clone().children().remove().end().text()));
			});
			$table.find('tbody tr').each(function() {
				$(this).children('td').each(function(i) {
					if (labels[i]) {
						this.setAttribute('data-label', labels[i]);
					}
				});
			});
		});
	}

	/* Ensure any third-party or core notices are positioned neatly after wp-header-end */
	function relocateNotices() {
		var $headerEnd = $('hr.wp-header-end');
		if (!$headerEnd.length) {
			return;
		}
		// If notices are trapped inside cards, heroes, or sections, relocate them cleanly to the notice zone
		$('.durmac-card').find('.notice, div.updated, div.error').each(function() {
			$(this).insertAfter($headerEnd);
		});
	}

	function initPage() {
		initResponsiveTables();
		initPermissionCheckboxes();
		initPluginCheckboxes();
		markPermOriginals();
		initBulkHeaders();
		initLocked();
		initPermSelectLabels();
		relocateNotices();
	}
	$(initPage);
	$(window).on('load', relocateNotices);

	/* ------------------------------------------------------------------
	 * 4. Auto-generate role slug from role name on Add Role form
	 * ------------------------------------------------------------------ */
	$(document).on('input', '#role_slug', function() {
		$(this).data('userModified', true);
	});

	$(document).on('input', '#role_name', function() {
		var $slug = $('#role_slug');
		if (!$slug.length || $slug.data('userModified') || !$('form input[name="durmac_action"][value="create_role"]').length) {
			return;
		}
		$slug.val(
			$(this).val()
				.toLowerCase()
				.replace(/[^a-z0-9\s_-]/g, '')
				.replace(/\s+/g, '_')
				.replace(/_+/g, '_')
				.substring(0, 50)
		);
	});

	/* ------------------------------------------------------------------
	 * 5. Confirmation Modal Handling
	 * ------------------------------------------------------------------ */
	function showModal(message, onConfirm, options) {
		options = options || {};
		var $modal = $('#durmac-confirm-modal');
		if (!$modal.length) {
			if (window.confirm(message)) {
				onConfirm();
			} else if (typeof options.onCancel === 'function') {
				options.onCancel();
			}
			return;
		}
		modalTrigger = document.activeElement;
		$('#durmac-modal-title').text(options.title || window.durmacT('confirmTitle', 'Confirm Action'));
		$('#durmac-modal-message').text(message);
		$('#durmac-modal-confirm').text(options.confirmLabel || window.durmacT('confirmLabel', 'Confirm'));
		$('#durmac-modal-cancel').text(options.cancelLabel || window.durmacT('cancelLabel', 'Cancel'));
		$modal.find('.durmac-modal-confirm')
			.toggleClass('button-primary', !options.danger)
			.toggleClass('durmac-btn-danger', !!options.danger);
		pendingActionCallback = onConfirm;
		pendingCancelCallback = typeof options.onCancel === 'function' ? options.onCancel : null;
		$modal.show().attr('aria-hidden', 'false');
		// Move focus into the dialog (cancel is the safe default).
		$modal.find('.durmac-modal-cancel, .durmac-modal-close').first().trigger('focus');
	}

	function closeModal() {
		var $modal = $('.durmac-modal:visible');
		$modal.hide().attr('aria-hidden', 'true');
		pendingActionCallback = null;
		pendingCancelCallback = null;
		// Return focus to whatever opened the dialog.
		if (modalTrigger && modalTrigger.focus) {
			$(modalTrigger).trigger('focus');
			modalTrigger = null;
		}
	}

	// The cancel button may carry its own action (e.g. "keep my data"); the
	// close icon and overlay always just dismiss the dialog.
	$(document).on('click', '.durmac-modal-cancel', function() {
		var cb = pendingCancelCallback;
		closeModal();
		if (typeof cb === 'function') {
			cb();
		}
	});

	$(document).on('click', '.durmac-modal-close, .durmac-modal-overlay', closeModal);

	$(document).on('click', '.durmac-modal-confirm', function() {
		if (typeof pendingActionCallback === 'function') {
			pendingActionCallback();
		}
		closeModal();
	});

	$(document).on('click', '.durmac-open-delete-dialog', function(e) {
		e.preventDefault();
		var roleSlug = $(this).data('role-slug');
		var roleName = $(this).data('role-name');
		var userCount = parseInt($(this).data('user-count'), 10) || 0;

		var $modal = $('#durmac-delete-role-modal');
		$modal.find('#durmac-delete-role-slug').val(roleSlug);
		$modal.find('#durmac-delete-role-display-name').text(roleName);
		$modal.find('#durmac-delete-role-display-slug').text(roleSlug);

		// Hide the current role from reassignment options
		$modal.find('#durmac-reassign-role option').show().each(function() {
			if ($(this).val() === roleSlug) {
				$(this).hide();
			}
		});
		var $selectedOpt = $modal.find('#durmac-reassign-role option:selected');
		if ($selectedOpt.val() === roleSlug) {
			$modal.find('#durmac-reassign-role option:not([value="' + roleSlug + '"])').first().prop('selected', true);
		}

		if (userCount > 0) {
			$modal.find('#durmac-reassign-container').show();
			$modal.find('#durmac-reassign-role').prop('required', true);
			$modal.find('#durmac-delete-user-notice').text(
				window.durmacT('reassignNotice', '%d users assigned to this role must be reassigned.').replace('%d', userCount)
			);
		} else {
			$modal.find('#durmac-reassign-container').hide();
			$modal.find('#durmac-reassign-role').prop('required', false);
		}

		modalTrigger = document.activeElement;
		$modal.show().attr('aria-hidden', 'false');
		$modal.find('.durmac-modal-cancel').trigger('focus');
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' && $('.durmac-modal').is(':visible')) {
			closeModal();
		}
	});

	window.durmacShowModal = showModal;

	/* ------------------------------------------------------------------
	 * 6. Instant navigation: switch between CodeCaste screens
	 *    (Overview / Roles / Content / Menus / Plugins / Settings)
	 *    without reloading the whole WordPress admin page.
	 *    Form POSTs (saving) still do a normal submit, so nothing about
	 *    saving, nonces or notices changes.
	 * ------------------------------------------------------------------ */
	if (!window.fetch || !window.DOMParser || !window.history || !window.history.pushState) {
		return; // Very old browser: fall back to normal page loads.
	}

	function isDurmacUrl(url) {
		try {
			var u = new URL(url, window.location.href);
			// admin.php may live outside /wp-admin on sites with a custom admin path.
			var adminPath = (window.durmacData && durmacData.adminPagePath) || '/wp-admin/admin.php';
			return u.origin === window.location.origin &&
				u.pathname === adminPath &&
				/^durmac-/.test(u.searchParams.get('page') || '');
		} catch (err) {
			return false;
		}
	}

	function syncWpSidebar(url) {
		var page = new URL(url, window.location.href).searchParams.get('page');
		var $sub = $('#toplevel_page_durmac-overview .wp-submenu li');
		if (!page || !$sub.length) {
			return;
		}
		$sub.removeClass('current').find('a').removeClass('current').removeAttr('aria-current');
		$sub.find('a[href$="page=' + page + '"]').addClass('current').attr('aria-current', 'page').parent().addClass('current');
	}

	function navigate(url, push, preserveScroll) {
		var app = document.getElementById(APP_ID);
		if (!app) {
			window.location.href = url;
			return;
		}
		var scrollTop = preserveScroll ? window.pageYOffset : 0;
		var searchValues = {};
		if (preserveScroll) {
			$('#' + APP_ID + ' .durmac-search-table').each(function() {
				searchValues[this.id] = $(this).val();
			});
		}
		if (currentRequest && currentRequest.abort) {
			currentRequest.abort();
		}
		var controller = window.AbortController ? new AbortController() : null;
		currentRequest = controller;

		$('body').addClass('durmac-loading');

		fetch(url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined })
			.then(function(res) {
				if (!res.ok) {
					throw new Error('HTTP ' + res.status);
				}
				return res.text();
			})
			.then(function(html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var fresh = doc.getElementById(APP_ID);
				if (!fresh) {
					window.location.href = url; // e.g. access denied / login screen
					return;
				}
				app.innerHTML = fresh.innerHTML;
				if (doc.title) {
					document.title = doc.title;
				}
				if (push) {
					window.history.pushState({ durmac: true }, '', url);
				} else if (preserveScroll) {
					window.history.replaceState({ durmac: true }, '', url);
				}
				syncWpSidebar(url);
				initPage();
				if (preserveScroll) {
					Object.keys(searchValues).forEach(function(id) {
						var $search = $('#' + APP_ID + ' #' + id);
						if ($search.length) {
							$search.val(searchValues[id]).trigger('input');
						}
					});
					window.scrollTo(0, scrollTop);
				} else {
					window.scrollTo(0, 0);
				}
				$('body').removeClass('durmac-loading');
			})
			.catch(function(err) {
				if (err && err.name === 'AbortError') {
					return;
				}
				window.location.href = url; // Safe fallback: normal navigation.
			});
	}

	// Links to other CodeCaste screens.
	$(document).on('click', '#' + APP_ID + ' a[href], .durmac-side a[href]', function(e) {
		if (e.isDefaultPrevented() || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.which > 1) {
			return;
		}
		if (this.target && this.target !== '_self') {
			return;
		}
		if (!isDurmacUrl(this.href)) {
			return;
		}
		e.preventDefault();
		navigate(this.href, true);
	});

	// GET forms (the "select role" bars) navigate instantly too.
	$(document).on('submit', '#' + APP_ID + ' form[method="get"]', function(e) {
		var action = this.getAttribute('action') || window.location.href;
		var url = new URL(action, window.location.href);
		new FormData(this).forEach(function(value, key) {
			url.searchParams.set(key, value);
		});
		if (!isDurmacUrl(url.toString())) {
			return;
		}
		e.preventDefault();
		navigate(url.toString(), true);
	});

	// Labels of important rows whose access was newly set to "deny".
	function durmacNewlyBlockedItems($form) {
		var newlyBlocked = [];
		$form.find('tr[data-important="1"]').each(function() {
			var $row = $(this);
			var original = $row.attr('data-orig-access') || '';
			var label = $row.attr('data-label') || '';
			var $access = $row.find('input.durmac-perm-value[name*="[access]"]');
			if ($access.length && $access.val() === 'deny' && original !== 'deny' && label) {
				newlyBlocked.push(label);
			}
		});
		return newlyBlocked;
	}

	// Newly blocked important rows need the same styled confirmation. This
	// handler is registered before the generic AJAX submit handler so the
	// request is never sent before the user answers.
	$(document).on('submit', '#durmac-role-form', function(e) {
		var $form = $(this);
		if ($form.data('durmacRiskConfirmed')) {
			return;
		}
		var newlyBlocked = durmacNewlyBlockedItems($form);
		if (!newlyBlocked.length) {
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		var confirmMsg = window.durmacT('blockRoleWarning', 'You are about to block: %s. People with this user type will not be able to open them. Continue?').replace('%s', newlyBlocked.join(', '));
		showModal(confirmMsg, function() {
			$form.data('durmacRiskConfirmed', true);
			$form.trigger('submit');
		}, { confirmLabel: window.durmacT('continueLabel', 'Continue?') });
	});

	// Submit plugin actions in the background, then refresh only the plugin
	// screen so saved state and notices are current without losing scroll.
	$(document).on('submit', 'form[method="post"]', function(e) {
		var form = this;
		if (e.isDefaultPrevented() || !form.querySelector('input[name="durmac_action"]') || $(form).data('durmacSubmitting')) {
			return;
		}

		e.preventDefault();
		$(form).data('durmacSubmitting', true);
		var $buttons = $(form).find(':submit').prop('disabled', true);
		$('body').addClass('durmac-loading');

		fetch(form.action || window.location.href, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-Durmac-Ajax': '1' },
			body: new FormData(form)
		})
			.then(function(response) {
				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}
				return response.json();
			})
			.then(function(result) {
				if (!result || !result.success || !result.data || !result.data.redirect || !isDurmacUrl(result.data.redirect)) {
					throw new Error('Invalid save response');
				}
				navigate(result.data.redirect, false, true);
			})
			.catch(function() {
				$('body').removeClass('durmac-loading');
				$(form).removeData('durmacSubmitting');
				$(form).removeData('durmacRiskConfirmed');
				$buttons.prop('disabled', false);
				$(form).find('select.durmac-perm-select, input.durmac-perm-value, input.durmac-plugin-perm-value').prop('disabled', false);
				$('#durmac-ajax-error').remove();
				$('#' + APP_ID + ' .durmac-shell-body').prepend(
					$('<div id="durmac-ajax-error" class="notice notice-error is-dismissible"><p></p></div>')
						.find('p').text((window.durmacData && durmacData.saveFailed) || 'Could not confirm whether your changes were saved. Check before trying again.')
						.end()
				);
			});
	});

	// Role dropdown: submit when changed (replaces the old inline onchange reload).
	$(document).on('change', '.durmac-role-selector-bar select', function() {
		$(this.form).trigger('submit');
	});

	window.addEventListener('popstate', function() {
		if (isDurmacUrl(window.location.href)) {
			navigate(window.location.href, false);
		}
	});

})(jQuery);

// Auto-save user restriction switches.
(function($) {
	'use strict';
	$(document).on('change', 'form.durmac-ur-form[data-autosave] .durmac-switch input[type="checkbox"]', function() {
		var $input = $(this);
		var $form = $input.closest('form');
		var $option = $input.closest('.durmac-ur-option');
		var $status = $form.find('.durmac-ur-status');
		var on = $input.is(':checked');
		var T = window.durmacT;
		var data = $form.find('.durmac-switch input[type="checkbox"]').filter(':checked').map(function() {
			return { name: this.name, value: this.value };
		}).get();
		data.push({ name: 'action', value: 'durmac_autosave_restrictions' });
		data.push({ name: 'nonce', value: $form.data('nonce') });
		data.push({ name: 'user_id', value: $form.find('input[name="user_id"]').val() });
		$input.prop('disabled', true);
		$status.removeClass('is-error').text(T('savingLabel', 'Saving…'));
		$.post(T('ajaxUrl', window.ajaxurl), data, null, 'json').done(function(res) {
			if (!res || !res.success) { return fail(); }
			$option.toggleClass('is-on', on);
			$option.find('.description').text(on ? T('restrictionOn', 'Access removed. Turn off to restore access.') : T('restrictionOff', 'Access allowed. Turn on to remove access.'));
			var n = parseInt(res.data.count, 10) || 0;
			var label = n === 1 ? T('restrictionOne', '1 restriction active') : T('restrictionMany', '%d restrictions active').replace('%d', n);
			$('.durmac-ur-count').toggleClass('has-restrictions', n > 0).text(label);
			$status.text(T('savedLabel', 'Saved'));
			setTimeout(function() { $status.text(''); }, 2000);
		}).fail(fail).always(function() { $input.prop('disabled', false); });
		function fail() {
			$input.prop('checked', !on);
			$status.addClass('is-error').text(T('saveFailed', 'Could not save. Please try again.'));
		}
	});
})(jQuery);

// Admin menu table: ticking a parent menu ticks all its submenus in the same
// column; unticking a parent unticks them too. Changing a single submenu only
// affects that submenu (the parent and its siblings are left alone).
(function($) {
	'use strict';
	$(document).on('change', '.durmac-menu-table .durmac-parent-menu-row .durmac-perm-checkbox, #durmac-menus-table .durmac-parent-menu-row .durmac-perm-checkbox, .durmac-parent-menu-row .durmac-perm-checkbox', function() {
		var $cell = $(this).closest('td');
		var col = $cell.index();
		var checked = this.checked;
		$cell.closest('tr').nextUntil('.durmac-parent-menu-row').filter('.durmac-child-menu-row').each(function() {
			var $cb = $(this).children('td').eq(col).find('.durmac-perm-checkbox');
			if (!$cb.length) { return; }
			$cb.prop('indeterminate', false).prop('checked', checked);
			$cb.closest('td').find('.durmac-perm-value').val(checked ? 'deny' : 'allow');
		});
	});
})(jQuery);
