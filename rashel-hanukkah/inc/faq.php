<?php
/**
 * Questions and answers: a list the office edits in the dashboard, shown near
 * the bottom of the landing page. With no questions the section is not
 * printed at all.
 *
 * Stored in the option "rsh_faq" as a list of question and answer pairs,
 * plain text only. Until the office saves the list for the first time, the
 * page shows the questions the client supplied (rsh_default_faq()); a saved
 * list, even an empty one, replaces them.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Most questions the list may hold. */
const RSH_FAQ_MAX = 30;

/**
 * The client's questions and answers, in their wording and order.
 *
 * @return list<array{q:string, a:string}>
 */
function rsh_default_faq() {
	return array(
		array(
			'q' => 'אין לי ניסיון בתחום. הקורסים מתאימים גם לי?',
			'a' => "בהחלט. הקורסים בנויים שלב אחרי שלב, מהיסוד.\nאם יש לך אהבה לתחום וקצת סבלנות – הקורסים שלנו בדיוק בשבילך.\nבשיחת ייעוץ נשמח לעזור לך למצוא הקורס שמתאים לך ביותר.",
		),
		array(
			'q' => 'לכמה זמן הקורס פתוח לצפייה?',
			'a' => 'למשך שנתיים. יש לך זמן ללמוד, ליישם ולחזור לשיעורים גם כשתרצי לרענן את הידע בכל זמן שתרצי.',
		),
		array(
			'q' => 'מה מקבלים בכל קורס?',
			'a' => "שיעורים מצולמים עם הדגמות, טכניקות והסברים מעשיים בתחום שבחרת.\nבקורסי הקולינריה תקבלי גם מתכונים, ולכל קורס מצורפים הבונוסים המפורטים בתוכנית שלו.",
		),
		array(
			'q' => 'אפשר לשלם בתשלומים?',
			'a' => 'כן, אפשר לפרוס את התשלום לעד 12 תשלומים',
		),
		array(
			'q' => 'איך אדע איזה קורס הכי מתאים לי?',
			'a' => "הצוות שלנו כאן בדיוק בשביל זה ואת מקבלת מאיתנו במתנה שיחת ייעוץ וההתאמה עם יועצת לימודים.\nהשאירי פרטים בטופס שבהמשך או התקשרי ל־054-9420423",
		),
		array(
			'q' => 'אפשר להפוך את מה שאלמד למקור הכנסה?',
			'a' => 'הידע והטכניקות בקורס יכולים לשמש אותך גם בעבודה ובהזמנות ללקוחות. התרגול שלך הוא חלק מהדרך — ככל שתיישמי ותצברי ניסיון, תוכלי לבנות ביטחון ולהציע את התוצרים שלך למכירה',
		),
	);
}

/**
 * The questions and answers, in order: the saved list, or the client's
 * questions while nothing was saved yet.
 *
 * @return list<array{q:string, a:string}>
 */
function rsh_faq() {
	$stored = get_option( 'rsh_faq', null );
	$items  = array();

	foreach ( is_array( $stored ) ? $stored : rsh_default_faq() as $item ) {
		if ( is_array( $item ) && is_string( $item['q'] ?? null ) && is_string( $item['a'] ?? null ) && '' !== $item['q'] && '' !== $item['a'] ) {
			$items[] = array(
				'q' => $item['q'],
				'a' => $item['a'],
			);
		}
	}

	return $items;
}

/**
 * Clean a submitted list of questions. Rows are ordered by their position
 * number, then by the order they were sent in; a row with neither a question
 * nor an answer is dropped; a row with only one of the two is refused.
 *
 * @param array<string, mixed> $input Submitted values, unslashed.
 * @return array{values: list<array{q:string, a:string}>, refused: bool}
 */
function rsh_validate_faq( array $input ) {
	$rows    = isset( $input['faq'] ) && is_array( $input['faq'] ) ? array_values( $input['faq'] ) : array();
	$sorted  = array();
	$refused = false;

	foreach ( $rows as $index => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$question = is_string( $row['q'] ?? null ) ? mb_substr( trim( sanitize_text_field( $row['q'] ) ), 0, 200 ) : '';
		$answer   = is_string( $row['a'] ?? null ) ? mb_substr( trim( sanitize_textarea_field( $row['a'] ) ), 0, 1500 ) : '';

		if ( '' === $question && '' === $answer ) {
			continue;
		}

		if ( '' === $question || '' === $answer ) {
			$refused = true;
			continue;
		}

		$position = is_scalar( $row['pos'] ?? null ) && is_numeric( $row['pos'] ) ? (int) $row['pos'] : 1000;
		$sorted[] = array( $position, $index, $question, $answer );
	}

	usort( $sorted, static fn( $one, $two ) => array( $one[0], $one[1] ) <=> array( $two[0], $two[1] ) );

	if ( count( $sorted ) > RSH_FAQ_MAX ) {
		$sorted  = array_slice( $sorted, 0, RSH_FAQ_MAX );
		$refused = true;
	}

	$values = array();

	foreach ( $sorted as $row ) {
		$values[] = array(
			'q' => $row[2],
			'a' => $row[3],
		);
	}

	return array(
		'values'  => $values,
		'refused' => $refused,
	);
}

/**
 * FAQPage structured data for the landing page, so search engines can show
 * the questions with the result.
 *
 * @return void
 */
function rsh_faq_schema() {
	$items = rsh_is_landing() ? rsh_faq() : array();

	if ( ! $items ) {
		return;
	}

	$entities = array();

	foreach ( $items as $item ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $item['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $item['a'],
			),
		);
	}

	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);

	wp_print_inline_script_tag( (string) wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), array( 'type' => 'application/ld+json' ) );
}
add_action( 'wp_head', 'rsh_faq_schema', 6 );
