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

		// 5. Toggle Entity Creation & Edge Linking Panels
		$('#ake-toggle-add-entity-btn').on('click', function () {
			$('#ake-link-edge-panel').hide();
			$('#ake-add-entity-panel').slideToggle(200);
			$('#ake-new-name').focus();
		});

		$('#ake-cancel-add-entity-btn').on('click', function () {
			$('#ake-add-entity-panel').slideUp(200);
		});

		$('#ake-toggle-link-edge-btn').on('click', function () {
			$('#ake-add-entity-panel').hide();
			$('#ake-link-edge-panel').slideToggle(200);
		});

		// 6. Handle Entity Creation Form Submit
		$('#ake-create-entity-form').on('submit', function (e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');

			$btn.prop('disabled', true).text('Saving...');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_create_entity',
					nonce: akeAdmin.nonce,
					name: $('#ake-new-name').val(),
					entity_type: $('#ake-new-type').val(),
					description: $('#ake-new-desc').val()
				},
				success: function (res) {
					if (res.success) {
						alert(res.data.message || 'Entity created successfully.');
						window.location.reload();
					} else {
						alert('Error: ' + (res.data.message || 'Failed to create entity.'));
						$btn.prop('disabled', false).text('Save Entity to Graph');
					}
				},
				error: function () {
					alert('Network error creating entity.');
					$btn.prop('disabled', false).text('Save Entity to Graph');
				}
			});
		});

		// 7. Handle Link Edge Form Submit
		$('#ake-link-edge-form').on('submit', function (e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');

			$btn.prop('disabled', true).text('Linking...');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_link_relation',
					nonce: akeAdmin.nonce,
					source_id: $('#ake-edge-source').val(),
					target_id: $('#ake-edge-target').val(),
					relation_type: $('#ake-edge-type').val()
				},
				success: function (res) {
					$btn.prop('disabled', false).text('Link Edge');
					if (res.success) {
						alert(res.data.message || 'Relationship linked successfully.');
						$form[0].reset();
						$('#ake-link-edge-panel').slideUp(200);
					} else {
						alert('Error: ' + (res.data.message || 'Failed to link relationship.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('Link Edge');
					alert('Network error linking relationship.');
				}
			});
		});

		// 8. Inspect Subgraph Cluster
		$('.ake-inspect-graph-btn').on('click', function () {
			var entityId = $(this).data('id');
			var entityName = $(this).data('name');

			var $modal = $('#ake-subgraph-inspector');
			var $title = $('#ake-inspector-title');
			var $content = $('#ake-inspector-content');

			$title.text('Graph Cluster for: #' + entityId + ' ' + entityName);
			$content.html('<span style="color:#94a3b8;"><span class="dashicons dashicons-update spin"></span> Traversing connected graph nodes and relations...</span>');
			$modal.slideDown(200);

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_get_entity_subgraph',
					nonce: akeAdmin.nonce,
					entity_id: entityId,
					depth: 1
				},
				success: function (res) {
					if (res.success) {
						var sg = res.data;
						var html = '<div style="margin-bottom:8px; color:#38bdf8;"><strong>Nodes in Cluster (' + sg.nodes.length + '):</strong></div>';
						html += '<ul style="margin:0 0 12px 16px; list-style:disc;">';
						$.each(sg.nodes, function (i, node) {
							html += '<li>[#' + node.id + '] <strong>' + node.name + '</strong> (' + node.entity_type + ')</li>';
						});
						html += '</ul>';

						html += '<div style="margin-bottom:8px; color:#38bdf8;"><strong>Connected Directed Edges (' + sg.edges.length + '):</strong></div>';
						if (sg.edges.length === 0) {
							html += '<div style="color:#94a3b8; font-style:italic;">No relationship edges connected yet. Link this entity to other nodes using the "Link Graph Edge" button above.</div>';
						} else {
							html += '<ul style="margin:0 0 0 16px; list-style:circle;">';
							$.each(sg.edges, function (i, edge) {
								html += '<li>#' + edge.source_entity_id + ' ──[<span style="color:#fde047;">' + edge.relation_type + '</span>]──▶ #' + edge.target_entity_id + ' (weight: ' + edge.weight + ')</li>';
							});
							html += '</ul>';
						}
						$content.html(html);
					} else {
						$content.html('<span style="color:#ef4444;">Failed to load graph cluster.</span>');
					}
				},
				error: function () {
					$content.html('<span style="color:#ef4444;">Network error inspecting graph.</span>');
				}
			});
		});

		$('#ake-close-inspector-btn').on('click', function () {
			$('#ake-subgraph-inspector').slideUp(200);
		});

		// 9. Export Artifact Generator
		$('#ake-export-form').on('submit', function (e) {
			e.preventDefault();

			var $btn = $('#ake-generate-export-btn');
			var $statusBox = $('#ake-export-status-box');
			var $statusContent = $('#ake-export-status-content');

			var format = $('input[name="export_format"]:checked').val();
			var scope = $('#export_scope').val();
			var compress = $('#export_compress').is(':checked') ? 1 : 0;

			$btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Streaming Artifact...');
			$statusBox.css({
				'display': 'block',
				'background': 'rgba(14, 165, 233, 0.1)',
				'border': '1px solid rgba(14, 165, 233, 0.3)',
				'color': '#38bdf8'
			});
			$statusContent.html('<span class="dashicons dashicons-update spin"></span> Export in progress... Streaming database records to disk handle and computing SHA-256 checksum...');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_generate_export',
					nonce: akeAdmin.nonce,
					format: format,
					scope: scope,
					compress: compress
				},
				success: function (res) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-cloud-saved"></span> Stream & Generate Export');

					if (res.success) {
						var d = res.data.data;
						$statusBox.css({
							'background': 'rgba(34, 197, 94, 0.1)',
							'border': '1px solid rgba(34, 197, 94, 0.3)',
							'color': '#4ade80'
						});

						var successHtml = '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">' +
							'<div>' +
								'<strong style="font-size:15px;">✓ ' + (res.data.message || 'Export generated successfully!') + '</strong><br>' +
								'<span style="color:#94a3b8; font-size:12px;">Records: ' + d.record_count.toLocaleString() + ' | Duration: ' + d.duration_seconds + 's | SHA256: <code>' + d.checksum.substring(0, 16) + '...</code></span>' +
							'</div>' +
							'<div>' +
								'<a href="' + d.download_url + '" class="button button-primary" style="display:inline-flex; align-items:center; gap:6px;">' +
									'<span class="dashicons dashicons-download"></span> Download ' + d.file_name +
								'</a>' +
							'</div>' +
						'</div>';

						$statusContent.html(successHtml);

						// Append to history table
						$('#ake-no-exports-row').remove();
						var newRow = '<tr>' +
							'<td><strong><code>' + d.file_name + '</code></strong></td>' +
							'<td><span class="ake-pill ake-pill-info">' + format.toUpperCase() + '</span></td>' +
							'<td>' + d.record_count.toLocaleString() + '</td>' +
							'<td>' + d.file_size_human + '</td>' +
							'<td><code style="font-size:11px; color:#94a3b8;" title="' + d.checksum + '">' + d.checksum.substring(0, 16) + '...</code></td>' +
							'<td>Just now</td>' +
							'<td style="text-align:right;">' +
								'<a href="' + d.download_url + '" class="button button-small button-secondary">' +
									'<span class="dashicons dashicons-download" style="vertical-align:middle; font-size:16px;"></span> Download' +
								'</a>' +
							'</td>' +
						'</tr>';

						$('#ake-export-history-tbody').prepend(newRow);
					} else {
						$statusBox.css({
							'background': 'rgba(239, 68, 68, 0.1)',
							'border': '1px solid rgba(239, 68, 68, 0.3)',
							'color': '#ef4444'
						});
						$statusContent.html('<strong>Export Failed:</strong> ' + (res.data.message || 'Unknown error occurred.'));
					}
				},
				error: function (xhr) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-cloud-saved"></span> Stream & Generate Export');
					$statusBox.css({
						'background': 'rgba(239, 68, 68, 0.1)',
						'border': '1px solid rgba(239, 68, 68, 0.3)',
						'color': '#ef4444'
					});
					var msg = 'Network error during export.';
					if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						msg = xhr.responseJSON.data.message;
					}
					$statusContent.html('<strong>Export Failed:</strong> ' + msg);
				}
			});
		});

		// 10. API Key Management
		$('#ake-open-create-key-btn').on('click', function () {
			$('#ake-create-key-modal').css('display', 'flex');
			$('#key_name').val('').focus();
		});

		$('#ake-close-create-key-btn').on('click', function () {
			$('#ake-create-key-modal').hide();
		});

		$('#key_tier').on('change', function () {
			var tier = $(this).val();
			if ('pro' === tier) {
				$('#key_rate_limit').val(300);
			} else if ('unlimited' === tier) {
				$('#key_rate_limit').val(5000);
			} else {
				$('#key_rate_limit').val(60);
			}
		});

		$('#ake-create-key-form').on('submit', function (e) {
			e.preventDefault();

			var $btn = $('#ake-submit-create-key-btn');
			var name = $('#key_name').val();
			var tier = $('#key_tier').val();
			var rateLimit = $('#key_rate_limit').val();
			var perms = [];
			$('input[name="key_permissions[]"]:checked').each(function () {
				perms.push($(this).val());
			});

			$btn.prop('disabled', true).text('Generating...');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_create_api_key',
					nonce: akeAdmin.nonce,
					name: name,
					tier: tier,
					rate_limit: rateLimit,
					permissions: perms
				},
				success: function (res) {
					$btn.prop('disabled', false).text('Generate Key');
					if (res.success) {
						var d = res.data.data;
						$('#ake-create-key-modal').hide();

						// Show secret key banner
						$('#ake-new-raw-key').val(d.raw_key);
						$('#ake-new-key-alert').slideDown(200);

						// Append to table
						$('#ake-no-keys-row').remove();
						var row = '<tr id="ake-key-row-' + d.id + '">' +
							'<td><strong>' + d.name + '</strong></td>' +
							'<td><code>' + d.key_prefix + '</code></td>' +
							'<td><span class="ake-pill ake-pill-info">' + d.tier.toUpperCase() + '</span></td>' +
							'<td>' + Number(d.rate_limit).toLocaleString() + ' /min</td>' +
							'<td>0</td>' +
							'<td>Never</td>' +
							'<td><span class="ake-pill ake-pill-success">ACTIVE</span></td>' +
							'<td style="text-align:right;">' +
								'<button type="button" class="button button-small button-link-delete ake-revoke-key-btn" data-id="' + d.id + '" data-name="' + d.name + '">Revoke</button>' +
							'</td>' +
						'</tr>';
						$('#ake-keys-tbody').prepend(row);
					} else {
						alert('Failed to create API key: ' + (res.data.message || 'Unknown error'));
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('Generate Key');
					alert('Network error creating API Key.');
				}
			});
		});

		// Copy API Key
		$('#ake-copy-key-btn').on('click', function () {
			var $input = $('#ake-new-raw-key');
			$input.select();
			navigator.clipboard.writeText($input.val()).then(function () {
				$('#ake-copy-status').fadeIn(150).delay(2000).fadeOut(200);
			});
		});

		// Revoke API Key
		$(document).on('click', '.ake-revoke-key-btn', function () {
			var keyId = $(this).data('id');
			var name = $(this).data('name');

			if (!confirm('Are you sure you want to revoke API Key for "' + name + '"? Any applications using this key will be blocked immediately.')) {
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true).text('Revoking...');

			$.ajax({
				url: akeAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ake_revoke_api_key',
					nonce: akeAdmin.nonce,
					key_id: keyId
				},
				success: function (res) {
					if (res.success) {
						var $row = $('#ake-key-row-' + keyId);
						$row.find('.ake-pill-success').replaceWith('<span class="ake-pill" style="background:#475569; color:#cbd5e1;">REVOKED</span>');
						$btn.replaceWith('<span style="color:#64748b; font-size:12px;">—</span>');
					} else {
						alert('Failed to revoke API Key: ' + (res.data.message || 'Error'));
						$btn.prop('disabled', false).text('Revoke');
					}
				},
				error: function () {
					alert('Network error revoking API Key.');
					$btn.prop('disabled', false).text('Revoke');
				}
			});
		});

		// 11. SDK Documentation Tabs
		$('.ake-tab-btn').on('click', function () {
			var tabId = $(this).data('tab');
			$('.ake-tab-btn').removeClass('ake-tab-active button-primary');
			$(this).addClass('ake-tab-active button-primary');
			$('.ake-tab-pane').hide();
			$('#' + tabId).fadeIn(150);
		});
	});
})(jQuery);
