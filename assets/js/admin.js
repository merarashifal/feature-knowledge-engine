/**
 * Antarman Knowledge Engine Admin Scripts
 *
 * @package AKE
 */

(function ($) {
	'use strict';

	$(function () {
		// Clear Logs AJAX handler
		$('#ake-clear-logs-btn').on('click', function (e) {
			e.preventDefault();

			if (!confirm(akeAdmin.strings.confirm_clear)) {
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).text(akeAdmin.strings.clearing_logs);

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_clear_logs',
					nonce: akeAdmin.nonce
				},
				success: function (response) {
					if (response.success) {
						alert(response.data.message || akeAdmin.strings.logs_cleared);
						window.location.reload();
					} else {
						alert(response.data.message || akeAdmin.strings.error);
						$btn.prop('disabled', false).text('Clear All Logs');
					}
				},
				error: function () {
					alert(akeAdmin.strings.error);
					$btn.prop('disabled', false).text('Clear All Logs');
				}
			});
		});
	});
})(jQuery);
