<?php
/**
 * Admin: settings page under WooCommerce.
 */

defined( 'ABSPATH' ) || exit;

class RTF_Admin {

	const PAGE = 'routine-finder';

	public static function init() {
		if ( ! is_admin() || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'admin_post_rtf_save', array( __CLASS__, 'save' ) );
		add_action( 'wp_ajax_rtf_search_products', array( __CLASS__, 'search_products' ) );
	}

	/**
	 * Product search for the routine product fields.
	 * Own endpoint (not WooCommerce's) so it also finds Persian titles typed with Arabic Yeh/Kaf,
	 * searches SKU and ID, and lists recent products when nothing is typed.
	 */
	public static function search_products() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		check_ajax_referer( 'rtf_search', 'security' );
		global $wpdb;

		$term     = isset( $_GET['term'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['term'] ) ) ) : '';
		$statuses = "'publish','private','draft','pending','future'";
		$types    = "'product','product_variation'";

		if ( '' === $term ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed lists above.
			$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status IN ($statuses) ORDER BY post_date DESC LIMIT 40" );
		} else {
			// Persian and Arabic forms of Yeh and Kaf, plus zero-width non-joiner and plain space.
			$variants = array_unique(
				array(
					$term,
					strtr( $term, array( "\u{06CC}" => "\u{064A}", "\u{06A9}" => "\u{0643}" ) ),
					strtr( $term, array( "\u{064A}" => "\u{06CC}", "\u{0643}" => "\u{06A9}", "\u{0649}" => "\u{06CC}" ) ),
					str_replace( "\u{200C}", ' ', $term ),
					str_replace( ' ', "\u{200C}", $term ),
				)
			);
			$where = array();
			$args  = array();
			foreach ( $variants as $v ) {
				$like    = '%' . $wpdb->esc_like( $v ) . '%';
				$where[] = 'p.post_title LIKE %s OR p.post_excerpt LIKE %s OR sku.meta_value LIKE %s';
				array_push( $args, $like, $like, $like );
			}
			if ( ctype_digit( $term ) ) {
				$where[] = 'p.ID = %d';
				$args[]  = (int) $term;
			}
			$sql = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} sku ON sku.post_id = p.ID AND sku.meta_key = '_sku'
				WHERE p.post_type IN ($types) AND p.post_status IN ($statuses) AND ( " . implode( ' OR ', $where ) . ' )
				ORDER BY p.post_title ASC LIMIT 60';
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$ids = $wpdb->get_col( $wpdb->prepare( $sql, $args ) );
		}

		$results = array();
		$seen    = array();
		foreach ( (array) $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			// A variable product cannot go to the cart as is: offer its variations instead.
			$candidates = $product->is_type( 'variable' ) ? array_map( 'wc_get_product', $product->get_children() ) : array( $product );
			foreach ( $candidates as $c ) {
				if ( ! $c || isset( $seen[ $c->get_id() ] ) || $c->is_type( array( 'variable', 'grouped', 'external' ) ) ) {
					continue;
				}
				$seen[ $c->get_id() ] = true;
				$results[]            = array(
					'id'   => $c->get_id(),
					'text' => html_entity_decode( wp_strip_all_tags( $c->get_formatted_name() ), ENT_QUOTES, 'UTF-8' ) . ( 'publish' === get_post_status( $c->get_parent_id() ? $c->get_parent_id() : $c->get_id() ) ? '' : ' (not published)' ),
				);
			}
			if ( count( $results ) >= 40 ) {
				break;
			}
		}
		wp_send_json_success( $results );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			'Routine Finder',
			'Routine Finder',
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	private static function is_page() {
		return isset( $_GET['page'] ) && self::PAGE === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification
	}

	public static function assets() {
		if ( ! self::is_page() ) {
			return;
		}
		$s = RTF_Settings::get();

		// Names of the products already chosen, so the product fields show them on load.
		$names = array();
		foreach ( $s['routines'] as $routine ) {
			foreach ( $routine['items'] as $item ) {
				$product = wc_get_product( $item['product_id'] );
				$names[ $item['product_id'] ] = $product ? wp_strip_all_tags( $product->get_formatted_name() ) : sprintf( 'Deleted product (#%d)', $item['product_id'] );
			}
		}

		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'selectWoo' );
		wp_enqueue_style( 'routine-finder-admin', RTF_URL . 'assets/css/admin.css', array(), RTF_VERSION );
		wp_enqueue_script( 'routine-finder-admin', RTF_URL . 'assets/js/admin.js', array( 'jquery', 'selectWoo' ), RTF_VERSION, true );
		wp_localize_script(
			'routine-finder-admin',
			'RTF_ADMIN',
			array(
				'settings' => $s,
				'defaults' => RTF_Settings::defaults(),
				'products' => (object) $names,
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'rtf_search' ),
			)
		);
	}

	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'routine-finder' ), 403 );
		}
		check_admin_referer( 'rtf_save' );

		$mode   = isset( $_POST['rtf_mode'] ) ? sanitize_key( wp_unslash( $_POST['rtf_mode'] ) ) : 'save';
		$notice = 'saved';

		if ( 'reset' === $mode ) {
			RTF_Settings::reset();
			$notice = 'reset';
		} else {
			$raw  = isset( $_POST['rtf_data'] ) ? wp_unslash( $_POST['rtf_data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON, sanitized field by field in RTF_Settings::sanitize().
			$data = json_decode( (string) $raw, true );
			if ( ! is_array( $data ) ) {
				$notice = 'invalid';
			} else {
				RTF_Settings::save( $data );
				$notice = 'import' === $mode ? 'imported' : 'saved';
			}
		}

		$tab = isset( $_POST['rtf_tab'] ) ? sanitize_key( wp_unslash( $_POST['rtf_tab'] ) ) : '';
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'rtf_notice' => $notice, 'tab' => $tab ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render() {
		$messages = array(
			'saved'    => array( 'success', 'Changes saved.' ),
			'imported' => array( 'success', 'Settings restored from the backup.' ),
			'reset'    => array( 'success', 'Settings reset to the defaults.' ),
			'invalid'  => array( 'error', 'The submitted data was not valid, so nothing was saved.' ),
		);
		$notice   = isset( $_GET['rtf_notice'] ) ? sanitize_key( wp_unslash( $_GET['rtf_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap rtf-admin">
			<h1 class="wp-heading-inline">Routine Finder</h1>
			<p class="rtf-admin__lead">
				To display the finder, add this shortcode to any page, or use it in the Flatsome UX Builder:
				<code class="rtf-admin__code" dir="ltr">[routine_finder]</code>
				<button type="button" class="button button-small" data-act="copy-shortcode">Copy</button>
			</p>
			<?php if ( isset( $messages[ $notice ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $messages[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $messages[ $notice ][1] ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="rtf-form">
				<input type="hidden" name="action" value="rtf_save">
				<input type="hidden" name="rtf_mode" value="save" id="rtf-mode">
				<input type="hidden" name="rtf_tab" value="" id="rtf-tab">
				<input type="hidden" name="rtf_data" value="" id="rtf-data">
				<?php wp_nonce_field( 'rtf_save' ); ?>
				<div id="rtf-app"><p>Loading…</p></div>
				<noscript><p>Please enable JavaScript in your browser to use this page.</p></noscript>
			</form>
		</div>
		<?php
	}
}
