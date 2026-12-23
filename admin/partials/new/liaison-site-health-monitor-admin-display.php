<?php
/**
 * Enhanced Site Health Monitor admin view.
 *
 * Variables supplied by render_page_tabs():
 * $wp_version, $liaisihm_rows
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$liaisihm_rows = isset( $liaisihm_rows ) && is_array( $liaisihm_rows )
	? $liaisihm_rows
	: array();

$wp_version_display = isset( $wp_version ) && '' !== (string) $wp_version
	? (string) $wp_version
	: get_bloginfo( 'version' );

$get_value = static function ( $item, $keys, $default = '' ) {
	foreach ( $keys as $key ) {
		if ( is_object( $item ) && isset( $item->{$key} ) ) {
			return $item->{$key};
		}
		if ( is_array( $item ) && isset( $item[ $key ] ) ) {
			return $item[ $key ];
		}
	}
	return $default;
};

// 預先統計 KPI 與查詢類型分佈
$query_count     = count( $liaisihm_rows );
$total_time_ms   = 0.0;
$max_time_ms     = 0.0;
$numeric_count   = 0;
$normalized_rows = array();

$distribution = array(
	'postmeta' => array(
		'label' => __( 'Metadata queries', 'liaison-site-health-monitor' ),
		'time'  => 0.0,
		'class' => 'amber',
	),
	'posts'    => array(
		'label' => __( 'Post queries', 'liaison-site-health-monitor' ),
		'time'  => 0.0,
		'class' => 'blue',
	),
	'options'  => array(
		'label' => __( 'Options queries', 'liaison-site-health-monitor' ),
		'time'  => 0.0,
		'class' => 'green',
	),
	'other'    => array(
		'label' => __( 'Other queries', 'liaison-site-health-monitor' ),
		'time'  => 0.0,
		'class' => 'muted',
	),
);

foreach ( $liaisihm_rows as $index => $row ) {
	$query_time  = $get_value( $row, array( 'total_time_ms', 'query_time', 'time', 'execution_time' ) );
	$query_text  = (string) $get_value( $row, array( 'query_text', 'query', 'sql' ) );
	$request_uri = (string) $get_value( $row, array( 'request_uri', 'uri' ) );
	$created_at  = (string) $get_value( $row, array( 'created_at', 'created', 'date' ) );
	$call_stack  = (string) $get_value( $row, array( 'call_stack', 'stack_trace' ) );

	$time_float = is_numeric( $query_time ) ? (float) $query_time : null;
	if ( null !== $time_float ) {
		$total_time_ms += $time_float;
		$max_time_ms    = max( $max_time_ms, $time_float );
		$numeric_count++;
	}

	// 簡易 SQL 分類
	$sql_lower = strtolower( $query_text );
	$weight    = null !== $time_float ? $time_float : 0.0;
	if ( false !== strpos( $sql_lower, 'postmeta' ) || false !== strpos( $sql_lower, 'usermeta' ) || false !== strpos( $sql_lower, 'termmeta' ) ) {
		$distribution['postmeta']['time'] += $weight;
	} elseif ( false !== strpos( $sql_lower, 'posts' ) ) {
		$distribution['posts']['time'] += $weight;
	} elseif ( false !== strpos( $sql_lower, 'options' ) ) {
		$distribution['options']['time'] += $weight;
	} else {
		$distribution['other']['time'] += $weight;
	}

	$normalized_rows[] = array(
		'index'       => absint( $index ),
		'time_raw'    => $query_time,
		'time_float'  => $time_float,
		'query_text'  => $query_text,
		'request_uri' => $request_uri,
		'created_at'  => $created_at,
		'call_stack'  => $call_stack,
	);
}

$avg_time_ms = $numeric_count > 0 ? $total_time_ms / $numeric_count : 0.0;

// 找出佔比最高的分類以產生洞察文字
$top_category_label = '';
$top_category_time  = -1.0;
foreach ( $distribution as $item ) {
	if ( $item['time'] > $top_category_time ) {
		$top_category_time  = $item['time'];
		$top_category_label = $item['label'];
	}
}

$current_threshold  = LIAISIHM_DB::get_threshold();
$memory             = isset( $memory ) ? $memory : '—';
$db_time            = isset( $db_time ) ? $db_time : '—';
$plugins            = isset( $plugins ) ? $plugins : 0;
$wp_version_display = isset( $wp_version ) && '' !== (string) $wp_version ? (string) $wp_version : get_bloginfo( 'version' );
$liaisihm_rows      = isset( $liaisihm_rows ) && is_array( $liaisihm_rows ) ? $liaisihm_rows : array();
$query_count        = count( $liaisihm_rows );

// 取得目前啟用的外掛清單
if ( ! function_exists( 'get_plugin_data' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$active_plugin_files = (array) get_option( 'active_plugins', array() );
if ( is_multisite() ) {
	$network_plugins     = array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) );
	$active_plugin_files = array_unique( array_merge( $active_plugin_files, $network_plugins ) );
}
$active_plugin_names = array();
foreach ( $active_plugin_files as $plugin_file ) {
	$plugin_path = WP_PLUGIN_DIR . '/' . $plugin_file;
	if ( file_exists( $plugin_path ) ) {
		$plugin_data           = get_plugin_data( $plugin_path, false, false );
		$active_plugin_names[] = ! empty( $plugin_data['Name'] ) ? $plugin_data['Name'] : $plugin_file;
	} else {
		$active_plugin_names[] = $plugin_file;
	}
}
sort( $active_plugin_names, SORT_NATURAL | SORT_FLAG_CASE );

?>
<div class="wrap shm-new-ui">
	<header class="shm-page-header">
		<div>
			<p class="shm-eyebrow"><?php esc_html_e( 'SITE HEALTH MONITOR', 'liaison-site-health-monitor' ); ?></p>
			<h1><?php esc_html_e( 'Database Performance', 'liaison-site-health-monitor' ); ?></h1>
			<p class="shm-page-description"><?php esc_html_e( 'Understand database activity and track slow queries across your WordPress site.', 'liaison-site-health-monitor' ); ?></p>
		</div>
	
        <div class="shm-header-meta" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; width: 100%; box-sizing: border-box;">
            <span class="shm-version-badge" style="display: flex; align-items: center; justify-content: flex-start; gap: 6px; width: 100%; box-sizing: border-box;">
                <span class="shm-status-dot" aria-hidden="true"></span>
                <?php
                printf(
                    /* translators: %s: WordPress version number */
                    esc_html__( 'WordPress %s · Active', 'liaison-site-health-monitor' ),
                    esc_html( $wp_version_display )
                );
                ?>
            </span>

            <span class="shm-version-badge" style="display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; box-sizing: border-box;">
                <span class="shm-status-dot" aria-hidden="true"></span>
                <?php
                printf(
                    /* translators: %s: PHP memory usage */
                    esc_html__( 'PHP Memory %s MB', 'liaison-site-health-monitor' ),
                    esc_html( (string) $memory )
                );
                ?>
            </span>

            <span class="shm-version-badge" style="display: flex; align-items: center; justify-content: flex-end; gap: 6px; width: 100%; box-sizing: border-box;">
                <span class="shm-status-dot" aria-hidden="true"></span>
                <?php
                printf(
                    /* translators: %s: Active plugins count */
                    esc_html__( 'Active Plugins %s', 'liaison-site-health-monitor' ),
                    esc_html( number_format_i18n( (int) $plugins ) )
                );
                ?>
                <select id="shmActivePluginsSelect" class="shm-range-select" aria-label="<?php esc_attr_e( 'Active plugins list', 'liaison-site-health-monitor' ); ?>" style="min-height: 24px; line-height: 1.2; padding: 2px 24px 2px 8px; font-size: 12px; max-width: 180px;">
                    <option value="">
                        <?php esc_html_e( 'View plugins…', 'liaison-site-health-monitor' ); ?>
                    </option>
                    <?php foreach ( $active_plugin_names as $plugin_name ) : ?>
                        <option value="<?php echo esc_attr( $plugin_name ); ?>">
                            <?php echo esc_html( $plugin_name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </span>
        </div>
	</header>

	<div class="shm-preview-notice" role="status">
		<strong><?php esc_html_e( 'New UI preview', 'liaison-site-health-monitor' ); ?></strong>
		<span><?php esc_html_e( 'This interface is running alongside the legacy admin screen.', 'liaison-site-health-monitor' ); ?></span>
	</div>

	<section class="shm-metrics-grid" aria-label="<?php esc_attr_e( 'Database summary', 'liaison-site-health-monitor' ); ?>">
		<article class="shm-card shm-metric-card">
			<div class="shm-metric-head">
				<span class="shm-metric-label"><?php esc_html_e( 'Total DB Time', 'liaison-site-health-monitor' ); ?></span>
				<span class="shm-kpi-icon" aria-hidden="true"><span class="dashicons dashicons-clock"></span></span>
			</div>
			<strong class="shm-metric-value">
				<?php echo esc_html( number_format_i18n( $total_time_ms, 2 ) ); ?><small>ms</small>
			</strong>
			<span class="shm-metric-footnote"><?php esc_html_e( 'Cumulative time in current results', 'liaison-site-health-monitor' ); ?></span>
		</article>

		<article class="shm-card shm-metric-card">
			<div class="shm-metric-head">
				<span class="shm-metric-label"><?php esc_html_e( 'Slow Queries', 'liaison-site-health-monitor' ); ?></span>
				<span class="shm-kpi-icon amber" aria-hidden="true"><span class="dashicons dashicons-database"></span></span>
			</div>
			<strong class="shm-metric-value"><?php echo esc_html( number_format_i18n( $query_count ) ); ?></strong>
			<span class="shm-metric-footnote"><?php esc_html_e( 'Records returned by current query', 'liaison-site-health-monitor' ); ?></span>
		</article>

		<article class="shm-card shm-metric-card">
			<div class="shm-metric-head">
				<span class="shm-metric-label"><?php esc_html_e( 'Avg. Query Time', 'liaison-site-health-monitor' ); ?></span>
				<span class="shm-kpi-icon green" aria-hidden="true"><span class="dashicons dashicons-chart-line"></span></span>
			</div>
			<strong class="shm-metric-value">
				<?php echo esc_html( number_format_i18n( $avg_time_ms, 2 ) ); ?><small>ms</small>
			</strong>
			<span class="shm-metric-footnote"><?php esc_html_e( 'Average across numeric records', 'liaison-site-health-monitor' ); ?></span>
		</article>

		<article class="shm-card shm-metric-card">
			<div class="shm-metric-head">
				<span class="shm-metric-label"><?php esc_html_e( 'Max Query Time', 'liaison-site-health-monitor' ); ?></span>
				<span class="shm-kpi-icon red" aria-hidden="true"><span class="dashicons dashicons-warning"></span></span>
			</div>
			<strong class="shm-metric-value">
				<?php echo esc_html( number_format_i18n( $max_time_ms, 2 ) ); ?><small>ms</small>
			</strong>
			<span class="shm-metric-footnote"><?php esc_html_e( 'Slowest single query recorded', 'liaison-site-health-monitor' ); ?></span>
		</article>
	</section>

	<section class="shm-lower-grid">
		<div class="shm-card shm-panel">
			<div class="shm-panel-head">
				<div>
					<h2><?php esc_html_e( 'Slow Database Queries', 'liaison-site-health-monitor' ); ?></h2>
					<p class="shm-panel-desc"><?php esc_html_e( 'The latest slow-query records available to the plugin.', 'liaison-site-health-monitor' ); ?></p>
				</div>
				<div class="shm-panel-actions">
					<select id="shmThresholdSelect" class="shm-range-select" aria-label="<?php esc_attr_e( 'Filter by execution time threshold', 'liaison-site-health-monitor' ); ?>">
						<option value="0"><?php esc_html_e( 'All queries', 'liaison-site-health-monitor' ); ?></option>
						<option value="50"><?php esc_html_e( '≥ 50 ms', 'liaison-site-health-monitor' ); ?></option>
						<option value="100"><?php esc_html_e( '≥ 100 ms', 'liaison-site-health-monitor' ); ?></option>
						<option value="200"><?php esc_html_e( '≥ 200 ms', 'liaison-site-health-monitor' ); ?></option>
					</select>
					<span class="shm-count-badge" id="shmVisibleCount">
						<?php
						printf(
							/* translators: %s: number of records */
							esc_html__( '%s records', 'liaison-site-health-monitor' ),
							esc_html( number_format_i18n( $query_count ) )
						);
						?>
					</span>
				</div>
			</div>

			<?php if ( $normalized_rows ) : ?>
				<div class="shm-table-scroll">
					<table class="shm-query-table" id="shmQueryTable">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Execution Time', 'liaison-site-health-monitor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Status', 'liaison-site-health-monitor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Query', 'liaison-site-health-monitor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Request URI', 'liaison-site-health-monitor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Created At', 'liaison-site-health-monitor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Call Stack', 'liaison-site-health-monitor' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $normalized_rows as $row ) : ?>
							<?php
							$detail_id  = 'shm-call-stack-' . $row['index'];
							$time_float = $row['time_float'];
							$data_time  = null !== $time_float ? $time_float : 0;

							if ( null !== $time_float && $time_float >= 200 ) {
								$pill_class = 'high';
								$pill_label = __( 'Critical', 'liaison-site-health-monitor' );
							} elseif ( null !== $time_float && $time_float >= 100 ) {
								$pill_class = 'warn';
								$pill_label = __( 'Elevated', 'liaison-site-health-monitor' );
							} else {
								$pill_class = 'good';
								$pill_label = __( 'Normal', 'liaison-site-health-monitor' );
							}
							?>
							<tr data-time-ms="<?php echo esc_attr( (string) $data_time ); ?>">
								<td>
									<?php if ( null !== $time_float ) : ?>
										<strong><?php echo esc_html( number_format_i18n( $time_float, 2 ) ); ?> ms</strong>
									<?php else : ?>
										<?php echo esc_html( (string) $row['time_raw'] ); ?>
									<?php endif; ?>
								</td>
								<td>
									<span class="shm-pill <?php echo esc_attr( $pill_class ); ?>">
										<i class="dot" aria-hidden="true"></i><?php echo esc_html( $pill_label ); ?>
									</span>
								</td>
								<td class="shm-query-text" title="<?php echo esc_attr( $row['query_text'] ); ?>">
									<code><?php echo esc_html( wp_trim_words( $row['query_text'], 14, '…' ) ); ?></code>
								</td>
								<td class="shm-uri"><?php echo esc_html( $row['request_uri'] ); ?></td>
								<td><?php echo esc_html( $row['created_at'] ); ?></td>
								<td>
									<?php if ( '' !== $row['call_stack'] ) : ?>
										<button type="button" class="button button-small shm-toggle-stack" aria-expanded="false" aria-controls="<?php echo esc_attr( $detail_id ); ?>">
											<?php esc_html_e( 'View', 'liaison-site-health-monitor' ); ?>
										</button>
										<div id="<?php echo esc_attr( $detail_id ); ?>" class="shm-call-stack" hidden>
											<pre><?php echo esc_html( $row['call_stack'] ); ?></pre>
										</div>
									<?php else : ?>
										<span class="shm-muted">—</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						<tr id="shmFilterEmpty" class="shm-filter-empty" hidden>
							<td colspan="6">
								<?php esc_html_e( 'No queries match the selected threshold.', 'liaison-site-health-monitor' ); ?>
							</td>
						</tr>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<div class="shm-empty-state">
					<span class="dashicons dashicons-database" aria-hidden="true"></span>
					<h3><?php esc_html_e( 'No slow queries found', 'liaison-site-health-monitor' ); ?></h3>
					<p><?php esc_html_e( 'There are currently no slow-query records to display.', 'liaison-site-health-monitor' ); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<aside class="shm-card shm-panel" aria-label="<?php esc_attr_e( 'Query time distribution', 'liaison-site-health-monitor' ); ?>">
			<div class="shm-panel-head">
				<div>
					<h2><?php esc_html_e( 'Query Time Distribution', 'liaison-site-health-monitor' ); ?></h2>
					<p class="shm-panel-desc"><?php esc_html_e( 'Share of total database execution time.', 'liaison-site-health-monitor' ); ?></p>
				</div>
			</div>

			<div class="shm-bar-list">
				<?php foreach ( $distribution as $item ) : ?>
					<?php
					$percent = $total_time_ms > 0 ? round( ( $item['time'] / $total_time_ms ) * 100 ) : 0;
					?>
					<div>
						<div class="shm-bar-top">
							<span class="shm-bar-label"><?php echo esc_html( $item['label'] ); ?></span>
							<span class="shm-bar-value"><?php echo esc_html( $percent ); ?>%</span>
						</div>
						<div class="shm-track">
							<div class="shm-fill <?php echo esc_attr( $item['class'] ); ?>" style="width:<?php echo esc_attr( (string) $percent ); ?>%"></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="shm-insight">
				<div class="shm-insight-icon" aria-hidden="true"><span class="dashicons dashicons-lightbulb"></span></div>
				<div>
					<div class="shm-insight-title"><?php esc_html_e( 'Performance insight', 'liaison-site-health-monitor' ); ?></div>
					<div class="shm-insight-text">
						<?php if ( $total_time_ms > 0 && '' !== $top_category_label ) : ?>
							<?php
							printf(
								/* translators: %s: top query category label */
								esc_html__( '%s account for the largest share of database time. Review repeated lookups and consider object caching or indexing.', 'liaison-site-health-monitor' ),
								esc_html( $top_category_label )
							);
							?>
						<?php else : ?>
							<?php esc_html_e( 'No slow-query timing data yet. Insights will appear once queries are recorded.', 'liaison-site-health-monitor' ); ?>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</aside>
	</section>
</div>