
<?php
/**
 * Database integrity tests.
 *
 * @package Liaison_Site_Health_Monitor
 */

class LIAISIHM_DB_Integrity_Test extends WP_UnitTestCase {

    private $table_name;

    public function setUp(): void {
        parent::setUp();

        global $wpdb;

        $this->table_name = LIAISIHM_DB::table_name();

        wp_cache_flush();

        LIAISIHM_DB::install();

        // Isolate each test.
        $wpdb->query( "TRUNCATE TABLE {$this->table_name}" );
    }

    public function tearDown(): void {
        global $wpdb;

        $wpdb->query( "TRUNCATE TABLE {$this->table_name}" );

        wp_cache_flush();

        parent::tearDown();
    }

    /**
     * Generate a valid query record.
     */
    private function get_valid_row( $overrides = [] ) {

        $row = [
            'query_hash'    => md5( uniqid( '', true ) ),
            'query_text'    => 'SELECT * FROM wp_posts',
            'total_time_ms' => 100.50,
            'call_stack'    => 'main() -> require()',
            'request_uri'   => '/wp-admin/',
            'created_at'    => current_time( 'mysql' ),
            'normalized'    => 'SELECT * FROM wp_posts',
            'has_index'     => 1,
        ];

        return array_merge( $row, $overrides );
    }

