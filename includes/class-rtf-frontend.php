<?php
/**
 * Front end: the [routine_finder] shortcode and its assets.
 */

defined( 'ABSPATH' ) || exit;

class RTF_Frontend {

	/** @var int */
	private static $instance = 0;

	public static function init() {
		add_shortcode( 'routine_finder', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'routine-finder', RTF_URL . 'assets/css/finder.css', array(), RTF_VERSION );
		wp_register_script( 'routine-finder', RTF_URL . 'assets/js/finder.js', array(), RTF_VERSION, true );
		if ( function_exists( 'wp_script_add_data' ) ) {
			wp_script_add_data( 'routine-finder', 'strategy', 'defer' );
		}

		// Load the stylesheet in <head> when the current page's content uses the shortcode.
		global $post;
		if ( is_singular() && $post instanceof WP_Post && has_shortcode( $post->post_content, 'routine_finder' ) ) {
			wp_enqueue_style( 'routine-finder' );
		}
	}

	/**
	 * CSS custom properties from the colour settings.
	 */
	private static function style_vars( $s ) {
		$c    = $s['colors'];
		$vars = array(
			'--rtf-primary'   => $c['primary'],
			'--rtf-accent'    => $c['accent'],
			'--rtf-highlight' => $c['highlight'],
			'--rtf-warn'      => $c['warn'],
			'--rtf-text'      => $c['text'],
			'--rtf-muted'     => $c['muted'],
			'--rtf-surface'   => $c['surface'],
			'--rtf-border'    => $c['border'],
			'--rtf-radius'    => (int) $s['layout']['radius'] . 'px',
		);
		$css  = '';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		return $css;
	}

