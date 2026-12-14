<?php
/**
 * Questions and answers, edited in the dashboard.
 *
 * Each question is a native <details>: it opens from the keyboard and works
 * without JavaScript. The section is printed only when there are questions.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rsh_faq = rsh_faq();

if ( ! $rsh_faq ) {
	return;
}
?>
<section id="faq" class="rsh-faq" aria-labelledby="rsh-faq-ttl">
	<div class="rsh-wrap rsh-faq__in">
		<h2 class="rsh-faq__ttl" id="rsh-faq-ttl" data-rsh-reveal><?php rsh_the_text( 'faq_ttl' ); ?></h2>

		<div class="rsh-faq__list">
			<?php foreach ( $rsh_faq as $rsh_item ) : ?>
				<details class="rsh-faq__item">
					<summary class="rsh-faq__q">
						<span><?php echo esc_html( $rsh_item['q'] ); ?></span>
						<span class="rsh-faq__plus" aria-hidden="true"></span>
					</summary>
					<div class="rsh-faq__a">
						<?php
						echo wp_kses(
							wpautop( esc_html( $rsh_item['a'] ) ),
							array(
								'p'  => array(),
								'br' => array(),
							)
						);
						?>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
