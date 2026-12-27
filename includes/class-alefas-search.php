<?php
/**
 * Search query changes.
 *
 * @package AlefArabicSearch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites the search part of WP_Query.
 */
class ALEFAS_Search {

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		// Early, so that plugins which add conditions to the search still can.
		add_filter( 'posts_search', array( __CLASS__, 'filter_search' ), 5, 2 );
		add_filter( 'posts_search_orderby', array( __CLASS__, 'filter_orderby' ), 5, 2 );
		// After WooCommerce adds the clauses of its live product search.
		add_filter( 'posts_clauses', array( __CLASS__, 'filter_store_api' ), 20, 2 );
	}

	/**
	 * Replace the search condition.
	 *
	 * @param string   $search Search SQL built by WordPress.
	 * @param WP_Query $query  Current query.
	 * @return string
	 */
	public static function filter_search( $search, $query ) {
		global $wpdb;

		if ( '' === trim( (string) $search ) || ! self::applies_to( $query ) ) {
			return $search;
		}

		$with_sku = self::searches_products( $query );
		if ( ! $with_sku && ! ALEFAS_Pattern::is_needed( $query->get( 's' ) ) ) {
			return $search;
		}

		$columns = self::columns( $query );
		// The media library joins the file name under this alias.
		if ( false !== strpos( $search, 'sq1.meta_value' ) ) {
			$columns[] = 'sq1.meta_value';
		}

		$conditions = array();
		foreach ( self::terms( $query ) as $term ) {
			$matches = array();
			foreach ( $columns as $column ) {
				$matches[] = self::match( $column, $term['text'] );
			}
			if ( $with_sku && ! $term['negated'] ) {
				$matches[] = self::match_sku( $term['text'] );
			}
			// A missing file name is NULL, and NOT NULL would hide the row.
			$any          = '(' . implode( ' OR ', $matches ) . ')';
			$conditions[] = $term['negated'] ? "NOT COALESCE($any, 0)" : $any;
		}

		if ( ! $conditions ) {
			return $search;
		}

		$search = ' AND (' . implode( ' AND ', $conditions ) . ') ';
		if ( ! is_user_logged_in() ) {
			$search .= " AND ({$wpdb->posts}.post_password = '') ";
		}
		return $search;
	}

	/**
	 * Put title matches first, whichever spelling was typed.
	 *
	 * @param string   $orderby Relevance order built by WordPress, empty when it sorts another way.
	 * @param WP_Query $query   Current query.
	 * @return string
	 */
	public static function filter_orderby( $orderby, $query ) {
		global $wpdb;

		$phrase = ALEFAS_Pattern::clean( (string) $query->get( 's' ) );
		if ( '' === trim( (string) $orderby ) || ! self::applies_to( $query ) || ! ALEFAS_Pattern::is_needed( $phrase ) ) {
			return $orderby;
		}

		$in_title = array();
		$excludes = false;
		foreach ( self::terms( $query ) as $term ) {
			if ( $term['negated'] ) {
				$excludes = true;
			} else {
				$in_title[] = self::match( "{$wpdb->posts}.post_title", $term['text'] );
			}
		}
		if ( ! $in_title ) {
			return $orderby;
		}

		// The same order as WordPress: phrase in title, all words, any word, then the text.
		$cases = array();
		if ( ! $excludes ) {
			$cases[] = self::match( "{$wpdb->posts}.post_title", $phrase );
		}
		if ( count( $in_title ) < 7 ) {
			$cases[] = implode( ' AND ', $in_title );
			$cases[] = implode( ' OR ', $in_title );
		}
		if ( ! $excludes && count( $in_title ) > 1 ) {
			$cases[] = self::match( "{$wpdb->posts}.post_excerpt", $phrase );
			$cases[] = self::match( "{$wpdb->posts}.post_content", $phrase );
		}

		$sql = '';
		foreach ( $cases as $rank => $condition ) {
			$sql .= "WHEN $condition THEN $rank ";
		}
		return "(CASE {$sql}ELSE 9 END)";
	}

	/**
	 * Cover WooCommerce's Store API search, which uses its own title condition.
	 *
	 * @param string[] $clauses Query clauses.
	 * @param WP_Query $query   Current query.
	 * @return string[]
	 */
	public static function filter_store_api( $clauses, $query ) {
		global $wpdb;

		$phrase = $query->get( 'search' );
		if ( ! is_string( $phrase ) || ! ALEFAS_Pattern::is_needed( $phrase ) || ! self::applies_to( $query ) ) {
			return $clauses;
		}

		$cleaned = ALEFAS_Pattern::clean( $phrase );
		if ( '' !== $cleaned ) {
			$original         = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", '%' . $wpdb->esc_like( $phrase ) . '%' );
			$clauses['where'] = str_replace( $original, self::match( "{$wpdb->posts}.post_title", $cleaned ), $clauses['where'] );
		}
		return $clauses;
	}

	/**
	 * Whether this query should be changed.
	 *
	 * @param WP_Query $query Current query.
	 * @return bool
	 */
	private static function applies_to( $query ) {
		/**
		 * Filters whether the plugin changes a search query.
		 *
		 * @param bool     $applies Whether to change the query. False for exact searches.
		 * @param WP_Query $query   Current query.
		 */
		return (bool) apply_filters( 'alefas_applies_to_query', ! $query->get( 'exact' ), $query );
	}

	/**
	 * Cleaned search terms.
	 *
	 * @param WP_Query $query Current query.
	 * @return array[] Each with 'text' and 'negated'.
	 */
	private static function terms( $query ) {
		/** This filter is documented in wp-includes/class-wp-query.php */
		$prefix = apply_filters( 'wp_query_search_exclusion_prefix', '-' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
		$terms  = array();

		foreach ( (array) $query->get( 'search_terms' ) as $term ) {
			$exclude = $prefix && 0 === strpos( $term, $prefix );
			$text    = ALEFAS_Pattern::clean( $exclude ? substr( $term, 1 ) : $term );
			if ( '' !== $text ) {
				$terms[] = array(
					'text'    => $text,
					'negated' => $exclude,
				);
			}
		}
		return $terms;
	}

	/**
	 * Post columns to search, following the same rules as WordPress.
	 *
	 * @param WP_Query $query Current query.
	 * @return string[]
	 */
	private static function columns( $query ) {
		global $wpdb;

		$allowed = array( 'post_title', 'post_excerpt', 'post_content' );
		$columns = $query->get( 'search_columns' ) ? (array) $query->get( 'search_columns' ) : $allowed;
		/** This filter is documented in wp-includes/class-wp-query.php */
		$columns = (array) apply_filters( 'post_search_columns', $columns, $query->get( 's' ), $query ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
		$columns = array_intersect( $columns, $allowed );

		$prefixed = array();
		foreach ( $columns ? $columns : $allowed as $column ) {
			$prefixed[] = "{$wpdb->posts}.$column";
		}
		return $prefixed;
	}

	/**
	 * Condition for one term in one column.
	 *
	 * @param string $column Column name, never user input.
	 * @param string $text   Cleaned term.
	 * @return string
	 */
	private static function match( $column, $text ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $column comes from a fixed list.
		if ( ALEFAS_Pattern::is_needed( $text ) ) {
			if ( self::has_slow_regexp() ) {
				list( $replaced, $text ) = ALEFAS_Pattern::replacements( $column, $text );
				return $wpdb->prepare( "($replaced LIKE %s)", '%' . $wpdb->esc_like( $text ) . '%' );
			}
			return $wpdb->prepare( "($column REGEXP %s)", ALEFAS_Pattern::build( $text ) );
		}
		return $wpdb->prepare( "($column LIKE %s)", '%' . $wpdb->esc_like( $text ) . '%' );
		// phpcs:enable
	}

	/**
	 * Whether the database is MySQL 5.x.
	 *
	 * Its REGEXP took 9 seconds on 5,000 long posts, against 1 second for REPLACE().
	 * On MySQL 8 and MariaDB it is the other way round.
	 *
	 * @return bool
	 */
	private static function has_slow_regexp() {
		global $wpdb;
		return false === stripos( (string) $wpdb->db_server_info(), 'mariadb' ) && version_compare( $wpdb->db_version(), '8.0', '<' );
	}

	/**
	 * Condition for products whose SKU, or a variation's SKU, starts with the term.
	 *
	 * @param string $text Cleaned term.
	 * @return string
	 */
	private static function match_sku( $text ) {
		global $wpdb;

		$like = $wpdb->esc_like( ALEFAS_Pattern::to_ascii_digits( $text ) ) . '%';
		return $wpdb->prepare(
			"({$wpdb->posts}.ID IN (
				SELECT IF(alefas_p.post_type = 'product_variation', alefas_p.post_parent, alefas_p.ID)
				FROM {$wpdb->prefix}wc_product_meta_lookup AS alefas_l
				INNER JOIN {$wpdb->posts} AS alefas_p ON alefas_p.ID = alefas_l.product_id
				WHERE alefas_l.sku LIKE %s AND alefas_p.post_status = 'publish'
			))",
			$like
		);
	}

	/**
	 * Whether WooCommerce is active and the query can return products.
	 *
	 * @param WP_Query $query Current query.
	 * @return bool
	 */
	private static function searches_products( $query ) {
		if ( ! function_exists( 'wc_product_sku_enabled' ) || ! wc_product_sku_enabled() ) {
			return false;
		}
		$types = array_filter( (array) $query->get( 'post_type' ) );
		return ! $types || in_array( 'any', $types, true ) || in_array( 'product', $types, true );
	}
}
