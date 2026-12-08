<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package Zeejay_Payment_Methods_By_Role
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'zjspm_denied' );
delete_option( 'zjspm_installed_at' );
delete_metadata( 'user', 0, 'zjspm_review_dismissed', '', true );
delete_metadata( 'user', 0, 'zjspm_review_snoozed_until', '', true );
