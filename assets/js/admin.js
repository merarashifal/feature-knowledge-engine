/**
 * Antarman Knowledge Engine Admin Scripts.
 *
 * Coordinates AJAX actions for log maintenance, dataset downloads,
 * and multi-stage batch ingestion.
 *
 * @package AKE
 */

(function ($) {
	'use strict';

	$(function () {
		// 1. Clear Logs AJAX handler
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

		// 2. Download Dataset AJAX handler
		$('.ake-download-btn').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var key = $btn.data('key');
			var $card = $('#card-' + key);
			var $badge = $card.find('.ake-status-badge');

			$btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Downloading...');
			$badge.html('<span class="ake-pill ake-pill-info">Downloading...</span>');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_download_dataset',
					nonce: akeAdmin.nonce,
					dataset_key: key
				},
				success: function (res) {
					if (res.success) {
						$badge.html('<span class="ake-pill ake-pill-success">Ready (' + res.data.size_human + ')</span>');
						$btn.prop('disabled', false).removeClass('button-primary').addClass('button-secondary').html('<span class="dashicons dashicons-download"></span> Re-Download');
					} else {
						alert('Download failed: ' + (res.data.message || 'Unknown error'));
						$badge.html('<span class="ake-pill ake-pill-danger">Failed</span>');
						$btn.prop('disabled', false).html('<span class="dashicons dashicons-download"></span> Retry');
					}
				},
				error: function () {
					alert('Download failed due to network error.');
					$badge.html('<span class="ake-pill ake-pill-danger">Failed</span>');
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-download"></span> Retry');
				}
			});
		});

		// 3. Custom Country Download AJAX handler
		$('#ake-custom-country-download-btn').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var iso = $.trim($('#ake-custom-country').val()).toUpperCase();
			var $status = $('#ake-custom-download-status');

			if (!iso || iso.length !== 2) {
				alert('Please enter a valid 2-letter ISO country code (e.g. US, NP, LK).');
				return;
			}

			$btn.prop('disabled', true).text('Downloading...');
			$status.html('<span style="color:#2271b1;"><span class="dashicons dashicons-update spin"></span> Downloading ' + iso + '.zip from GeoNames...</span>');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_download_dataset',
					nonce: akeAdmin.nonce,
					dataset_key: 'places_country',
					country_iso: iso
				},
				success: function (res) {
					$btn.prop('disabled', false).text('Download Country Archive');
					if (res.success) {
						$status.html('<span style="color:#03543f; font-weight:600;">✓ ' + res.data.message + '</span>');
					} else {
						$status.html('<span style="color:#9b1c1c;">✗ ' + (res.data.message || 'Download failed') + '</span>');
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('Download Country Archive');
					$status.html('<span style="color:#9b1c1c;">✗ Network error during download.</span>');
				}
			});
		});

		// 4. Ingestion Pipeline Sequential Runner
		$('#ake-start-ingestion-btn').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var country = $('#ake-ingest-country').val();
			var batchSize = $('#ake-ingest-batch-size').val();

			var $container = $('#ake-progress-container');
			var $bar = $('#ake-progress-bar');
			var $pct = $('#ake-progress-percentage');
			var $label = $('#ake-progress-step-label');
			var $term = $('#ake-ingest-terminal');

			$btn.prop('disabled', true);
			$container.show();
			$term.empty();

			function logLine(msg, color) {
				var style = color ? ' style="color:' + color + ';"' : '';
				$term.append('<div class="ake-log-line"' + style + '>' + msg + '</div>');
				$term.scrollTop($term[0].scrollHeight);
			}

			function setStageStatus(stageId, status, isSuccess) {
				var $el = $('#' + stageId).find('.ake-stage-status');
				if (isSuccess) {
					$el.removeClass('ake-muted').addClass('ake-pill ake-pill-success').text(status);
				} else {
					$el.removeClass('ake-muted').addClass('ake-pill ake-pill-info').text(status);
				}
			}

			logLine('Starting ingestion pipeline for country: ' + country + ' (Batch: ' + batchSize + ')...', '#38bdf8');

			// Step 1: Countries
			setStageStatus('stage-countries', 'Running...', false);
			$label.text('Step 1/4: Ingesting Global Countries...');
			$bar.css('width', '15%');
			$pct.text('15%');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_run_ingestion_chunk',
					nonce: akeAdmin.nonce,
					step: 'countries',
					country_iso: country,
					batch_size: batchSize
				},
				success: function (res1) {
					if (!res1.success) {
						logLine('Error: ' + (res1.data.message || 'Countries step failed'), '#ef4444');
						$btn.prop('disabled', false);
						return;
					}

					logLine('✓ Step 1 Complete: Ingested ' + res1.data.processed + ' countries.', '#4ade80');
					setStageStatus('stage-countries', 'Completed (' + res1.data.processed + ')', true);

					// Step 2: States
					setStageStatus('stage-states', 'Running...', false);
					$label.text('Step 2/4: Ingesting States & Provinces...');
					$bar.css('width', '40%');
					$pct.text('40%');

					$.ajax({
						url: akeAdmin.ajax_url,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'ake_run_ingestion_chunk',
							nonce: akeAdmin.nonce,
							step: 'states',
							country_iso: country,
							batch_size: batchSize
						},
						success: function (res2) {
							if (!res2.success) {
								logLine('Error: ' + (res2.data.message || 'States step failed'), '#ef4444');
								$btn.prop('disabled', false);
								return;
							}

							logLine('✓ Step 2 Complete: Ingested ' + res2.data.processed + ' states.', '#4ade80');
							setStageStatus('stage-states', 'Completed (' + res2.data.processed + ')', true);

							// Step 3: Districts
							setStageStatus('stage-districts', 'Running...', false);
							$label.text('Step 3/4: Ingesting Districts...');
							$bar.css('width', '65%');
							$pct.text('65%');

							$.ajax({
								url: akeAdmin.ajax_url,
								type: 'POST',
								dataType: 'json',
								data: {
									action: 'ake_run_ingestion_chunk',
									nonce: akeAdmin.nonce,
									step: 'districts',
									country_iso: country,
									batch_size: batchSize
								},
								success: function (res3) {
									if (!res3.success) {
										logLine('Error: ' + (res3.data.message || 'Districts step failed'), '#ef4444');
										$btn.prop('disabled', false);
										return;
									}

									logLine('✓ Step 3 Complete: Ingested ' + res3.data.processed + ' districts.', '#4ade80');
									setStageStatus('stage-districts', 'Completed (' + res3.data.processed + ')', true);

									// Step 4: Places & Knowledge Graph Auto-Projection
									setStageStatus('stage-places', 'Running...', false);
									$label.text('Step 4/4: Ingesting Places & Auto-Projecting Knowledge Graph Entities...');
									$bar.css('width', '85%');
									$pct.text('85%');

									$.ajax({
										url: akeAdmin.ajax_url,
										type: 'POST',
										dataType: 'json',
										data: {
											action: 'ake_run_ingestion_chunk',
											nonce: akeAdmin.nonce,
											step: 'places',
											country_iso: country,
											batch_size: batchSize
										},
										success: function (res4) {
											$btn.prop('disabled', false);
											if (!res4.success) {
												logLine('Error: ' + (res4.data.message || 'Places step failed'), '#ef4444');
												return;
											}

											$bar.css('width', '100%');
											$pct.text('100%');
											$label.text('Pipeline Finished Successfully!');
											setStageStatus('stage-places', 'Completed (' + res4.data.processed_places + ')', true);

											logLine('✓ Step 4 Complete: ' + res4.data.processed_places + ' places added.', '#4ade80');
											logLine('✨ Auto-Projected ' + res4.data.projected_entities + ' sacred/cultural entities into Knowledge Graph (ake_entity)!', '#fbbf24');
											logLine('Pipeline Ingestion Finished Successfully.', '#38bdf8');
										},
										error: function (xhr) {
											$btn.prop('disabled', false);
											logLine('Places step AJAX failed: ' + xhr.statusText, '#ef4444');
										}
									});
								},
								error: function (xhr) {
									$btn.prop('disabled', false);
									logLine('Districts step AJAX failed: ' + xhr.statusText, '#ef4444');
								}
							});
						},
						error: function (xhr) {
							$btn.prop('disabled', false);
							logLine('States step AJAX failed: ' + xhr.statusText, '#ef4444');
						}
					});
				},
				error: function (xhr) {
					$btn.prop('disabled', false);
					logLine('Countries step AJAX failed: ' + xhr.statusText, '#ef4444');
				}
			});
		});
	});
})(jQuery);
