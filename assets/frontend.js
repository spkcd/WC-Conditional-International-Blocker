/**
 * Frontend JavaScript for WC Conditional International Blocker
 *
 * Handles dismissible notices and interactive components.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

(function($) {
	'use strict';

	/**
	 * Handle dismissible notice functionality.
	 */
	function initDismissibleNotices() {
		// Handle dismiss button clicks
		$(document).on('click', '.wc-cib-dismiss', function(e) {
			e.preventDefault();
			
			var $notice = $(this).closest('.wc-cib-dismissible');
			
			// Add hiding class for animation
			$notice.addClass('hiding');
			
			// Remove after animation completes
			setTimeout(function() {
				$notice.slideUp(300, function() {
					$(this).remove();
				});
			}, 300);
		});
	}

	/**
	 * Handle bulk remove button with confirmation (optional).
	 */
	function initBulkRemoveButton() {
		// Optional: Add confirmation dialog
		$(document).on('click', '.wc-cib-bulk-remove-button', function(e) {
			// Check if confirmation is needed via filter
			if (typeof wcCibFrontend !== 'undefined' && wcCibFrontend.confirmBulkRemove) {
				if (!confirm(wcCibFrontend.confirmBulkRemoveText)) {
					e.preventDefault();
					return false;
				}
			}
		});
	}

	/**
	 * Initialize on document ready.
	 */
	$(document).ready(function() {
		initDismissibleNotices();
		initBulkRemoveButton();
	});

	/**
	 * Re-initialize after cart fragments update (for mini-cart).
	 */
	$(document.body).on('wc_fragments_refreshed wc_fragments_loaded', function() {
		// Notices are re-rendered, no need to reinit in this case
	});

})(jQuery);