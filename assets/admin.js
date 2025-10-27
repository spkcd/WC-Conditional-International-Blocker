/**
 * Admin JavaScript for WC Conditional International Blocker
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		// Initialize Select2/SelectWoo for multiselect fields.
		if ($.fn.selectWoo) {
			$('.wc-enhanced-select').selectWoo({
				width: '400px',
				placeholder: $(this).data('placeholder') || 'Select...',
				allowClear: true
			});
		}

		// Tag input functionality for categories.
		initializeTagInput();

		// Reset button confirmation.
		$('#wc-intl-blocker-reset-btn').on('click', function(e) {
			if (!confirm(wcIntlBlockerAdmin.confirmReset)) {
				e.preventDefault();
				return false;
			}
		});

		// Show/hide fields based on checkbox states.
		handleConditionalFields();
	});

	/**
	 * Initialize tag-like input for category field.
	 */
	function initializeTagInput() {
		var $input = $('.wc-intl-blocker-tag-input');
		
		if ($input.length === 0) {
			return;
		}

		// Add visual tag styling on blur.
		$input.on('blur', function() {
			var value = $(this).val();
			if (value) {
				// Clean up the value (trim spaces, remove duplicates).
				var tags = value.split(',')
					.map(function(tag) {
						return tag.trim();
					})
					.filter(function(tag, index, self) {
						return tag && self.indexOf(tag) === index;
					});
				
				$(this).val(tags.join(', '));
			}
		});

		// Add placeholder behavior.
		$input.attr('placeholder', 'service, epus');

		// Add helpful styling class.
		$input.addClass('wc-intl-blocker-tags-active');
	}

	/**
	 * Handle conditional field display.
	 */
	function handleConditionalFields() {
		// Example: Show additional fields based on checkbox state.
		// This can be expanded as needed.
		
		// Show help text when block_all_except_us is checked.
		$('#block_all_except_us').on('change', function() {
			var $additionalCountries = $('#additional_blocked_countries').closest('tr');
			
			if ($(this).is(':checked')) {
				$additionalCountries.find('.description').text(
					'Additional countries will be blocked in addition to the US-only rule.'
				);
			} else {
				$additionalCountries.find('.description').text(
					'Select which countries should be blocked from purchasing restricted items.'
				);
			}
		}).trigger('change');
	}

})(jQuery);