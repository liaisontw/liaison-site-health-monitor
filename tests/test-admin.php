<?php
/**
 * 功能	                目前狀態
 * Admin capability	    add_menu_page() 使用 manage_options
 * Save threshold	    在 admin partial 中處理 POST 和 nonce
 * Invalid threshold	目前只使用 floatval()，沒有範圍驗證
 * Default threshold	DB class 預設為 50
 * List table           pagination / sorting	目前沒有使用 WP_List_Table
 * Empty list	        已有空資料提示
 * CSV export	        目前沒有 CSV export 功能
 */


/**
 * Admin tests.
 *
 * @package Liaison_Site_Health_Monitor
 */

class LIAISIHM_Admin_Test extends WP_UnitTestCase {

    private function get_option_snapshot( $name ) {
        global $wpdb;

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name = %s",
                $name
            )
        );

        return [
            'exists' => $exists === $name,
            'value'  => get_option( $name ),
        ];
    }

    private function restore_option( $name, $snapshot ) {
        if ( $snapshot['exists'] ) {
            update_option( $name, $snapshot['value'] );
        } else {
            delete_option( $name );
        }
    }

    /**
     * Render the existing admin dashboard partial.
     *
     * @param array $rows Query rows.
     * @return string
     */
    private function render_admin_partial( $rows = [] ) {
        $memory        = 32.5;
        $db_time       = 10.0;
        $plugins       = 2;
        $wp_version    = get_bloginfo( 'version' );
        $liaisihm_rows = $rows;

        ob_start();

        require dirname( __DIR__ )
            . '/admin/partials/liaison-site-health-monitor-admin-display.php';

        return ob_get_clean();
    }

    /**
     * Only users with manage_options should see the admin menu.
     */
    public function test_admin_menu_requires_manage_options() {
        global $menu;

        $original_menu = $menu;
        $user_id       = self::factory()->user->create(
            [ 'role' => 'subscriber' ]
        );

        wp_set_current_user( $user_id );

        $admin = new LIAISIHM_Admin(
            'liaison-site-health-monitor',
            '1.0.0'
        );

        $admin->admin_menu();

        $capability = null;

        foreach ( (array) $menu as $item ) {
            if (
                isset( $item[2] ) &&
                'site-health-monitor' === $item[2]
            ) {
                $capability = $item[1];
                break;
            }
        }

        $this->assertSame( 'manage_options', $capability );
        $this->assertFalse( current_user_can( 'manage_options' ) );

        $menu = $original_menu;
        wp_set_current_user( 0 );
    }

    /**
     * Save a valid threshold through the existing admin form.
     */
    public function test_save_threshold() {
        $snapshot = $this->get_option_snapshot(
            'liaisihm_slow_query_threshold'
        );

        $original_post    = $_POST;
        $original_request = $_REQUEST;

        try {
            $_POST = [
                'liaisihm_save_settings' => 'Save Settings',
                'liaisihm_nonce'         => wp_create_nonce(
                    'liaisihm_settings_action'
                ),
                'threshold'              => '120',
            ];

            $_REQUEST = $_POST;

            $this->render_admin_partial();

            $this->assertSame(
                120.0,
                LIAISIHM_DB::get_threshold()
            );

        } finally {
            $_POST    = $original_post;
            $_REQUEST = $original_request;

            $this->restore_option(
                'liaisihm_slow_query_threshold',
                $snapshot
            );
        }
    }

    /**
     * Default threshold should be 50 when no option exists.
     */
    public function test_default_threshold() {
        $snapshot = $this->get_option_snapshot(
            'liaisihm_slow_query_threshold'
        );

        try {
            delete_option( 'liaisihm_slow_query_threshold' );

            $this->assertSame(
                50.0,
                LIAISIHM_DB::get_threshold()
            );

        } finally {
            $this->restore_option(
                'liaisihm_slow_query_threshold',
                $snapshot
            );
        }
    }

    /**
     * Dashboard should display the empty query state.
     */
    public function test_empty_list_displays_empty_state() {
        $html = $this->render_admin_partial( [] );

        $this->assertStringContainsString(
            'No slow queries detected yet.',
            $html
        );
    }
}
