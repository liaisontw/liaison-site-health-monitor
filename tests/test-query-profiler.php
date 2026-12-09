<?php

/**
 * Test Case										驗證重點			優先度
 * test_collect_queries_at_threshold()				Threshold 邊界		 高
 * test_collect_queries_multiple_slow_queries()		多筆慢查詢			  高
 * test_collect_queries_groups_same_pattern()		Pattern 分組		 高
 * test_collect_queries_accumulates_pattern_time()	Count / Time 累計	 高
 * test_collect_queries_ignores_empty_query()		空 SQL				 中
 * test_normalize_sql_with_multiple_literals()		SQL Literal 標準化	 中
 * test_has_index_invalid_query()					無效 SQL / EXPLAIN	 中
 * test_get_simplified_backtrace_limit()			Backtrace 五層限制	  中
 * 
 * Test Case					現有測試方法									狀態
 * SAVEQUERIES disabled			test_init_when_savequeries_disabled()			已有
 * Query below threshold		test_collect_queries_ignores_fast_queries()		已有
 * Query exceeds threshold		test_collect_queries_captures_slow_query()		已有
 * Query equals threshold		test_collect_queries_at_threshold()				已有
 * Multiple slow queries		test_collect_queries_multiple_slow_queries()	已有
 * Multiple identical patterns	test_collect_queries_groups_same_pattern()		已有
 * Count / Time accumulation	test_collect_queries_accumulates_pattern_time()	已有
 * Empty SQL					test_collect_queries_ignores_empty_query()		已有
 * SQL normalization			test_normalize_sql_with_multiple_literals()		已有
 * Invalid SELECT				test_has_index_invalid_query()					已有
 * Missing call stack			尚未獨立驗證									 待補
 * Empty $wpdb->queries			test_collect_queries_with_empty_queries()		已有
 * Invalid query entry			test_collect_queries_ignores_invalid_entries()	已有
 * Shutdown hook duplicate		test_init_does_not_register_duplicate_shutdown_hooks() risky
 * SAVEQUERIES enabled			test_init_when_savequeries_enabled()			 risky
 * Database persistence			目前未接通										 待實作
 */

/**
 * Class LIAISIHM_Query_Profiler_Test
 *
 * @package Liaison_Site_Health_Monitor
 */
class LIAISIHM_Query_Profiler_Test extends WP_UnitTestCase {

	private function get_profiler_patterns() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$property   = $reflection->getProperty( 'patterns' );

