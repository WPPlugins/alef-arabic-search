<?php
/**
 * Turns a search term into a regular expression that matches its Arabic spellings.
 *
 * @package AlefArabicSearch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pattern builder.
 *
 * The stored text is never changed or copied. Instead of normalizing every row,
 * the term becomes a pattern: each letter matches its variants and may be
 * followed by harakat or tatweel.
 *
 * Patterns use (a|b) rather than [ab], because MySQL 5.7 compares bytes and
 * would read a multibyte letter inside brackets as separate characters.
 */
class ALEFAS_Pattern {

	const OPTION = 'alefas_match_taa_marbuta';

	/**
	 * Harakat, Quranic marks, dagger alef, tatweel and invisible joiners.
	 */
	const MARKS = '/[\x{0610}-\x{061A}\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}\x{06DF}-\x{06E4}\x{06E7}\x{06E8}\x{06EA}-\x{06ED}\x{200C}-\x{200F}]/u';

	/**
	 * Marks that may appear between two letters of the stored text.
	 *
	 * A shorter list than MARKS: the ones people really write, to keep patterns small.
	 */
	const BETWEEN_LETTERS = array( "\u{0640}", "\u{064B}", "\u{064C}", "\u{064D}", "\u{064E}", "\u{064F}", "\u{0650}", "\u{0651}", "\u{0652}", "\u{0653}", "\u{0654}", "\u{0655}", "\u{0670}", "\u{200C}", "\u{200D}", "\u{200E}", "\u{200F}" );

	/**
	 * Groups of characters that count as the same one.
	 *
	 * @return string[][]
	 */
	public static function groups() {
		$groups = array(
			array( 'ا', 'أ', 'إ', 'آ', 'ٱ' ),
			array( 'و', 'ؤ' ),
			array( 'ي', 'ى', 'ئ', 'ی' ),
			array( 'ك', 'ک' ),
		);

		if ( get_option( self::OPTION, '1' ) ) {
			$groups[] = array( 'ه', 'ة' );
		}

		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		for ( $digit = 0; $digit < 10; $digit++ ) {
			$groups[] = array( (string) $digit, $arabic[ $digit ], $persian[ $digit ] );
		}

		/**
		 * Filters the groups of characters that search treats as the same.
		 *
		 * @param string[][] $groups Each group is a list of single characters.
		 */
		return (array) apply_filters( 'alefas_character_groups', $groups );
	}

	/**
	 * Whether the text needs a pattern: it has an Arabic character or a digit.
	 *
	 * @param string $text Text to check.
	 * @return bool
	 */
	public static function is_needed( $text ) {
		return 1 === preg_match( '/[\p{Arabic}\x{0660}-\x{0669}0-9]/u', $text );
	}

	/**
	 * Remove marks, and any punctuation around the term.
	 *
	 * @param string $term Search term.
	 * @return string
	 */
	public static function clean( $term ) {
		$term = (string) preg_replace( self::MARKS, '', $term );
		return (string) preg_replace( '/^[\s،؛؟«»]+|[\s،؛؟«»]+$/u', '', $term );
	}

	/**
	 * Rewrite Arabic and Persian digits as 0-9.
	 *
	 * @param string $text Text to convert.
	 * @return string
	 */
	public static function to_ascii_digits( $text ) {
		$from = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$to   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $from, $to, $text );
	}

	/**
	 * Build the pattern for a cleaned term.
	 *
	 * @param string $term Term returned by clean().
	 * @return string
	 */
	public static function build( $term ) {
		$marks = '(' . implode( '|', self::BETWEEN_LETTERS ) . ')*';

		$variants = array();
		foreach ( self::groups() as $group ) {
			$any = '(' . implode( '|', array_map( array( __CLASS__, 'escape' ), $group ) ) . ')';
			foreach ( $group as $character ) {
				$variants[ $character ] = $any;
			}
		}

		$characters = preg_split( '//u', $term, -1, PREG_SPLIT_NO_EMPTY );
		$last       = count( $characters ) - 1;
		$pattern    = '';
		foreach ( $characters as $index => $character ) {
			$pattern .= isset( $variants[ $character ] ) ? $variants[ $character ] : self::escape( $character );
			if ( $index < $last && preg_match( '/\p{Arabic}/u', $character ) ) {
				$pattern .= $marks;
			}
		}
		return $pattern;
	}

	/**
	 * The same match without a regular expression, for databases where those are slow.
	 *
	 * @param string $column Column name, never user input.
	 * @param string $term   Term returned by clean().
	 * @return string[] SQL that normalizes the column, and the term normalized the same way.
	 */
	public static function replacements( $column, $term ) {
		$sql = $column;
		foreach ( self::BETWEEN_LETTERS as $mark ) {
			$sql = "REPLACE($sql, '$mark', '')";
		}
		foreach ( self::groups() as $group ) {
			// Letters that the term doesn't have can't change the result.
			if ( str_replace( $group, '', $term ) === $term ) {
				continue;
			}
			$first = array_shift( $group );
			$term  = str_replace( $group, $first, $term );
			foreach ( $group as $character ) {
				$sql = "REPLACE($sql, '" . esc_sql( $character ) . "', '" . esc_sql( $first ) . "')";
			}
		}
		return array( $sql, $term );
	}

	/**
	 * Escape one character for MySQL and MariaDB regular expressions.
	 *
	 * @param string $character Single character.
	 * @return string
	 */
	private static function escape( $character ) {
		return false === strpos( '\\^$.[]|()*+?{}', $character ) ? $character : '\\' . $character;
	}
}
