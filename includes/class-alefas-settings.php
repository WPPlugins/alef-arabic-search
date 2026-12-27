<?php
/**
 * Settings page.
 *
 * @package AlefArabicSearch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings > Arabic Search.
 */
class ALEFAS_Settings {

	const PAGE = 'alef-arabic-search';

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ALEFAS_FILE ), array( __CLASS__, 'add_link' ) );
	}

	/**
	 * Add the page to the Settings menu.
	 */
	public static function add_page() {
		add_options_page(
			__( 'Alef Arabic Search', 'alef-arabic-search' ),
			__( 'Arabic Search', 'alef-arabic-search' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the one setting.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			ALEFAS_Pattern::OPTION,
			array(
				'type'              => 'string',
				'default'           => '1',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Reduce the checkbox to '1' or '0'.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize( $value ) {
		return $value ? '1' : '0';
	}

	/**
	 * Link to the page from the plugins list.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function add_link( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'alef-arabic-search' ) . '</a>' );
		return $links;
	}

	/**
	 * Print the page.
	 */
	public static function render() {
		$rules = array(
			array( __( 'Hamza', 'alef-arabic-search' ), 'أ إ آ ٱ = ا', 'ؤ = و', 'ئ = ي' ),
			array( __( 'Alef maqsura', 'alef-arabic-search' ), 'ى = ي' ),
			array( __( 'Digits', 'alef-arabic-search' ), '١٥ = 15' ),
			array( __( 'Harakat and tatweel', 'alef-arabic-search' ), 'مُحَمَّد = محمد', 'رحلـــة = رحلة' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Alef Arabic Search', 'alef-arabic-search' ); ?></h1>
			<p><?php esc_html_e( 'Your site search already matches these spellings. There is nothing to set up.', 'alef-arabic-search' ); ?></p>
			<table class="widefat striped" style="max-width: 640px">
				<tbody>
				<?php foreach ( $rules as $rule ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( array_shift( $rule ) ); ?></th>
						<td>
						<?php foreach ( $rule as $example ) : ?>
							<bdi lang="ar" dir="rtl" style="margin-inline-end: 2em"><?php echo esc_html( $example ); ?></bdi>
						<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<form action="options.php" method="post">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Taa marbuta', 'alef-arabic-search' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( ALEFAS_Pattern::OPTION ); ?>" value="1" <?php checked( get_option( ALEFAS_Pattern::OPTION, '1' ), '1' ); ?>>
								<?php esc_html_e( 'Treat ة and ه as the same letter', 'alef-arabic-search' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Many people type مدرسه for مدرسة. Turn this off if your content depends on the difference.', 'alef-arabic-search' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