		return $property->getValue();
	}

	public function setUp(): void {
		parent::setUp();
		wp_cache_flush();
	}

	public function tearDown(): void {
		// 重置私有 static 屬性 patterns
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$property   = $reflection->getProperty( 'patterns' );

		$property->setValue( null, [] );

		delete_option( 'liaisihm_slow_query_threshold' );
		parent::tearDown();
	}

	/**
	 * 預期：沒有任何查詢時，不產生錯誤，也不建立 Pattern。
	 */
	public function test_collect_queries_with_empty_queries() {

		global $wpdb;

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$this->assertEmpty( $this->get_profiler_patterns() );

		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 預期：格式不正確的 Query Entry 應忽略，不應造成 PHP Warning 或 Fatal Error。
	 */
	public function test_collect_queries_ignores_invalid_entries() {

		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				null,
				[],
				[ 'SELECT * FROM wp_posts' ],
				[ 'SELECT * FROM wp_posts', 'invalid-time' ],
				[ null, 0.020, 'stack' ],
				[ '', 0.020, 'stack' ],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$this->assertEmpty( $this->get_profiler_patterns() );

		} finally {
			$wpdb->queries = $original_queries;
		}
	}
	
	/**
	 * 預期：當 SAVEQUERIES 開啟時，init() 應註冊 shutdown hook。
	 */
	/*
	public function test_init_when_savequeries_enabled() {

		if ( ! defined( 'SAVEQUERIES' ) || ! SAVEQUERIES ) {
			$this->markTestSkipped(
				'SAVEQUERIES is not enabled in current environment.'
			);
		}

		remove_action(
			'shutdown',
			[ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ],
			999
		);

		LIAISIHM_Query_Profiler::init();

		$this->assertSame(
			999,
			has_action(
				'shutdown',
				[ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ]
			)
		);
	}
	*/
	/**
	 * 預期：多次執行 init()，同一個 callback 在相同 priority 下仍只有一個註冊項目。
	 */
	/*
	public function test_init_registers_shutdown_hook() {

		if ( ! defined( 'SAVEQUERIES' ) || ! SAVEQUERIES ) {
			$this->markTestSkipped(
				'SAVEQUERIES is not enabled.'
			);
		}

		LIAISIHM_Query_Profiler::init();

		$priority = has_action(
			'shutdown',
			[ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ]
		);

		$this->assertNotFalse( $priority );
	}
	
	public function test_init_does_not_register_duplicate_shutdown_hooks() {

		if ( ! defined( 'SAVEQUERIES' ) || ! SAVEQUERIES ) {
			$this->markTestSkipped(
				'SAVEQUERIES is not enabled in current environment.'
			);
		}

		global $wp_filter;

		remove_action(
			'shutdown',
			[ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ],
			999
		);

		LIAISIHM_Query_Profiler::init();
		LIAISIHM_Query_Profiler::init();
		LIAISIHM_Query_Profiler::init();

		$callbacks = $wp_filter['shutdown']->callbacks[999] ?? [];

		$matching_callbacks = array_filter(
			$callbacks,
			function ( $item ) {
				return (
					is_array( $item['function'] ) &&
					'LIAISIHM_Query_Profiler' === $item['function'][0] &&
					'collect_and_store_queries' === $item['function'][1]
				);
			}
		);

		$this->assertCount( 1, $matching_callbacks );
	}
	*/



	/**
	 * 測試當 SAVEQUERIES 未定義或為 false 時不註冊 shutdown hook
	 */
	public function test_init_when_savequeries_disabled() {
		// 確保清理可能已存在的 Hook
		remove_action( 'shutdown', [ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ], 999 );

		// 如果未定義 SAVEQUERIES，init 不應掛載 hook
		if ( ! defined( 'SAVEQUERIES' ) || ! SAVEQUERIES ) {
			LIAISIHM_Query_Profiler::init();
			$this->assertFalse( has_action( 'shutdown', [ 'LIAISIHM_Query_Profiler', 'collect_and_store_queries' ] ) );
		} else {
			$this->markTestSkipped( 'SAVEQUERIES is enabled in current environment.' );
		}
	}

	/**
	 * 測試 SQL 標準化邏輯 (字串與數字參數替換為 ?)
	 */
	public function test_normalize_sql() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'normalize_sql' );

		$raw_sql  = "SELECT * FROM wp_posts WHERE ID = 10 AND post_type = 'post'";
		$expected = "SELECT * FROM wp_posts WHERE ID = ? AND post_type = ?";

		$result = $method->invoke( null, $raw_sql );
		$this->assertEquals( $expected, $result );
	}

	/**
	 * 測試 has_index 方法對於非 SELECT 語句回傳 null
	 */
	public function test_has_index_non_select() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'has_index' );

		$insert_sql = "INSERT INTO wp_options (option_name, option_value) VALUES ('test', '123')";
		$result     = $method->invoke( null, $insert_sql );

		$this->assertNull( $result );
	}

	/**
	 * 測試 EXPLAIN 檢查索引狀態 (以核心 wp_posts 表為例)
     * test_has_index_with_valid_query 失敗的原因在於 WP_UnitTestCase 測試環境中的 SQLite / MySQL Driver 或 EXPLAIN 回傳結構差異。
     * 當在測試環境執行 EXPLAIN SELECT * FROM wp_posts WHERE ID = 1 時：
     * SQLite 驅動（若測試環境採用 SQLite）：EXPLAIN 回傳的欄位結構與 MySQL 不同，導致檢查 key 或 type 索引欄位的判斷式傳回 false 或 null。
     * MySQL / MariaDB 模擬環境：在沒有建立真實文章（ID = 1 不存在）或 MySQL 評估資料表列數過少（0 rows）時，EXPLAIN 的 type 可能會傳回 ALL 或 NULL（例如 Impossible WHERE noticed after reading const tables），造成 Profiler 的索引檢查邏輯判定該查詢未用到索引。
     * 修正方案
     * 在執行 has_index 測試前，先透過 factory() 實體建立一筆文章，確保數據庫中有真實的列可被索引鎖定，並使用核心的索引欄位查詢：
     * 把 test_has_index_with_valid_query 修改為以下內容：
	 */
	public function test_has_index_with_valid_query() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'has_index' );

		global $wpdb;

		// 1. 先建立一筆真實文章，避免空表導致 EXPLAIN 產生 Impossible WHERE
		$post_id = $this->factory()->post->create( [
			'post_title'  => 'Test Post for Index Verification',
			'post_status' => 'publish',
		] );

		// 2. 針對使用 Primary Key (ID) 的查詢進行測試
		$indexed_sql   = $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $post_id );
		$has_index_res = $method->invoke( null, $indexed_sql );

		$this->assertTrue( (bool) $has_index_res, '針對 Primary Key ID 的 SELECT 查詢應判定為有使用索引' );
	}

	/**
	 * 測試 collect_and_store_queries 過濾未達門檻的快查詢
	 */
	public function test_collect_queries_ignores_fast_queries() {
		global $wpdb;

		// 設定門檻為 50ms
		update_option( 'liaisihm_slow_query_threshold', 50 );

		$original_queries = $wpdb->queries;

		// 模擬一條僅耗時 5ms (0.005s) 的查詢
		$wpdb->queries = [
			[ "SELECT * FROM {$wpdb->options} WHERE option_id = 1", 0.005, 'stack_trace' ],
		];

		LIAISIHM_Query_Profiler::collect_and_store_queries();

		// 讀取私有靜態 patterns 變數，確認快查詢未被紀錄至 patterns
		$patterns = $this->get_profiler_patterns();

		$this->assertEmpty( $patterns );

		$wpdb->queries = $original_queries;
	}

	/**
	 * 測試 collect_and_store_queries 捕捉超過門檻的慢查詢並記錄 N+1 pattern
	 */
	public function test_collect_queries_captures_slow_query() {
		global $wpdb;

		// 設定門檻為 10ms
		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		// 模擬一條耗時 20ms (0.020s) 的慢查詢
		$wpdb->queries = [
			[ "SELECT * FROM {$wpdb->posts} WHERE ID = 100", 0.020, 'stack_trace' ],
		];

		LIAISIHM_Query_Profiler::collect_and_store_queries();

		$patterns = $this->get_profiler_patterns();

		$normalized_key = "SELECT * FROM {$wpdb->posts} WHERE ID = ?";

		$this->assertArrayHasKey( $normalized_key, $patterns );
		$this->assertEquals( 1, $patterns[ $normalized_key ]['count'] );
		$this->assertEquals( 0.020, $patterns[ $normalized_key ]['time'] );

		$wpdb->queries = $original_queries;
	}

	/**
	 * 測試簡化堆疊資訊 (get_simplified_backtrace) 是否正確排除 wp-db 相關檔案
	 */
	public function test_get_simplified_backtrace() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'get_simplified_backtrace' );

		$backtrace = $method->invoke( null );

		$this->assertIsString( $backtrace );
		$this->assertStringNotContainsString( 'wp-db.php', $backtrace );
		$this->assertStringNotContainsString( 'class-shm-wpdb.php', $backtrace );
	}

	/**
	 * 測試執行時間剛好等於 Threshold 時仍會被記錄
	 */
	public function test_collect_queries_at_threshold() {
		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 50 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 100",
					0.050,
					'stack_trace',
				],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$patterns = $this->get_profiler_patterns();
			$key      = "SELECT * FROM {$wpdb->posts} WHERE ID = ?";

			//var_dump( $patterns );
			$this->assertArrayHasKey( $key, $patterns );
			$this->assertSame( 1, $patterns[ $key ]['count'] );
			$this->assertEqualsWithDelta( 0.050, $patterns[ $key ]['time'], 0.000001 );
		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 測試多筆不同慢查詢是否都被收集
	 */
	public function test_collect_queries_multiple_slow_queries() {
		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 100",
					0.020,
					'stack_trace',
				],
				[
					"SELECT * FROM {$wpdb->options} WHERE option_id = 200",
					0.030,
					'stack_trace',
				],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$patterns = $this->get_profiler_patterns();

			$this->assertCount( 2, $patterns );

			$this->assertArrayHasKey(
				"SELECT * FROM {$wpdb->posts} WHERE ID = ?",
				$patterns
			);

			$this->assertArrayHasKey(
				"SELECT * FROM {$wpdb->options} WHERE option_id = ?",
				$patterns
			);
		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 測試不同參數的相同 SQL 是否歸入同一 Pattern
	 */
	public function test_collect_queries_groups_same_pattern() {
		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 100",
					0.020,
					'stack_trace',
				],
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 200",
					0.030,
					'stack_trace',
				],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$patterns = $this->get_profiler_patterns();
			$key      = "SELECT * FROM {$wpdb->posts} WHERE ID = ?";

			$this->assertCount( 1, $patterns );
			$this->assertArrayHasKey( $key, $patterns );
			$this->assertSame( 2, $patterns[ $key ]['count'] );
		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 測試 Pattern 的 count 和 time 累計是否正確
	 */
	public function test_collect_queries_accumulates_pattern_time() {
		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 100",
					0.015,
					'stack_trace',
				],
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 200",
					0.020,
					'stack_trace',
				],
				[
					"SELECT * FROM {$wpdb->posts} WHERE ID = 300",
					0.025,
					'stack_trace',
				],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$patterns = $this->get_profiler_patterns();
			$key      = "SELECT * FROM {$wpdb->posts} WHERE ID = ?";

			$this->assertSame( 3, $patterns[ $key ]['count'] );

			$this->assertEqualsWithDelta(
				0.060,
				$patterns[ $key ]['time'],
				0.000001
			);
		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 測試空 SQL 不應建立 Slow Query Pattern
	 */
	public function test_collect_queries_ignores_empty_query() {
		global $wpdb;

		update_option( 'liaisihm_slow_query_threshold', 10 );

		$original_queries = $wpdb->queries;

		try {
			$wpdb->queries = [
				[ '', 0.020, 'stack_trace' ],
				[ '   ', 0.030, 'stack_trace' ],
			];

			LIAISIHM_Query_Profiler::collect_and_store_queries();

			$patterns = $this->get_profiler_patterns();

			$this->assertEmpty( $patterns );
		} finally {
			$wpdb->queries = $original_queries;
		}
	}

	/**
	 * 測試多個字串、整數及浮點數的 SQL 標準化
	 */
	public function test_normalize_sql_with_multiple_literals() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'normalize_sql' );
		//$method->setAccessible( true );

		$raw_sql = "
			SELECT * FROM wp_posts
			WHERE post_title = 'Hello World'
			AND post_status = 'publish'
			AND ID IN (10, 20)
			AND menu_order > 1.25
		";

		//normalize_sql() 最後有： return trim( preg_replace( '/\s+/', ' ', $sql ) );
		//這會把連續的換行、Tab、空格全部壓縮成一個空格。
		//所以實際結果是：
		//SELECT * FROM wp_posts WHERE post_title = ? AND post_status = ? AND ID IN (?, ?) AND menu_order > ?
		//但測試的 $expected 使用多行字串：

		//$expected = "
		//	SELECT * FROM wp_posts
		//	WHERE post_title = ?
		//	AND post_status = ?
		//	AND ID IN (?, ?)
		//	AND menu_order > ?
		//";

		$expected = 'SELECT * FROM wp_posts WHERE post_title = ? AND post_status = ? AND ID IN (?, ?) AND menu_order > ?';

		$result = $method->invoke( null, $raw_sql );

		$this->assertSame( trim( $expected ), $result );
	}

	/**
	 * 測試無效 SELECT 查詢的 Index 狀態應回傳 null
	 */
	public function test_has_index_invalid_query() {
		global $wpdb;

		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'has_index' );

		$suppress_errors = $wpdb->suppress_errors();

		try {
			$invalid_sql = 'SELECT FROM invalid_table';

			$result = $method->invoke( null, $invalid_sql );

			$this->assertNull( $result );
		} finally {
			$wpdb->suppress_errors( $suppress_errors );
		}
	}

	/**
	 * 測試簡化 Backtrace 最多只保留五層
	 */
	public function test_get_simplified_backtrace_limit() {
		$reflection = new ReflectionClass( 'LIAISIHM_Query_Profiler' );
		$method     = $reflection->getMethod( 'get_simplified_backtrace' );

		$backtrace = [];

		for ( $i = 1; $i <= 8; $i++ ) {
			$backtrace[] = [
				'file'     => ABSPATH . "wp-content/plugins/test-plugin/file-{$i}.php",
				'line'     => $i * 10,
				'function' => "test_function_{$i}",
			];
		}

		$result = $method->invoke( null, $backtrace );

		$lines = array_filter( explode( "\n", $result ) );

		$this->assertCount( 5, $lines );

		$this->assertStringContainsString( 'file-1.php', $result );
		$this->assertStringContainsString( 'file-5.php', $result );
		$this->assertStringNotContainsString( 'file-6.php', $result );
	}
}