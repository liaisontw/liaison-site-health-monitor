<?php
/**
 * Shared Host Health Watcher admin components.
 *
 * These renderers use the same shm-* markup contract as the standalone
 * HTML prototypes. Keep presentation in shm-components.css and behaviour
 * in shm-components.js.
 *
 * @package liaison_site_health_monitor
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'liaisihm_render_metric_card' ) ) {
	/**
	 * Render a dashboard metric card.
	 *
	 * @param array $args label, value, unit, icon (dashicons class or text), tone, footnote.
	 */
	function liaisihm_render_metric_card( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'label'    => '',
				'value'    => '',
				'unit'     => '',
				'icon'     => '',
				'tone'     => '',
				'footnote' => '',
			)
		);
		$is_dashicon = '' !== $args['icon'] && 0 === strpos( $args['icon'], 'dashicons-' );
		?>
		<article class="shm-card shm-metric-card" data-shm-component="metric-card">
			<div class="shm-metric-head">
				<span class="shm-metric-label"><?php echo esc_html( $args['label'] ); ?></span>
				<?php if ( '' !== $args['icon'] ) : ?>
					<span class="shm-kpi-icon <?php echo esc_attr( $args['tone'] ); ?>" aria-hidden="true">
						<?php if ( $is_dashicon ) : ?>
							<span class="dashicons <?php echo esc_attr( $args['icon'] ); ?>"></span>
						<?php else : ?>
							<?php echo esc_html( $args['icon'] ); ?>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</div>
			<strong class="shm-metric-value">
				<?php echo esc_html( $args['value'] ); ?>
				<?php if ( '' !== $args['unit'] ) : ?><small><?php echo esc_html( $args['unit'] ); ?></small><?php endif; ?>
			</strong>
			<?php if ( '' !== $args['footnote'] ) : ?>
				<span class="shm-metric-footnote"><?php echo esc_html( $args['footnote'] ); ?></span>
			<?php endif; ?>
		</article>
		<?php
	}
}

if ( ! function_exists( 'liaisihm_render_panel_heading' ) ) {
	/** Render a panel heading and optional description/actions. */
	function liaisihm_render_panel_heading( $title, $description = '', $actions = '' ) {
		?>
		<div class="shm-panel-head" data-shm-component="panel-heading">
			<div>
				<h2><?php echo esc_html( $title ); ?></h2>
				<?php if ( '' !== $description ) : ?>
					<p class="shm-panel-desc"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $actions ) : ?>
				<div class="shm-panel-actions"><?php echo wp_kses_post( $actions ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}
}

if ( ! function_exists( 'liaisihm_render_status_pill' ) ) {
	/** Render a status pill. Allowed tones: good, warn, high, critical, muted. */
	function liaisihm_render_status_pill( $label, $tone = 'muted' ) {
		$allowed = array( 'good', 'warn', 'high', 'critical', 'muted' );
		if ( ! in_array( $tone, $allowed, true ) ) {
			$tone = 'muted';
		}
		printf(
			'<span class="shm-pill %1$s"><i class="dot" aria-hidden="true"></i>%2$s</span>',
			esc_attr( $tone ),
			esc_html( $label )
		);
	}
}

if ( ! function_exists( 'liaisihm_render_empty_state' ) ) {
	/** Render a table empty state. */
	function liaisihm_render_empty_state( $message, $colspan ) {
		printf(
			'<tr class="shm-empty-state"><td colspan="%1$d">%2$s</td></tr>',
			absint( $colspan ),
			esc_html( $message )
		);
	}
}

if ( ! function_exists( 'liaisihm_render_call_stack' ) ) {
	/** Render an expandable call stack using the shared JS hook classes. */
	function liaisihm_render_call_stack( $call_stack, $detail_id = '' ) {
		if ( '' === trim( (string) $call_stack ) ) {
			echo '<span class="shm-muted">—</span>';
			return;
		}
		$aria_controls = '' !== $detail_id ? ' aria-controls="' . esc_attr( $detail_id ) . '"' : '';
		$id_attr       = '' !== $detail_id ? ' id="' . esc_attr( $detail_id ) . '"' : '';
		?>
		<div class="shm-stack-trace-container">
			<button type="button" class="button button-small shm-toggle-stack" aria-expanded="false"<?php echo $aria_controls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<span class="dashicons dashicons-editor-code" aria-hidden="true"></span>
				<?php esc_html_e( 'View', 'liaison-site-health-monitor' ); ?>
			</button>
			<div<?php echo $id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="shm-call-stack shm-stack-content" hidden>
				<pre><?php echo esc_html( $call_stack ); ?></pre>
			</div>
		</div>
		<?php
	}
}