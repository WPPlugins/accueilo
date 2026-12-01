<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'accueilo_key' );
delete_option( 'accueilo_credit' );
