<?php
/**
 * Audit log: who did what, and when (standard 15.1.4 and 15.2.3).
 *
 * One option ("rsh_audit"), newest first, never autoloaded. Entries name the
 * object and the changed fields only: never a value, a secret or a visitor's
 * personal data.
 *
 * The record has no screen: the owner removed the dashboard's log tab on
 * 2026-11-29. It is still written, because the standard requires it and it
 * is what answers "who exported the leads?" after an incident; it is read
 * from the database when needed.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Audit entries kept. */
const RSH_AUDIT_MAX = 1000;

/**
 * Record one action.
 *
 * @param string $action  Action key: settings, content, faq, media, secret, view, status, notes, export, delete, retention.
 * @param int    $target  Object ID (a lead), 0 for anything else.
 * @param string $details Short detail without personal data.
 * @return void
 */
function rsh_audit( $action, $target = 0, $details = '' ) {
	$log = get_option( 'rsh_audit', array() );
	$log = is_array( $log ) ? $log : array();

	array_unshift(
		$log,
		array(
			'at'      => gmdate( 'Y-m-d H:i:s' ),
			'user'    => get_current_user_id(),
			'action'  => sanitize_key( $action ),
			'target'  => (int) $target,
			'details' => mb_substr( (string) $details, 0, 300 ),
		)
	);

	update_option( 'rsh_audit', array_slice( $log, 0, RSH_AUDIT_MAX ), false );
}