    /**
     * Get total record count.
     */
    private function get_record_count() {
        global $wpdb;

        return (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->table_name}"
        );
    }

    /**
     * DB-01: Insert valid query.
     */
    public function test_insert_valid_query() {

        $row = $this->get_valid_row();

        LIAISIHM_DB::insert( $row );

        $this->assertSame( 1, $this->get_record_count() );
    }

    /**
     * DB-02: Reject invalid data.
     */
    public function test_insert_invalid_data() {

        $row = $this->get_valid_row();

        unset( $row['query_hash'] );

        LIAISIHM_DB::insert( $row );

        $this->assertSame( 0, $this->get_record_count() );
    }

    /**
     * DB-03: Retrieve inserted record.
     */
    public function test_retrieve_inserted_record() {

        global $wpdb;

        $row = $this->get_valid_row();

        LIAISIHM_DB::insert( $row );

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE query_hash = %s",
                $row['query_hash']
            )
        );

        $this->assertNotNull( $result );
        $this->assertSame( $row['query_hash'], $result->query_hash );
        $this->assertSame( $row['query_text'], $result->query_text );
    }

    /**
     * DB-04: Retrieve empty result.
     */
    public function test_retrieve_empty_result() {

        global $wpdb;

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE id = %d",
                999999
            )
        );

        $this->assertNull( $result );
    }

    /**
     * DB-05: Delete old records.
     */
    public function test_cleanup_removes_old_records() {

        global $wpdb;

        $old_row = $this->get_valid_row([
            'query_text' => 'OLD QUERY',
            'created_at' => gmdate(
                'Y-m-d H:i:s',
                time() - 10 * DAY_IN_SECONDS
            ),
        ]);

        $recent_row = $this->get_valid_row([
            'query_text' => 'RECENT QUERY',
            'created_at' => current_time( 'mysql' ),
        ]);

        LIAISIHM_DB::insert( $old_row );
        LIAISIHM_DB::insert( $recent_row );

        LIAISIHM_DB::cleanup( 7 );

        $this->assertSame( 1, $this->get_record_count() );

        $remaining = $wpdb->get_var(
            "SELECT query_text FROM {$this->table_name}"
        );

        $this->assertSame( 'RECENT QUERY', $remaining );
    }

    /**
     * DB-06: Delete all records.
     *
     * Test cleanup through direct SQL because the DB class
     * currently has no delete-all method.
     */
    public function test_delete_all_records() {

        global $wpdb;

        LIAISIHM_DB::insert( $this->get_valid_row() );
        LIAISIHM_DB::insert( $this->get_valid_row() );

        $wpdb->query( "TRUNCATE TABLE {$this->table_name}" );

        $this->assertSame( 0, $this->get_record_count() );
    }

    /**
     * DB-07: Query pagination.
     *
     * The current DB class has no pagination API.
     * Verify the database supports LIMIT and OFFSET.
     */
    public function test_query_pagination() {

        global $wpdb;

        for ( $i = 1; $i <= 25; $i++ ) {
            LIAISIHM_DB::insert(
                $this->get_valid_row([
                    'query_text'    => "QUERY {$i}",
                    'total_time_ms' => (float) $i,
                ])
            );
        }

        $results = $wpdb->get_results(
            "SELECT * FROM {$this->table_name}
             ORDER BY id ASC
             LIMIT 10 OFFSET 10"
        );

        $this->assertCount( 10, $results );
        $this->assertSame( 'QUERY 11', $results[0]->query_text );
    }

    /**
     * DB-08: Query ordering.
     */
    public function test_query_ordering() {

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'query_text'    => 'SLOW QUERY',
                'total_time_ms' => 300.0,
            ])
        );

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'query_text'    => 'FAST QUERY',
                'total_time_ms' => 10.0,
            ])
        );

        wp_cache_flush();

        $results = LIAISIHM_DB::get_top_slow_queries( 10 );

        $this->assertSame( 'SLOW QUERY', $results[0]->query_text );
        $this->assertSame( 'FAST QUERY', $results[1]->query_text );
    }

    /**
     * DB-09: Duplicate query hash.
     *
     * query_hash is not UNIQUE in the current schema.
     */
    public function test_duplicate_query_hash() {

        $hash = md5( 'SELECT * FROM wp_posts' );

        $row = $this->get_valid_row([
            'query_hash' => $hash,
        ]);

        LIAISIHM_DB::insert( $row );
        LIAISIHM_DB::insert( $row );

        $this->assertSame( 2, $this->get_record_count() );
    }

    /**
     * DB-11: SQL Injection protection.
     */
    public function test_sql_injection_is_stored_as_data() {

        global $wpdb;

        $malicious_query = "SELECT * FROM wp_posts'; DROP TABLE wp_posts; --";

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'query_text' => $malicious_query,
            ])
        );

        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT query_text FROM {$this->table_name}
                 WHERE query_text = %s",
                $malicious_query
            )
        );

        $this->assertSame( $malicious_query, $result );

        $this->assertNotNull(
            $wpdb->get_var(
                $wpdb->prepare(
                    'SHOW TABLES LIKE %s',
                    $wpdb->posts
                )
            )
        );
    }

    /**
     * DB-12: Special characters and Unicode.
     */
    public function test_special_characters_and_unicode() {

        global $wpdb;

        $query = "SELECT * FROM posts WHERE title = '測試' AND name = \"John\"";

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'query_text' => $query,
            ])
        );

        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT query_text FROM {$this->table_name}
                 WHERE query_hash = %s",
                md5( uniqid( '', true ) )
            )
        );

        // Retrieve by the actual inserted query.
        $result = $wpdb->get_var(
            "SELECT query_text FROM {$this->table_name} LIMIT 1"
        );

        $this->assertSame( $query, $result );
    }

    /**
     * DB-13: Long query text.
     */
    public function test_long_query_text() {

        global $wpdb;

        $query = str_repeat( 'SELECT * FROM wp_posts; ', 1000 );

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'query_text' => $query,
            ])
        );

        $result = $wpdb->get_var(
            "SELECT query_text FROM {$this->table_name} LIMIT 1"
        );

        $this->assertSame( $query, $result );
    }

    /**
     * DB-14: NULL optional fields.
     */
    public function test_null_optional_fields() {

        global $wpdb;

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'call_stack'  => null,
                'request_uri' => null,
                'normalized'  => null,
                'has_index'   => null,
            ])
        );

        $result = $wpdb->get_row(
            "SELECT * FROM {$this->table_name} LIMIT 1"
        );

        $this->assertNotNull( $result );
        $this->assertNull( $result->call_stack );
    }

    /**
     * DB-15: Empty string.
     */
    public function test_empty_string_values() {

        global $wpdb;

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'call_stack'  => '',
                'request_uri' => '',
                'normalized'  => '',
            ])
        );

        $result = $wpdb->get_row(
            "SELECT * FROM {$this->table_name} LIMIT 1"
        );

        $this->assertNotNull( $result );
        $this->assertSame( '', $result->call_stack );
    }

    /**
     * DB-16: Zero execution time.
     */
    public function test_zero_execution_time() {

        global $wpdb;

        LIAISIHM_DB::insert(
            $this->get_valid_row([
                'total_time_ms' => 0,
            ])
        );

        $result = $wpdb->get_var(
            "SELECT total_time_ms FROM {$this->table_name} LIMIT 1"
        );

        $this->assertSame( 0.0, (float) $result );
    }

    /**
     * DB-17: Large dataset.
     */
    public function test_large_dataset() {

        for ( $i = 0; $i < 1000; $i++ ) {
            LIAISIHM_DB::insert(
                $this->get_valid_row([
                    'query_text'    => "QUERY {$i}",
                    'total_time_ms' => (float) $i,
                ])
            );
        }

        $this->assertSame( 1000, $this->get_record_count() );
    }

    /**
     * DB-18: Cache should respect different LIMIT values.
     *
     * This test exposes the current cache-key issue.
     */
    public function test_top_slow_queries_cache_respects_limit() {

        for ( $i = 1; $i <= 5; $i++ ) {
            LIAISIHM_DB::insert(
                $this->get_valid_row([
                    'query_text'    => "QUERY {$i}",
                    'total_time_ms' => (float) $i,
                ])
            );
        }

        wp_cache_flush();

        LIAISIHM_DB::get_top_slow_queries( 5 );

        $results = LIAISIHM_DB::get_top_slow_queries( 2 );

        $this->assertCount( 2, $results );
    }

    public function test_top_slow_queries_cache_respects_increased_limit() {

        for ( $i = 1; $i <= 5; $i++ ) {
            LIAISIHM_DB::insert(
                $this->get_valid_row([
                    'query_text'    => "QUERY {$i}",
                    'total_time_ms' => (float) $i,
                ])
            );
        }

        wp_cache_flush();

        LIAISIHM_DB::get_top_slow_queries( 2 );

        $results = LIAISIHM_DB::get_top_slow_queries( 5 );

        $this->assertCount( 5, $results );
    }
}
