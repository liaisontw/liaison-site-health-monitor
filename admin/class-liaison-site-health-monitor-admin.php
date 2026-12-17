
<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @link       https://github.com/liaisontw
 * @since      1.0.0
 *
 * @package    liaison_site_health_monitor
 * @subpackage liaison_site_health_monitor/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Load required classes.
 */
if ( ! class_exists( 'LIAISIHM_metrics' ) ) {
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-liaison-site-health-monitor-metrics.php';
}

if ( ! class_exists( 'LIAISIHM_DB' ) ) {
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-liaison-site-health-monitor-db.php';
}

if ( ! class_exists( 'LIAISIHM_Query_Profiler' ) ) {
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-liaison-site-health-monitor-query-profiler.php';
}

if ( ! class_exists( 'LIAISIHM_Audit' ) ) {
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-liaison-site-health-monitor-audit.php';
}


class LIAISIHM_Admin {

    /**
     * Plugin name.
     *
     * @var string
     */
    private $plugin_name;

    /**
     * Plugin version.
     *
     * @var string
     */
    private $version;

    /**
     * Admin page hook suffix.
     *
     * @var string
     */
    private $page_hook = '';

    /**
     * Initialize the class.
     *
     * @param string $plugin_name Plugin name.
     * @param string $version     Plugin version.
     */
    public function __construct( $plugin_name, $version ) {

        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        add_action(
            'admin_menu',
            array( $this, 'init_query_profiler' )
        );

        add_action(
            'admin_menu',
            array( $this, 'admin_menu' )
        );
    }

    /**
     * Initialize query profiler.
     *
     * @return void
     */
    public function init_query_profiler() {
        LIAISIHM_Query_Profiler::init();
    }

    /**
     * Get current admin UI version.
     *
     * Supported values: legacy, new.
     *
     * @return string
     */
    private function get_admin_ui() {

        $ui = defined( 'LIAISIHM_USE_NEW_UI' ) && LIAISIHM_USE_NEW_UI
            ? 'new'
            : 'legacy';

        //$ui = 'legacy';

        return apply_filters( 'liaisihm_admin_ui', $ui );
    }

    /**
     * Check whether the current page belongs to this plugin.
     *
     * @param string $hook Current admin page hook.
     * @return bool
     */
    private function is_plugin_admin_page( $hook = '' ) {

        if ( empty( $hook ) ) {
            return false;
        }

        return $hook === $this->page_hook;
    }

    /**
     * Register admin stylesheets.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_styles( $hook = '' ) {

        if ( ! $this->is_plugin_admin_page( $hook ) ) {
            return;
        }

        $ui = $this->get_admin_ui();

        if ( 'new' === $ui ) {

            $relative_path = 'css/new/liaison-site-health-monitor-admin.css';

        } else {

            $relative_path = 'css/liaison-site-health-monitor-admin.css';
        }

        $this->enqueue_admin_asset(
            $this->plugin_name,
            $relative_path,
            'style'
        );
    }

    /**
     * Register admin JavaScript.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_scripts( $hook = '' ) {

        if ( ! $this->is_plugin_admin_page( $hook ) ) {
            return;
        }

        $ui = $this->get_admin_ui();

        if ( 'new' === $ui ) {

            $relative_path = 'js/new/liaison-site-health-monitor-admin.js';

        } else {

            $relative_path = 'js/liaison-site-health-monitor-admin.js';
        }

        $this->enqueue_admin_asset(
            $this->plugin_name,
            $relative_path,
            'script'
        );
    }

    /**
     * Enqueue an admin asset with automatic file versioning.
     *
     * @param string $handle        Asset handle.
     * @param string $relative_path Relative asset path.
     * @param string $type          Asset type: style or script.
     * @return void
     */
    private function enqueue_admin_asset( $handle, $relative_path, $type ) {

        $file_path = plugin_dir_path( __FILE__ ) . $relative_path;
        $file_url  = plugin_dir_url( __FILE__ ) . $relative_path;

        if ( ! file_exists( $file_path ) ) {
            return;
        }

        $asset_version = filemtime( $file_path );

        if ( 'style' === $type ) {

            wp_enqueue_style(
                $handle,
                $file_url,
                array(),
                $asset_version,
                'all'
            );

        } elseif ( 'script' === $type ) {

            wp_enqueue_script(
                $handle,
                $file_url,
                array( 'jquery' ),
                $asset_version,
                true
            );
        }
    }

    /**
     * Register plugin admin menu.
     *
     * @return void
     */
    public function admin_menu() {

        $this->page_hook = add_menu_page(
            'Site Health Monitor',
            'Site Health Monitor',
            'manage_options',
            'site-health-monitor',
            array( $this, 'render_page_tabs' ),
            'dashicons-heart',
            60
        );
    }

    /**
     * Render admin page.
     *
     * @return void
     */
    public function render_page_tabs() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'liaison-site-health-monitor' ) );
        }

        // Shared data for both UI versions.
        $wp_version    = get_bloginfo( 'version' );
        $liaisihm_rows = LIAISIHM_DB::get_top_slow_queries();

        $memory    = LIAISIHM_metrics::shm_get_memory_usage();
        $db_time   = LIAISIHM_metrics::shm_get_db_query_time();
        $plugins   = LIAISIHM_metrics::shm_get_active_plugins_count();
        $rest_time = LIAISIHM_metrics::shm_get_rest_response_time();

        // Select UI template.
        $ui = $this->get_admin_ui();

        // if ( 'new' === $ui ) {
        //     wp_die( 'NEW UI SELECTED' );
        // } else {
        //     wp_die( 'LEGACY UI SELECTED' );
        // }
        
        if ( 'new' === $ui ) {

            $view = 'partials/new/liaison-site-health-monitor-admin-display.php';

        } else {

            $view = 'partials/liaison-site-health-monitor-admin-display.php';
        }

        $view_path = trailingslashit( dirname( __FILE__ ) ) . $view;

        if ( file_exists( $view_path ) ) {
            require $view_path;
        } else {
            wp_die(
                esc_html__( 'Admin view file not found.', 'liaison-site-health-monitor' )
            );
        }
    }

    /**
     * Legacy settings page callback.
     *
     * @return void
     */
    public function liaison_site_health_monitor_menu_options() {
        // Reserved for backward compatibility.
    }
}
