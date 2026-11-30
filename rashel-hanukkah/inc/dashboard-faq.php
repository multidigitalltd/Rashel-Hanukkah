<?php
/**
 * The dashboard's "questions and answers" tab. Loaded in the admin only.
 *
 * A plain form without scripts: every saved question is a row, three empty
 * rows wait at the end for new ones, and a position number reorders.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Empty rows offered for new questions. */
const RSH_FAQ_SPARE_ROWS = 3;

/**
 * One row of the form.
 *
 * @param int    $index    Row index in the form.
 * @param string $question Question, empty for a spare row.
 * @param string $answer   Answer.
 * @return void
 */
function rsh_dashboard_faq_row( $index, $question, $answer ) {
	$number = $index + 1;
	$id     = 'rsh-faq-' . $index;
	?>
	<fieldset class="rsh-faq-row">
		<legend>
			<?php
			/* translators: %d: number of the question. */
			echo esc_html( sprintf( '' === $question ? __( 'שאלה חדשה (%d)', 'rashel-hanukkah' ) : __( 'שאלה %d', 'rashel-hanukkah' ), $number ) );
			?>
		</legend>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>-q"><?php esc_html_e( 'השאלה', 'rashel-hanukkah' ); ?></label>
			<input type="text" class="large-text" id="<?php echo esc_attr( $id ); ?>-q" name="rsh[faq][<?php echo esc_attr( (string) $index ); ?>][q]" value="<?php echo esc_attr( $question ); ?>" maxlength="200">
		</p>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>-a"><?php esc_html_e( 'התשובה', 'rashel-hanukkah' ); ?></label>
			<textarea class="large-text" rows="4" id="<?php echo esc_attr( $id ); ?>-a" name="rsh[faq][<?php echo esc_attr( (string) $index ); ?>][a]" maxlength="1500"><?php echo esc_textarea( $answer ); ?></textarea>
		</p>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>-pos"><?php esc_html_e( 'מיקום ברשימה', 'rashel-hanukkah' ); ?></label>
			<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>-pos" name="rsh[faq][<?php echo esc_attr( (string) $index ); ?>][pos]" value="<?php echo esc_attr( (string) ( $number * 10 ) ); ?>" min="0" max="10000" step="1">
		</p>
	</fieldset>
	<?php
}

/**
 * The "questions and answers" tab.
 *
 * @return void
 */
function rsh_dashboard_faq() {
	$items = rsh_faq();
	?>
	<p><?php esc_html_e( 'השאלות מוצגות בדף הנחיתה, לפני טופס הייעוץ, לפי הסדר כאן. כשאין שאלות, המקטע אינו מוצג בעמוד.', 'rashel-hanukkah' ); ?></p>
	<ul class="ul-disc">
		<li><?php esc_html_e( 'להוספה: ממלאים שאלה ותשובה באחת השורות הריקות שבסוף, ושומרים. אחרי השמירה נפתחות שורות ריקות חדשות.', 'rashel-hanukkah' ); ?></li>
		<li><?php esc_html_e( 'למחיקה: מרוקנים גם את השאלה וגם את התשובה, ושומרים.', 'rashel-hanukkah' ); ?></li>
		<li><?php esc_html_e( 'לשינוי סדר: משנים את המספר ב"מיקום ברשימה". מספר קטן מופיע קודם.', 'rashel-hanukkah' ); ?></li>
		<li><?php esc_html_e( 'שורה ריקה בתשובה פותחת פסקה חדשה. הכותרת של המקטע נערכת בלשונית "טקסטים".', 'rashel-hanukkah' ); ?></li>
	</ul>
	<?php
	foreach ( $items as $index => $item ) {
		rsh_dashboard_faq_row( $index, $item['q'], $item['a'] );
	}

	$spare = min( RSH_FAQ_SPARE_ROWS, RSH_FAQ_MAX - count( $items ) );

	for ( $extra = 0; $extra < $spare; $extra++ ) {
		rsh_dashboard_faq_row( count( $items ) + $extra, '', '' );
	}
}

/**
 * Store a submitted list of questions and log that it changed.
 *
 * @param array<string, mixed> $input Submitted values, unslashed.
 * @return bool True when a row was refused.
 */
function rsh_dashboard_save_faq( array $input ) {
	$result = rsh_validate_faq( $input );

	if ( rsh_faq() !== $result['values'] || ! is_array( get_option( 'rsh_faq', null ) ) ) {
		update_option( 'rsh_faq', $result['values'], false );
		rsh_audit( 'faq', 0, (string) count( $result['values'] ) );
	}

	return $result['refused'];
}
