<?php
/**
 * New Site Health Monitor admin view.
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

$query_count = count( $liaisihm_rows );

$get_value = static function( $item, $keys, $default = '' ) {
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
?>
<div class="wrap shm-new-ui">
    <header class="shm-page-header">
        <div>
            <p class="shm-eyebrow"><?php esc_html_e( 'SITE HEALTH MONITOR', 'liaison-site-health-monitor' ); ?></p>
            <h1><?php esc_html_e( 'System Overview', 'liaison-site-health-monitor' ); ?></h1>
            <p class="shm-page-description"><?php esc_html_e( 'A quick overview of your WordPress site health and database activity.', 'liaison-site-health-monitor' ); ?></p>
        </div>
        <span class="shm-version-badge">
            <?php
            printf(
                esc_html__( 'WordPress %s', 'liaison-site-health-monitor' ),
                esc_html( isset( $wp_version ) ? $wp_version : get_bloginfo( 'version' ) )
            );
            ?>
        </span>
    </header>

    <div class="shm-preview-notice" role="status">
        <strong><?php esc_html_e( 'New UI preview', 'liaison-site-health-monitor' ); ?></strong>
        <span><?php esc_html_e( 'This interface is running alongside the legacy admin screen.', 'liaison-site-health-monitor' ); ?></span>
    </div>

    <section class="shm-metrics-grid" aria-label="<?php esc_attr_e( 'System summary', 'liaison-site-health-monitor' ); ?>">
        <article class="shm-card shm-metric-card">
            <span class="shm-metric-label"><?php esc_html_e( 'WordPress Version', 'liaison-site-health-monitor' ); ?></span>
            <strong class="shm-metric-value"><?php echo esc_html( isset( $wp_version ) ? $wp_version : get_bloginfo( 'version' ) ); ?></strong>
            <span class="shm-metric-footnote"><?php esc_html_e( 'Current installation', 'liaison-site-health-monitor' ); ?></span>
        </article>
        <article class="shm-card shm-metric-card">
            <span class="shm-metric-label"><?php esc_html_e( 'Slow Query Records', 'liaison-site-health-monitor' ); ?></span>
            <strong class="shm-metric-value"><?php echo esc_html( number_format_i18n( $query_count ) ); ?></strong>
            <span class="shm-metric-footnote"><?php esc_html_e( 'Records returned by the current query', 'liaison-site-health-monitor' ); ?></span>
        </article>
        <article class="shm-card shm-metric-card">
            <span class="shm-metric-label"><?php esc_html_e( 'Monitoring', 'liaison-site-health-monitor' ); ?></span>
            <strong class="shm-metric-value shm-status-value"><span class="shm-status-dot" aria-hidden="true"></span><?php esc_html_e( 'Active', 'liaison-site-health-monitor' ); ?></strong>
            <span class="shm-metric-footnote"><?php esc_html_e( 'Plugin admin page loaded', 'liaison-site-health-monitor' ); ?></span>
        </article>
        <article class="shm-card shm-metric-card">
            <span class="shm-metric-label"><?php esc_html_e( 'Interface', 'liaison-site-health-monitor' ); ?></span>
            <strong class="shm-metric-value"><?php esc_html_e( 'New UI', 'liaison-site-health-monitor' ); ?></strong>
            <span class="shm-metric-footnote"><?php esc_html_e( 'Preview mode', 'liaison-site-health-monitor' ); ?></span>
        </article>
    </section>

    <section class="shm-section">
        <div class="shm-section-heading">
            <div>
                <h2><?php esc_html_e( 'Slow Database Queries', 'liaison-site-health-monitor' ); ?></h2>
                <p><?php esc_html_e( 'The latest slow-query records available to the plugin.', 'liaison-site-health-monitor' ); ?></p>
            </div>
            <span class="shm-count-badge"><?php echo esc_html( number_format_i18n( $query_count ) ); ?> <?php esc_html_e( 'records', 'liaison-site-health-monitor' ); ?></span>
        </div>

        <div class="shm-card shm-table-card">
            <?php if ( $liaisihm_rows ) : ?>
                <div class="shm-table-scroll">
                    <table class="widefat striped shm-query-table">
                        <thead>
                            <tr>
                                <th scope="col"><?php esc_html_e( 'Execution Time', 'liaison-site-health-monitor' ); ?></th>
                                <th scope="col"><?php esc_html_e( 'Query', 'liaison-site-health-monitor' ); ?></th>
                                <th scope="col"><?php esc_html_e( 'Request URI', 'liaison-site-health-monitor' ); ?></th>
                                <th scope="col"><?php esc_html_e( 'Created At', 'liaison-site-health-monitor' ); ?></th>
                                <th scope="col"><?php esc_html_e( 'Call Stack', 'liaison-site-health-monitor' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ( $liaisihm_rows as $index => $row ) : ?>
                            <?php
                            $query_time = $get_value( $row, array( 'total_time_ms', 'query_time', 'time', 'execution_time' ) );
                            $query_text = $get_value( $row, array( 'query_text', 'query', 'sql' ) );
                            $request_uri = $get_value( $row, array( 'request_uri', 'uri' ) );
                            $created_at = $get_value( $row, array( 'created_at', 'created', 'date' ) );
                            $call_stack = $get_value( $row, array( 'call_stack', 'stack_trace' ) );
                            $detail_id = 'shm-call-stack-' . absint( $index );
                            ?>
                            <tr>
                                <td>
                                    <?php if ( is_numeric( $query_time ) ) : ?>
                                        <strong><?php echo esc_html( number_format_i18n( (float) $query_time, 2 ) ); ?> ms</strong>
                                    <?php else : ?>
                                        <?php echo esc_html( $query_time ); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="shm-query-text"><code><?php echo esc_html( wp_trim_words( (string) $query_text, 18, '…' ) ); ?></code></td>
                                <td class="shm-uri"><?php echo esc_html( $request_uri ); ?></td>
                                <td><?php echo esc_html( $created_at ); ?></td>
                                <td>
                                    <?php if ( '' !== (string) $call_stack ) : ?>
                                        <button type="button" class="button button-small shm-toggle-stack" aria-expanded="false" aria-controls="<?php echo esc_attr( $detail_id ); ?>"><?php esc_html_e( 'View', 'liaison-site-health-monitor' ); ?></button>
                                        <div id="<?php echo esc_attr( $detail_id ); ?>" class="shm-call-stack" hidden><pre><?php echo esc_html( $call_stack ); ?></pre></div>
                                    <?php else : ?>
                                        <span class="shm-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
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
    </section>
</div>
