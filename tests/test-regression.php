<?php
/**
 * Regression tests.
 *
 * @package Liaison_Site_Health_Monitor
 */

class LIAISIHM_Regression_Test extends WP_UnitTestCase {

    private $original_rows = [];

    public function setUp(): void {
        parent::setUp();

        global $wpdb;

        $table = LIAISIHM_DB::table_name();

        // Preserve existing rows so this test class does not
        // destroy data created by other test classes.
        $this->original_rows = $wpdb->get_results(
            "SELECT * FROM {$table}",
            ARRAY_A
        );

        $wpdb->query( "DELETE FROM {$table}" );

        wp_cache_flush();
    }

    public function tearDown(): void {
        global $wpdb;

        $table = LIAISIHM_DB::table_name();

        $wpdb->query( "DELETE FROM {$table}" );

        foreach ( $this->original_rows as $row ) {
            $wpdb->insert( $table, $row );
        }

        wp_cache_flush();

        parent::tearDown();
    }

    /**
     * Insert a minimal query record.
     *
     * @param array $overrides Optional values.
     * @return array
     */
    private function insert_query_record( $overrides = [] ) {
        global $wpdb;

        $table = LIAISIHM_DB::table_name();

        $row = array_merge(
            [
                'query_hash'    => md5( wp_generate_uuid4() ),
                'query_text'    => 'SELECT * FROM wp_options',
                'total_time_ms' => 35.5,
                'created_at'    => current_time( 'mysql', true ),
            ],
            $overrides
        );

        $result = $wpdb->insert( $table, $row );

        $this->assertSame( 1, $result );

        wp_cache_flush();

        return $row;
    }

    /**
     * Verify that the current database schema contains
     * the required columns.
     */
    public function test_existing_database_schema() {
        global $wpdb;

        $table = LIAISIHM_DB::table_name();

        $columns = $wpdb->get_col(
            "SHOW COLUMNS FROM {$table}",
            0
        );

        $required_columns = [
            'id',
            'query_hash',
            'query_text',
            'total_time_ms',
            'created_at',
        ];

        foreach ( $required_columns as $column ) {
            $this->assertContains( $column, $columns );
        }
    }

    /**
     * Existing query records should remain readable.
     */
    public function test_existing_query_records() {
        $row = $this->insert_query_record(
            [
                'query_text'    => 'SELECT * FROM wp_posts',
                'total_time_ms' => 85.5,
                'request_uri'   => '/wp-admin/',
                'normalized'    => 'SELECT * FROM wp_posts',
                'has_index'     => 1,
                'call_stack'    => 'main() -> require()',
            ]
        );

        $results = LIAISIHM_DB::get_top_slow_queries( 10 );

        $this->assertCount( 1, $results );

        $this->assertSame(
            $row['query_text'],
            $results[0]->query_text
        );

        $this->assertEquals(
            $row['total_time_ms'],
            (float) $results[0]->total_time_ms
        );

        $this->assertSame(
            $row['request_uri'],
            $results[0]->request_uri
        );
    }

    /**
     * Missing optional fields should not cause query errors.
     */
    public function test_missing_optional_fields() {
        $this->insert_query_record();

        $results = LIAISIHM_DB::get_top_slow_queries( 10 );

        $this->assertCount( 1, $results );

        $this->assertNull( $results[0]->call_stack );
        $this->assertNull( $results[0]->request_uri );
        $this->assertNull( $results[0]->normalized );
        $this->assertNull( $results[0]->has_index );
    }

    /**
     * An empty database should return an empty result.
     */
    public function test_empty_database() {
        $results = LIAISIHM_DB::get_top_slow_queries( 10 );

        $this->assertIsArray( $results );
        $this->assertCount( 0, $results );
    }
}
