(function () {
	'use strict';

	function initShmComponents(root) {
		const scope = root || document;
		const i18n = window.shmAdminI18n || {
			recordsLabel: 'records',
			viewLabel: 'View',
			hideLabel: 'Hide',
		};

		// 1. Threshold filter (works with #shmThresholdSelect + #shmQueryTable)
		const thresholdSelect = scope.querySelector('#shmThresholdSelect');
		const table = scope.querySelector('#shmQueryTable');
		const countBadge = scope.querySelector('#shmVisibleCount');
		const emptyRow = scope.querySelector('#shmFilterEmpty');

		if (thresholdSelect && table && !thresholdSelect.dataset.shmBound) {
			thresholdSelect.dataset.shmBound = '1';
			thresholdSelect.addEventListener('change', function () {
				const minMs = parseFloat(this.value) || 0;
				const rows = table.querySelectorAll('tbody tr[data-time-ms]');
				let visible = 0;

				rows.forEach(function (row) {
					const rowMs = parseFloat(row.getAttribute('data-time-ms')) || 0;
					const show = rowMs >= minMs;
					row.hidden = !show;
					if (show) {
						visible++;
					}
				});

				if (emptyRow) {
					emptyRow.hidden = visible > 0;
				}
				if (countBadge) {
					countBadge.textContent = visible.toLocaleString() + ' ' + i18n.recordsLabel;
				}
			});
		}

		// 2. Call stack toggle
		scope.querySelectorAll('.shm-toggle-stack').forEach(function (btn) {
			if (btn.dataset.shmBound) {
				return;
			}
			btn.dataset.shmBound = '1';
			btn.addEventListener('click', function () {
				const targetId = btn.getAttribute('aria-controls');
				const target = document.getElementById(targetId);
				if (!target) {
					return;
				}
				const expanded = btn.getAttribute('aria-expanded') === 'true';
				btn.setAttribute('aria-expanded', String(!expanded));
				target.hidden = expanded;
				btn.textContent = expanded ? i18n.viewLabel : i18n.hideLabel;
			});
		});
	}

	window.ShmComponents = { init: initShmComponents };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			initShmComponents(document);
		});
	} else {
		initShmComponents(document);
	}
})();