	public static function matches( $conditions, $answers ) {
		foreach ( (array) $conditions as $qid => $allowed ) {
			if ( empty( $allowed ) ) {
				continue;
			}
			if ( ! isset( $answers[ $qid ] ) || ! in_array( $answers[ $qid ], $allowed, true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Product data for one routine, read live from WooCommerce.
	 */
	public static function routine_data( $routine ) {
		$items     = array();
		$total     = 0.0;
		$available = true;
		foreach ( $routine['items'] as $item ) {
			$product = wc_get_product( $item['product_id'] );
			if ( ! $product || 'publish' !== get_post_status( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) ) {
				continue;
			}
			$label = $item['label'];
			if ( '' === $label ) {
				$terms = get_the_terms( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), 'product_cat' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$label = $terms[0]->name;
				}
			}
			$ok = $product->is_purchasable() && $product->is_in_stock();
			if ( ! $ok ) {
				$available = false;
			}
			$total  += (float) wc_get_price_to_display( $product );
			$items[] = array(
				'product' => $product,
				'label'   => $label,
				'ok'      => $ok,
			);
		}
		$percent    = RTF_Settings::routine_discount( $routine );
		$decimals   = wc_get_price_decimals();
		$discounted = round( $total * ( 100 - $percent ) / 100, $decimals );
		return array(
			'items'      => $items,
			'total'      => $total,
			'discounted' => $discounted,
			'percent'    => $percent,
			'available'  => $available && count( $items ) > 0,
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => '',
				'description' => '',
				'class'       => '',
			),
			$atts,
			'routine_finder'
		);

		$s = RTF_Settings::get();
		self::$instance++;
		$uid = 'rtf-' . self::$instance;

		$out = '';
		if ( ! wp_style_is( 'routine-finder', 'done' ) ) {
			if ( ! wp_style_is( 'routine-finder', 'registered' ) ) {
				self::register_assets();
			}
			// Printed in place so the block is styled even when used inside a UX Block, widget or template.
			ob_start();
			wp_print_styles( 'routine-finder' );
			$out .= ob_get_clean();
		}
		wp_enqueue_script( 'routine-finder' );

		$t         = $s['texts'];
		$title     = '' !== trim( (string) $atts['title'] ) ? $atts['title'] : $t['title'];
		$desc      = '' !== trim( (string) $atts['description'] ) ? $atts['description'] : $t['description'];
		$questions = array_values(
			array_filter(
				$s['questions'],
				function ( $q ) {
					return ! empty( $q['options'] );
				}
			)
		);

		// Default answers, used for the first (server-rendered) result.
		$answers = array();
		foreach ( $questions as $q ) {
			if ( '' !== $q['default'] ) {
				$answers[ $q['id'] ] = $q['default'];
			}
		}
		$all_answered = count( $answers ) === count( $questions );
		$active       = null;

		$panels = '';
		foreach ( $s['routines'] as $routine ) {
			if ( empty( $routine['enabled'] ) ) {
				continue;
			}
			$is_active = false;
			if ( $all_answered && null === $active && self::matches( $routine['conditions'], $answers ) ) {
				$active    = $routine['id'];
				$is_active = true;
			}
			$panels .= self::panel( $routine, $s, $is_active );
		}

		$classes = array( 'rtf' );
		if ( $atts['class'] ) {
			$classes[] = sanitize_html_class( $atts['class'] );
		}

		ob_start();
		?>
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="<?php echo esc_attr( $uid ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" style="<?php echo esc_attr( self::style_vars( $s ) ); ?>" data-endpoint="<?php echo esc_url( WC_AJAX::get_endpoint( 'rtf_add_routine' ) ); ?>" data-after-add="<?php echo esc_attr( $s['layout']['after_add'] ); ?>" data-scroll="<?php echo esc_attr( $s['layout']['mobile_scroll'] ); ?>" data-error="<?php echo esc_attr( $t['error'] ); ?>">
<div class="rtf__in">
	<div class="rtf__ask">
		<?php if ( ! empty( $s['layout']['show_intro'] ) ) : ?>
			<?php if ( '' !== $title ) : ?><h2 class="rtf__title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
			<?php if ( '' !== $desc ) : ?><p class="rtf__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
		<?php endif; ?>
		<?php if ( ! empty( $s['layout']['show_steps'] ) ) : ?>
			<div class="rtf__steps" aria-hidden="true">
				<?php
				$done = count( $answers );
				for ( $i = 0; $i <= count( $questions ); $i++ ) {
					$on = $i < $done || ( $i === count( $questions ) && $active );
					echo '<i' . ( $on ? ' class="is-on"' : '' ) . '></i>';
				}
				?>
			</div>
		<?php endif; ?>
		<?php foreach ( $questions as $qi => $q ) : ?>
			<fieldset class="rtf__q" data-q="<?php echo esc_attr( $q['id'] ); ?>">
				<legend class="rtf__legend"><?php echo esc_html( RTF_Settings::digits( $qi + 1 ) . '. ' . $q['label'] ); ?></legend>
				<div class="rtf__opts">
					<?php foreach ( $q['options'] as $o ) : ?>
						<?php $oid = $uid . '-' . $q['id'] . '-' . $o['id']; ?>
						<label class="rtf__opt" for="<?php echo esc_attr( $oid ); ?>">
							<input type="radio" id="<?php echo esc_attr( $oid ); ?>" name="<?php echo esc_attr( $uid . '-' . $q['id'] ); ?>" value="<?php echo esc_attr( $o['id'] ); ?>"<?php checked( $q['default'], $o['id'] ); ?>>
							<span class="rtf__dot" aria-hidden="true"></span>
							<span class="rtf__optlabel"><?php echo esc_html( $o['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>
	</div>
	<div class="rtf__result" aria-live="polite">
		<?php echo $panels; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
		<div class="rtf__empty"<?php echo $active ? ' hidden' : ''; ?>>
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Zm1.5 9.8h-3v-1.5h.75v-3h-.75V11h2.25v4.5h.75V17Z"/></svg>
			<p data-prompt="<?php echo esc_attr( $t['prompt'] ); ?>" data-nomatch="<?php echo esc_attr( $t['no_match'] ); ?>"><?php echo esc_html( $all_answered ? $t['no_match'] : $t['prompt'] ); ?></p>
		</div>
	</div>
</div>
</div>
		<?php
		return $out . ob_get_clean();
	}

	private static function panel( $routine, $s, $active ) {
		$t    = $s['texts'];
		$data = self::routine_data( $routine );
		$n    = count( $data['items'] );

		$badge = '';
		if ( $data['percent'] > 0 && $n > 1 ) {
			$badge = str_replace( '{percent}', RTF_Settings::digits( rtrim( rtrim( number_format( $data['percent'], 2, '.', '' ), '0' ), '.' ) ), $t['badge'] );
		}
		$button = '' !== $routine['button'] ? $routine['button'] : ( $n > 1 ? $t['button'] : $t['button_one'] );
		$button = str_replace( '{count}', RTF_Settings::count_word( $n ), $button );
		$tints  = array( $s['colors']['tint1'], $s['colors']['tint2'], $s['colors']['tint3'], $s['colors']['tint4'] );
		$cond   = $routine['conditions'] ? $routine['conditions'] : new stdClass();

		ob_start();
		?>
		<section class="rtf__panel" data-routine="<?php echo esc_attr( $routine['id'] ); ?>" data-cond="<?php echo esc_attr( wp_json_encode( $cond ) ); ?>"<?php echo $active ? '' : ' hidden'; ?>>
			<header class="rtf__head">
				<div>
					<h3 class="rtf__rtitle"><?php echo esc_html( $routine['title'] ); ?></h3>
					<?php $sub = '' !== $routine['subtitle'] ? $routine['subtitle'] : $t['subtitle']; ?>
					<?php if ( '' !== $sub ) : ?><p class="rtf__sub"><?php echo esc_html( $sub ); ?></p><?php endif; ?>
				</div>
				<?php if ( $badge ) : ?><span class="rtf__badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
			</header>
			<?php if ( $n ) : ?>
			<ul class="rtf__items rtf__items--<?php echo (int) min( $n, 4 ); ?>">
				<?php foreach ( $data['items'] as $i => $item ) : ?>
					<?php
					$product = $item['product'];
					$tint    = $tints[ $i % 4 ];
					$img_id  = $product->get_image_id();
					$img     = $img_id ? wp_get_attachment_image( $img_id, 'woocommerce_single', false, array( 'loading' => $active ? 'eager' : 'lazy', 'alt' => '', 'class' => 'rtf__img', 'sizes' => '(max-width: 600px) 84px, 220px' ) ) : '';
					if ( ! $img ) {
						$img = '<img class="rtf__img" src="' . esc_url( wc_placeholder_img_src( 'woocommerce_thumbnail' ) ) . '" alt="" loading="lazy">';
					}
					?>
					<li class="rtf__item<?php echo $item['ok'] ? '' : ' is-out'; ?>" style="--rtf-tint:<?php echo esc_attr( $tint ); ?>">
						<a class="rtf__itemlink" href="<?php echo esc_url( $product->get_permalink() ); ?>">
							<span class="rtf__media"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="rtf__meta">
								<?php if ( '' !== $item['label'] ) : ?><small class="rtf__label"><?php echo esc_html( $item['label'] ); ?></small><?php endif; ?>
								<b class="rtf__name"><?php echo esc_html( $product->get_name() ); ?></b>
								<?php if ( ! $item['ok'] ) : ?><em class="rtf__out"><?php esc_html_e( 'Out of stock', 'routine-finder' ); ?></em><?php endif; ?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php elseif ( current_user_can( 'manage_woocommerce' ) ) : ?>
				<p class="rtf__admin-hint"><?php esc_html_e( 'No products have been selected for this routine yet (only store managers see this message).', 'routine-finder' ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $routine['note'] ) : ?>
				<p class="rtf__note"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 1 21h22L12 2Zm1 15h-2v-2h2v2Zm0-4h-2V9h2v4Z"/></svg><span><?php echo nl2br( esc_html( $routine['note'] ) ); ?></span></p>
			<?php endif; ?>
			<?php if ( $n ) : ?>
			<footer class="rtf__foot">
				<div class="rtf__price">
					<b class="rtf__now"><?php echo wp_kses_post( wc_price( $data['discounted'] ) ); ?></b>
					<?php if ( $data['percent'] > 0 && ! empty( $s['layout']['show_old_price'] ) && $data['total'] > $data['discounted'] ) : ?>
						<s class="rtf__was"><?php echo wp_kses_post( wc_price( $data['total'] ) ); ?></s>
					<?php endif; ?>
				</div>
				<?php if ( $data['available'] ) : ?>
					<button type="button" class="rtf__add" data-routine="<?php echo esc_attr( $routine['id'] ); ?>">
						<svg class="rtf__ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 8H6.2"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></svg>
						<span class="rtf__addtext"><?php echo esc_html( $button ); ?></span>
					</button>
				<?php else : ?>
					<p class="rtf__unavailable"><?php echo esc_html( $t['unavailable'] ); ?></p>
				<?php endif; ?>
				<p class="rtf__done" hidden>
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
					<span><?php echo esc_html( $t['added'] ); ?></span>
					<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html( $t['view_cart'] ); ?></a>
				</p>
			</footer>
			<?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}
}
