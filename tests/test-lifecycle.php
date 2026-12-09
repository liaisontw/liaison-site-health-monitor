
<?php

/**
 * Class LIAISIHM_Lifecycle_Test
 *
 * @package Liaison_Site_Health_Monitor
 */

require_once dirname( __DIR__ ) . '/includes/class-liaison-site-health-monitor-activator.php';
require_once dirname( __DIR__ ) . '/includes/class-liaison-site-health-monitor-deactivator.php';

class LIAISIHM_Lifecycle_Test extends WP_UnitTestCase {

    /**
     * Save the original state of an option.
     *
     * @param string $option_name Option name.
     * @return array
     */
    private function get_option_snapshot( $option_name ) {
        global $wpdb;

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name = %s",
                $option_name
            )
        );

        return [
            'exists' => $exists === $option_name,
            'value'  => get_option( $option_name ),
        ];
    }

    /**
     * Restore an option to its original state.
     *
     * @param string $option_name Option name.
     * @param array  $snapshot    Original option state.
     */
    private function restore_option( $option_name, $snapshot ) {
        if ( $snapshot['exists'] ) {
            update_option( $option_name, $snapshot['value'] );
        } else {
            delete_option( $option_name );
        }
    }

    /**
     * Insert a test query log.
     *
     * @return string Query hash.
     */
    private function insert_test_query() {
        global $wpdb;

        $table = LIAISIHM_DB::table_name();
        $hash  = md5( wp_generate_uuid4() );

        $result = $wpdb->insert(
            $table,
            [
                'query_hash'    => $hash,
                'query_text'    => 'SELECT * FROM wp_options',
                'total_time_ms' => 25.5,
                'created_at'    => current_time( 'mysql', true ),
            ],
            [
                '%s',
                '%s',
                '%f',
                '%s',
            ]
        );

        $this->assertNotFalse( $result );

        return $hash;
    }

    /**
     * Test activation creates the required database table.
     */
    public function test_activation_creates_database_table() {
        global $wpdb;

        LIAISIHM_Activator::activate();

        $table = LIAISIHM_DB::table_name();

        $found = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $wpdb->esc_like( $table )
            )
        );

        $this->assertSame( $table, $found );
    }

    /**
     * Test activation initializes default options.
     */
    public function test_activation_initializes_options() {
        $active_snapshot = $this->get_option_snapshot(
            'liaisihm_active'
        );

        $threshold_snapshot = $this->get_option_snapshot(
            'liaisihm_slow_query_threshold'
        );

        try {
            delete_option( 'liaisihm_active' );
            delete_option( 'liaisihm_slow_query_threshold' );

            LIAISIHM_Activator::activate();

            $this->assertSame(
                'yes',
                get_option( 'liaisihm_active' )
            );

            $this->assertEquals(
                50,
                get_option( 'liaisihm_slow_query_threshold' )
            );

        } finally {
            $this->restore_option(
                'liaisihm_active',
                $active_snapshot
            );

            $this->restore_option(
                'liaisihm_slow_query_threshold',
                $threshold_snapshot
            );
        }
    }

    /**
     * Test repeated activation preserves existing options and data.
     */
    public function test_repeated_activation_preserves_existing_data() {
        global $wpdb;

        LIAISIHM_Activator::activate();

        $active_snapshot = $this->get_option_snapshot(
            'liaisihm_active'
        );

        $threshold_snapshot = $this->get_option_snapshot(
            'liaisihm_slow_query_threshold'
        );

        try {
            $hash = $this->insert_test_query();

            update_option( 'liaisihm_active', 'custom_value' );
            update_option( 'liaisihm_slow_query_threshold', 120 );

            // Run activation repeatedly.
            LIAISIHM_Activator::activate();
            LIAISIHM_Activator::activate();

            $this->assertSame(
                'custom_value',
                get_option( 'liaisihm_active' )
            );

            $this->assertEquals(
                120,
                get_option( 'liaisihm_slow_query_threshold' )
            );

            $count = $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM ' . LIAISIHM_DB::table_name() . ' WHERE query_hash = %s',
                    $hash
                )
            );

            $this->assertSame( 1, (int) $count );

        } finally {
            $this->restore_option(
                'liaisihm_active',
                $active_snapshot
            );

            $this->restore_option(
                'liaisihm_slow_query_threshold',
                $threshold_snapshot
            );
        }
    }

    /**
     * Test deactivation preserves existing data and options.
     */
    public function test_deactivation_preserves_existing_data() {
        global $wpdb;

        LIAISIHM_Activator::activate();

        $active_snapshot = $this->get_option_snapshot(
            'liaisihm_active'
        );

        $threshold_snapshot = $this->get_option_snapshot(
            'liaisihm_slow_query_threshold'
        );

        try {
            $hash = $this->insert_test_query();

            update_option( 'liaisihm_active', 'yes' );
            update_option( 'liaisihm_slow_query_threshold', 75 );

            LIAISIHM_Deactivator::deactivate();

            $count = $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM ' . LIAISIHM_DB::table_name() . ' WHERE query_hash = %s',
                    $hash
                )
            );

            $this->assertSame( 1, (int) $count );

            $this->assertSame(
                'yes',
                get_option( 'liaisihm_active' )
            );

            $this->assertEquals(
                75,
                get_option( 'liaisihm_slow_query_threshold' )
            );

        } finally {
            $this->restore_option(
                'liaisihm_active',
                $active_snapshot
            );

            $this->restore_option(
                'liaisihm_slow_query_threshold',
                $threshold_snapshot
            );
        }
    }
}
