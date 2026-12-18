(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const i18n = window.shmAdminI18n || {
			recordsLabel: 'records',
			viewLabel: 'View',
			hideLabel: 'Hide',
		};

		const table = document.getElementById('shmQueryTable');
		const thresholdSelect = document.getElementById('shmThresholdSelect');
		const countBadge = document.getElementById('shmVisibleCount');
		const emptyRow = document.getElementById('shmFilterEmpty');

		if (thresholdSelect && table) {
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

		document.querySelectorAll('.shm-toggle-stack').forEach(function (btn) {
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
	});
})();