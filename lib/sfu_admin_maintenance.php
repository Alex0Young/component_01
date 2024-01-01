<?php

/**
 * Maintenance Actions Page in Dashboard Area of Plugin
 *
 * This file contains functions related to Maintenance Actions page of plugin's
 * Dashboard area.
 *
 * @link /lib/sfu_admin_maintenance.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 3.7.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Display the Maintenance Actions Page.
 *
 * This function displays the Maintenance Actions page of the plugin's Dashboard
 * area.
 *
 * @since 3.3.1
 *
 * @param string $message Optional. A message to display on top of the page.
 *
 * @return string The HTML output of the plugin's Maintenance Actions Dashboard
 *         page.
 */
function sfu_maintenance_actions($message = '') {
	if ( !current_user_can( 'manage_options' ) ) return sfu_manage_mainmenu();

	$siteurl = site_url();
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	
	$maintenance_options = get_option( "sfu_maintenance_options", array() );
	
	$echo_str = '<div class="wrap sfu-maintenance-page">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t");
	if ( $message != '' ) {
		$echo_str .= "\n\t".'<div class="updated">';
		$echo_str .= "\n\t\t".'<p>'.sfu_sanitize_simple_html($message).'</p>';
		$echo_str .= "\n\t".'</div>';
	}
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= sfu_generate_dashboard_menu("\n\t\t", "Maintenance Actions");
	//maintenance actions
	$echo_str .= "\n\t\t".'<h3 style="margin-bottom: 10px;">'.esc_html__('Database Actions', 'simple-file-upload').'</h3>';
	$echo_str .= "\n\t\t".'<table class="form-table">';
	$echo_str .= "\n\t\t\t".'<tbody>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$sfu_maintenance_nonce = wp_create_nonce("sfu_maintenance_actions");
	$sfu_downloadfile_nonce = wp_create_nonce('sfu_download_file_invoker');
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=sync_db&amp;nonce='.$sfu_maintenance_nonce.'&amp;c='.$admin_nonce).'" class="button" title="'.esc_html__('Update database to reflect current status of files', 'simple-file-upload').'">'.esc_html__('Sync Database', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Update database to reflect current status of files.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="" class="button" title="'.esc_html__('Clean database log', 'simple-file-upload').'" onclick="sfu_cleanlog_selector_toggle(true); return false;">'.esc_html__('Clean Log', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Clean-up database log, either all or of specific period, including file information, user data and optionally the files.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr class="sfu_cleanlog_tr">';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row"></th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label>'.esc_html__('Select Clean-Up Period', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<select id="sfu_cleanlog_period" onchange="sfu_cleanlog_period_changed();">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="older_than_date">'.esc_html__('Clean-up log older than date', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="older_than_period">'.esc_html__('Clean-up log older than period', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="between_dates">'.esc_html__('Clean-up log between dates', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="all">'.esc_html__('Clean-up all log', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</select>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu_selectdate_container">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<label>'.esc_html__('Select date', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_cleanlog_dateold" type="text" />';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu_selectperiod_container">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<label>'.esc_html__('Select period', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_cleanlog_periodold" type="number" min="1" />';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<select id="sfu_cleanlog_periodtype">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<option value="days">'.esc_html__('days', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<option value="months">'.esc_html__('months', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<option value="years">'.esc_html__('years', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'</select>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu_selectdates_container">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<label>'.esc_html__('Select period from', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_cleanlog_datefrom" type="text" />';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<label>'.esc_html__('back to', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_cleanlog_dateto" type="text" />';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu_includefiles_container">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<label for="sfu_includefiles">'.esc_html__('Clean-up also affected files', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_includefiles" type="checkbox" />';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu_buttons_container">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<a href="" class="button" title="'.esc_html__('Close', 'simple-file-upload').'" onclick="sfu_cleanlog_selector_toggle(false); return false;">'.esc_html__('Close', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<a href="" class="button sfu_cleanlog_proceed" title="'.esc_html__('Proceed to log clean-up', 'simple-file-upload').'" onclick="if (sfu_cleanlog_selector_checkproceed()) return true; else return false; ">'.esc_html__('Proceed', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<span class="sfu_cleanlog_error hidden">'.esc_html__('Error', 'simple-file-upload').'</span>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<input id="sfu_cleanlog_href" type="hidden" value="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=clean_log_ask&amp;nonce='.$sfu_maintenance_nonce.'&amp;c='.$admin_nonce).'" />';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=purge_data_ask&amp;nonce='.$sfu_maintenance_nonce.'&amp;c='.$admin_nonce).'" class="button" title="'.esc_html__('Remove all plugin data from website', 'simple-file-upload').'" style="color:red;">'.esc_html__('Purge All Data', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Purge all plugin options and tables from database, as well as any session data. The plugin will be deactivated after this action.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';
	$echo_str .= "\n\t".'</div>';
	//export actions
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<h3 style="margin-bottom: 10px;">'.esc_html__('Export Actions', 'simple-file-upload').'</h3>';
	$echo_str .= "\n\t\t".'<table class="form-table">';
	$echo_str .= "\n\t\t\t".'<tbody>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="javascript:sfu_download_file(\'exportdata\', 1);" class="button" title="'.esc_html__('Export uploaded file data', 'simple-file-upload').'">'.esc_html__('Export Uploaded File Data', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t\t".'<input id="sfu_download_file_nonce" type="hidden" value="'.esc_attr($sfu_downloadfile_nonce).'" />';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Export uploaded valid file data, together with any userdata fields, to a comma-separated text file.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'<div id="sfu_file_download_container_1" style="display: none;"></div>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';
	//debugging actions
	$debug_logging = ( isset($maintenance_options["debug_logging"]) ? $maintenance_options["debug_logging"] === true : false );
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<h3 style="margin-bottom: 10px;">'.esc_html__('Debugging', 'simple-file-upload').'</h3>';
	$echo_str .= "\n\t\t".'<table class="form-table">';
	$echo_str .= "\n\t\t\t".'<tbody>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action='.( $debug_logging ? 'debuglogging_off': 'debuglogging_on' ).'&amp;nonce='.$sfu_maintenance_nonce.'&amp;c='.$admin_nonce).'" class="button" title="'.( $debug_logging ? esc_html__('Deactivate debug logging', 'simple-file-upload'): esc_html__('Activate debug logging', 'simple-file-upload') ).'">'.( $debug_logging ? esc_html__('Deactivate Debug Logging', 'simple-file-upload'): esc_html__('Activate Debug Logging', 'simple-file-upload') ).'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	if ( $debug_logging )
		$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Debug logging is active. Debug data are logged.', 'simple-file-upload').'</label>';
	else
		$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Debug logging is not active. Activate it, so that debug data are logged.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$debuglog_exists = file_exists(sfu_debug_log_filepath());
	$debuglog_size = ( $debuglog_exists ? filesize(sfu_debug_log_filepath()) : 0 );
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="javascript:sfu_download_file(\'debuglog\', 1);" class="button'.( $debuglog_exists ? '' : ' disabled' ).'" title="'.esc_html__('Download debug log data', 'simple-file-upload').'">'.esc_html__('Download Debug Log Data', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Download the file containing the debug logging data.', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=reset_debuglog&amp;nonce='.$sfu_maintenance_nonce.'&amp;c='.$admin_nonce).'" class="button'.( $debuglog_exists ? '' : ' disabled' ).'" title="'.esc_html__('Reset debug log data', 'simple-file-upload').'">'.esc_html__('Reset Debug Log Data', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html(sprintf(__('Clear the debug log file data. The file currently has %s.', 'simple-file-upload'), sfu_human_filesize($debuglog_size))).'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';
	$echo_str .= "\n\t".'</div>';
	$handler = 'function() { sfu_cleanlog_initialize_elements(); }';
	$echo_str .= "\n\t".'<script type="text/javascript">if(window.addEventListener) { window.addEventListener("load", '.$handler.', false); } else if(window.attachEvent) { window.attachEvent("onload", '.$handler.'); } else { window["onload"] = '.$handler.'; }</script>';
	$echo_str .= "\n".'</div>';
	
	return $echo_str;
}

/**
 * Check and Execute Database Synchronization.
 *
 * This function performs security checks whether database synchronization can
 * be executed and then executes this operation.
 *
 * @since 4.6.0
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 *
 * @return int The number of records affected by synchronization.
 */
function sfu_sync_database_controller($nonce) {
	if ( !current_user_can( 'manage_options' ) ) return -1;
	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return -1;
	
	return sfu_sync_database();
}

/**
 * Prepare Data for Log Cleaning.
 *
 * This function prepares data for executing log cleaning operation.
 *
 * @since 4.6.0
 *
 * @param string $data An encoded string containing information about what
 *        records to clean.
 *
 * @return array An array containing log cleaning data.
 */
function sfu_clean_log_parse_data($data) {
	$ret = array( "result" => true );
	$data_array = explode(":", $data);
	if ( count($data_array) == 0 ) $ret["result"] = false;
	elseif ( $data_array[0] == "00" || $data_array[0] == "01" ) {
		$ret["code"] = "0";
		$ret["include_files"] = ( substr($data_array[0], 1, 1) == "1" );
		if ( count($data_array) != 2 || strlen($data_array[1]) != 8 ) $ret["result"] = false;
		else {
			$ret["dateold"] = strtotime(substr($data_array[1], 0, 4)."-".substr($data_array[1], 4, 2)."-".substr($data_array[1], 6, 2)." 00:00");
			if ( $ret["dateold"] > time() ) $ret["result"] = false;
		}
	}
	elseif ( $data_array[0] == "10" || $data_array[0] == "11" ) {
		$ret["code"] = "1";
		$ret["include_files"] = ( substr($data_array[0], 1, 1) == "1" );
		if ( count($data_array) != 3 ) $ret["result"] = false;
		else {
			$ret["periodold"] = (int)$data_array[1];
			if ( $ret["periodold"] <= 0 ) $ret["result"] = false;
			elseif ( $data_array[2] == 'd' ) $ret["periodtype"] = 'days';
			elseif ( $data_array[2] == 'm' ) $ret["periodtype"] = 'months';
			elseif ( $data_array[2] == 'y' ) $ret["periodtype"] = 'years';
			else $ret["result"] = false;
		}
	}
	elseif ( $data_array[0] == "20" || $data_array[0] == "21" ) {
		$ret["code"] = "2";
		$ret["include_files"] = ( substr($data_array[0], 1, 1) == "1" );
		if ( count($data_array) != 3 || strlen($data_array[1]) != 8 || strlen($data_array[2]) != 8 ) $ret["result"] = false;
		$ret["datefrom"] = strtotime(substr($data_array[1], 0, 4)."-".substr($data_array[1], 4, 2)."-".substr($data_array[1], 6, 2)." 00:00");
		if ( $ret["datefrom"] > time() ) $ret["result"] = false;
		else {
			$ret["dateto"] = strtotime(substr($data_array[2], 0, 4)."-".substr($data_array[2], 4, 2)."-".substr($data_array[2], 6, 2)." 00:00");
			if ( $ret["dateto"] > $ret["datefrom"] ) $ret["result"] = false;
		}
	}
	elseif ( $data_array[0] == "30" || $data_array[0] == "31" ) {
		$ret["code"] = "3";
		$ret["include_files"] = ( substr($data_array[0], 1, 1) == "1" );
		if ( count($data_array) != 1 ) $ret["result"] = false;
	}
	else $ret["result"] = false;
	
	return $ret;
}

/**
 * Prepare Query for Log Cleaning.
 *
 * This function prepares the SQL WHERE clause of the query for log cleaning.
 *
 * @since 4.9.1
 *
 * @param array $data An array containing log cleaning data.
 *
 * @return string An SQL WHERE clause that defines which database records will
 *         be affected by log cleaning operation.
 */
function sfu_clean_log_where_query($data) {
	$query = "";
	if ( $data["code"] == "0" ) $query = " WHERE date_from < '".date('Y-m-d H:i:s', $data["dateold"])."'";
	elseif ( $data["code"] == "1" ) {
		$date = strtotime(date('Y-m-d', strtotime('-'.$data["periodold"].' '.$data["periodtype"]))." 00:00");
		$query = " WHERE date_from < '".date('Y-m-d H:i:s', $date)."'";
	}
	elseif ( $data["code"] == "2" ) $query = " WHERE date_from < '".date('Y-m-d H:i:s', $data["datefrom"] + 86400)."' AND date_from >= '".date('Y-m-d H:i:s', $data["dateto"])."'";
	
	return $query;
}

/**
 * Confirm Log Cleaning Operation.
 *
 * This function shows a page to confirm log cleaning operation.
 *
 * @since 3.3.1
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 * @param string $data_enc An encoded string containing information about what
 *        records to clean.
 *
 * @return string The HTML code of the confirmation page.
 */
function sfu_clean_log_prompt($nonce, $data_enc) {
	global $wpdb;
	$table_name1 = $wpdb->prefix . "sfu_log";
	$siteurl = site_url();

	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !current_user_can( 'manage_options' ) || !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return sfu_maintenance_actions();
	//parse data
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	$data = sfu_clean_log_parse_data(sanitize_text_field($data_enc));
	if ( $data["result"] == false ) return sfu_maintenance_actions();

	$echo_str = "\n".'<div class="wrap">';
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=maintenance_actions&amp;c='.$admin_nonce).'" class="button" title="'.esc_html__('go back', 'simple-file-upload').'">'.esc_html__('Go back', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<h2 style="margin-bottom: 10px;">'.esc_html__('Clean Database Log', 'simple-file-upload').'</h2>';
	$echo_str .= "\n\t".'<form enctype="multipart/form-data" name="clean_log" id="clean_log" method="post" action="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload').'" class="validate">';
	$nonce = wp_nonce_field('sfu_clean_log', '_wpnonce', false, false);
	$nonce_ref = wp_referer_field(false);
	$echo_str .= "\n\t\t".$nonce;
	$echo_str .= "\n\t\t".$nonce_ref;
	$echo_str .= "\n\t\t".'<input type="hidden" name="c" value="'.$admin_nonce.'" />';
	$echo_str .= "\n\t\t".'<input type="hidden" name="action" value="clean_log">';
	$echo_str .= "\n\t\t".'<input type="hidden" name="data" value="'.esc_attr($data_enc).'">';
	if ( $data["include_files"] ) {
		if ( $data["code"] == "0" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all files uploaded <b>before %s</b> together with associated records kept by the plugin in the database (like file metadata and userdata).', 'simple-file-upload'), 'b'), date("Y-m-d", $data["dateold"])).'</label><br/>';
		elseif ( $data["code"] == "1" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all files uploaded <b>%s ago or older</b> together with associated records kept by the plugin in the database (like file metadata and userdata).', 'simple-file-upload'), 'b'), esc_html($data["periodold"].' '.$data["periodtype"])).'</label><br/>';
		elseif ( $data["code"] == "2" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all files uploaded <b>between %s and %s</b> together with associated records kept by the plugin in the database (like file metadata and userdata).', 'simple-file-upload'), 'b'), date("Y-m-d", $data["datefrom"]), date("Y-m-d", $data["dateto"])).'</label><br/>';
		else
			$echo_str .= "\n\t\t".'<label>'.sfu_sanitize_simple_html(__('This will erase <b>ALL</b> files and associated records kept by the plugin in the database (like file metadata and userdata).', 'simple-file-upload'), 'b').'</label><br/>';
		$affected_recs = $wpdb->get_results("SELECT * FROM $table_name1".sfu_clean_log_where_query($data));
		$affected_files = sfu_get_valid_affected_files($affected_recs);
		$echo_str .= "\n\t\t".'<br/><div class="sfu_cleanlog_files">';
		$echo_str .= "\n\t\t\t".'<div>';
		$echo_str .= "\n\t\t\t\t".'<label style="vertical-align: middle;">'.sprintf(sfu_sanitize_simple_html(__('<b>%s</b> files will be deleted', 'simple-file-upload'), 'b'), count($affected_files)).'</label>';
		$echo_str .= "\n\t\t\t\t".'<button id="sfu_cleanlog_prompt_button" onclick="document.querySelector(\'.sfu_cleanlog_files\').classList.toggle(\'visible\');return false;" style="vertical-align: middle;"></button>';
		$echo_str .= "\n\t\t\t".'</div>';
		$echo_str .= "\n\t\t\t".'<div id="sfu_cleanlog_prompt_list" style="margin-top:10px;">';
		$echo_str .= "\n\t\t\t\t".'<textarea readonly="readonly" style="width:250px; height:150px; overflow:scroll; white-space:pre; resize:both;">';
		foreach ( $affected_files as $file ) {
			$echo_str .= esc_html($file)."\n";
		}
		$echo_str .= "\n\t\t\t\t".'</textarea>';
		$echo_str .= "\n\t\t\t".'</div>';
		$echo_str .= "\n\t\t".'</div>';
		$echo_str .= "\n\t\t".'<br/><label>'.esc_html__('Are you sure that you want to continue?', 'simple-file-upload').'</label><br/>';
		$echo_str .= "\n\t\t".'<style>';
		$echo_str .= "\n\t\t".'.sfu_cleanlog_files button:before { content: "'.esc_html__('Click to see affected files', 'simple-file-upload').'"; } ';
		$echo_str .= "\n\t\t".'.sfu_cleanlog_files.visible button:before { content: "'.esc_html__('Close list', 'simple-file-upload').'"; } ';
		$echo_str .= "\n\t\t".'.sfu_cleanlog_files #sfu_cleanlog_prompt_list { display: none; } ';
		$echo_str .= "\n\t\t".'.sfu_cleanlog_files.visible #sfu_cleanlog_prompt_list { display: block; } ';
		$echo_str .= "\n\t\t".'</style>';
	}
	else {
		if ( $data["code"] == "0" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all records <b>before %s</b> kept by the plugin in the database (like file metadata and userdata, however files uploaded by the plugin will be maintained). Are you sure that you want to continue?', 'simple-file-upload'), 'b'), date("Y-m-d", $data["dateold"])).'</label><br/>';
		elseif ( $data["code"] == "1" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all records <b>older than %s</b> kept by the plugin in the database (like file metadata and userdata, however files uploaded by the plugin will be maintained). Are you sure that you want to continue?', 'simple-file-upload'), 'b'), esc_html($data["periodold"].' '.$data["periodtype"])).'</label><br/>';
		elseif ( $data["code"] == "2" )
			$echo_str .= "\n\t\t".'<label>'.sprintf(sfu_sanitize_simple_html(__('This will erase all records <b>between %s and %s</b> kept by the plugin in the database (like file metadata and userdata, however files uploaded by the plugin will be maintained). Are you sure that you want to continue?', 'simple-file-upload'), 'b'), date("Y-m-d", $data["datefrom"]), date("Y-m-d", $data["dateto"])).'</label><br/>';
		else
			$echo_str .= "\n\t\t".'<label>'.sfu_sanitize_simple_html(__('This will erase <b>ALL</b> records kept by the plugin in the database (like file metadata and userdata, however files uploaded by the plugin will be maintained). Are you sure that you want to continue?', 'simple-file-upload'), 'b').'</label><br/>';
	}
	$echo_str .= "\n\t\t".'<p class="submit">';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Yes">'.esc_html__('Yes', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Cancel">'.esc_html__('Cancel', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t".'</p>';
	$echo_str .= "\n\t".'</form>';
	$echo_str .= "\n".'</div>';
	return $echo_str;
}

/**
 * Execute Log Cleaning.
 *
 * This function cleans the database log based on criteria selected by the
 * admin.
 *
 * @since 3.3.1
 *
 * @redeclarable
 *
 * @return array An array containing the number of records and files affected by
 *         cleaning operation.
 */
function sfu_clean_log() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;

	if ( !current_user_can( 'manage_options' ) ) return array( "recs_count" => -1, "files_count" => -1 );
	if ( !check_admin_referer('sfu_clean_log') ) return array( "recs_count" => -1, "files_count" => -1 );
	
	$recs_count = 0;
	$files_count = 0;
	if ( isset($_POST['data']) && isset($_POST['submit']) && $_POST['submit'] == "Yes" ) {
		$data = sfu_clean_log_parse_data(sanitize_text_field($_POST['data']));
		if ( $data["result"] ) {
			$table_name1 = $wpdb->prefix . "sfu_log";
			$table_name2 = $wpdb->prefix . "sfu_userdata";
			//$table_name3 = $wpdb->prefix . "sfu_dbxqueue";

			$affected_files = array();
			if ( $data["include_files"] ) {
				$affected_recs = $wpdb->get_results("SELECT * FROM $table_name1".sfu_clean_log_where_query($data));
				$affected_files = sfu_get_valid_affected_files($affected_recs);
			}
			$query1 = "DELETE FROM $table_name1";
			$query2 = "DELETE FROM $table_name2";
			//$query3 = "DELETE FROM $table_name3";
			if ( $data["code"] == "0" ) {
				$query1 .= " WHERE date_from < '".date('Y-m-d H:i:s', $data["dateold"])."'";
				$query2 .= " WHERE date_from < '".date('Y-m-d H:i:s', $data["dateold"])."'";
			}
			elseif ( $data["code"] == "1" ) {
				$date = strtotime(date('Y-m-d', strtotime('-'.$data["periodold"].' '.$data["periodtype"]))." 00:00");
				$query1 .= " WHERE date_from < '".date('Y-m-d H:i:s', $date)."'";
				$query2 .= " WHERE date_from < '".date('Y-m-d H:i:s', $date)."'";
			}
			elseif ( $data["code"] == "2" ) {
				$query1 .= " WHERE date_from < '".date('Y-m-d H:i:s', $data["datefrom"] + 86400)."' AND date_from >= '".date('Y-m-d H:i:s', $data["dateto"])."'";
				$query2 .= " WHERE date_from < '".date('Y-m-d H:i:s', $data["datefrom"] + 86400)."' AND date_from >= '".date('Y-m-d H:i:s', $data["dateto"])."'";
			}
			$recs_count = $wpdb->query($query1);
			$recs_count += $wpdb->query($query2);
			//$recs_count += $wpdb->query($query3);
			
			//delete affected files
			foreach( $affected_files as $file ) {
				sfu_unlink($file, "sfu_clean_log");
				if ( !sfu_file_exists($file, "sfu_clean_log") ) $files_count ++;
			}
		}
	}
	
	return array( "recs_count" => $recs_count, "files_count" => $files_count );
}



/**
 * Confirm Purge of Data Operation.
 *
 * This function shows a page to confirm purge of data operation. Purge
 * operation deletes all plugin data from the website.
 *
 * @since 4.9.1
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 *
 * @return string The HTML code of the confirmation page.
 */
function sfu_purge_data_prompt($nonce) {
	$siteurl = site_url();

	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !current_user_can( 'manage_options' ) || !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return sfu_maintenance_actions();
	
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');

	$echo_str = "\n".'<div class="wrap">';
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=maintenance_actions&amp;c='.$admin_nonce).'" class="button" title="'.esc_html__('go back', 'simple-file-upload').'">'.esc_html__('Go back', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<h2 style="margin-bottom: 10px;">'.esc_html__('Purge All Data', 'simple-file-upload').'</h2>';
	$echo_str .= "\n\t".'<form enctype="multipart/form-data" name="purge_data" id="purge_data" method="post" action="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload').'" class="validate">';
	$nonce = wp_nonce_field('sfu_purge_data', '_wpnonce', false, false);
	$nonce_ref = wp_referer_field(false);
	$echo_str .= "\n\t\t".$nonce;
	$echo_str .= "\n\t\t".$nonce_ref;
	$echo_str .= "\n\t\t".'<input type="hidden" name="c" value="'.$admin_nonce.'" />';
	$echo_str .= "\n\t\t".'<input type="hidden" name="action" value="purge_data">';
	$echo_str .= "\n\t\t".'<label>'.esc_html__('This action will remove all plugin options and records from database, data stored in session and will dectivate the plugin. Use it only if you want to entirely remove the plugin from the website.', 'simple-file-upload').'</label><br/>';
	$echo_str .= "\n\t\t".'<br/><label>'.esc_html__('Are you sure you want to continue?', 'simple-file-upload').'</label><br/>';
	$echo_str .= "\n\t\t".'<p class="submit">';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Yes">'.esc_html__('Yes', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Cancel">'.esc_html__('Cancel', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t".'</p>';
	$echo_str .= "\n\t".'</form>';
	$echo_str .= "\n".'</div>';
	return $echo_str;
}

/**
 * Purge Plugin Data.
 *
 * This function deletes all plugin data from the website. It drops the tables
 * of the plugin from the database, it deletes all plugin options and all plugin
 * data stored in session and removes all notifications from comments db.
 *
 * @since 4.9.1
 *
 * @redeclarable
 *
 * @return bool Always true.
 */
function sfu_purge_data() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;

	if ( !current_user_can( 'manage_options' ) ) return;
	if ( !check_admin_referer('sfu_purge_data') ) return;
	
	if ( isset($_POST['submit']) && $_POST['submit'] == "Yes" ) {
		$all_options = array_keys(wp_load_alloptions());
		$all_session = ( isset($_SESSION) ? array_keys($_SESSION) : array() );
		$sfu_options = sfu_get_all_plugin_options();
		//first delete relevant db options
		foreach ( $all_options as $opt1 )
			foreach ( $sfu_options as $opt2 )
				if ( $opt2[2] && $opt2[1] == "db" ) {
					if (( substr($opt2[0], 0, 1) != "*" && substr($opt2[0], -1) != "*" && $opt1 == $opt2[0] ) ||
						( substr($opt2[0], 0, 1) != "*" && substr($opt2[0], -1) == "*" && substr($opt1, 0, strlen($opt2[0])) == substr($opt2[0], 0, -1) ) ||
						( substr($opt2[0], 0, 1) == "*" && substr($opt2[0], -1) != "*" && substr($opt1, -strlen($opt2[0])) == substr($opt2[0], 1) ) ||
						( substr($opt2[0], 0, 1) == "*" && substr($opt2[0], -1) == "*" && strpos($opt1, substr($opt2[0], 1, -1)) !== false ))
						delete_option($opt1);
				}
		//then delete relevant session data
		foreach ( $all_session as $opt1 )
			foreach ( $sfu_options as $opt2 )
				if ( $opt2[2] && $opt2[1] == "session" ) {
					if (( substr($opt2[0], 0, 1) != "*" && substr($opt2[0], -1) != "*" && $opt1 == $opt2[0] ) ||
						( substr($opt2[0], 0, 1) != "*" && substr($opt2[0], -1) == "*" && substr($opt1, 0, strlen($opt2[0])) == substr($opt2[0], 0, -1) ) ||
						( substr($opt2[0], 0, 1) == "*" && substr($opt2[0], -1) != "*" && substr($opt1, -strlen($opt2[0])) == substr($opt2[0], 1) ) ||
						( substr($opt2[0], 0, 1) == "*" && substr($opt2[0], -1) == "*" && strpos($opt1, substr($opt2[0], 1, -1)) !== false ))
						unset($_SESSION[$opt1]);
				}
		//then delete relevant tables
		$wpdb->query( "DROP TABLE IF EXISTS ".$wpdb->prefix."sfu_log" );
		$wpdb->query( "DROP TABLE IF EXISTS ".$wpdb->prefix."sfu_userdata" );
		$wpdb->query( "DROP TABLE IF EXISTS ".$wpdb->prefix."sfu_dbxqueue" );
		//then delete all notifications
		$wpdb->query( "DELETE FROM ".$wpdb->prefix."commentmeta WHERE comment_id IN (SELECT comment_ID FROM ".$wpdb->prefix."comments WHERE comment_type = 'sfunotification')" );
		$wpdb->query( "DELETE FROM ".$wpdb->prefix."comments WHERE comment_type = 'sfunotification'" );
		//then deactivate the plugin
		deactivate_plugins( plugin_basename( SFUPLUGIN_PLUGINFILE ) );
	}
	else return;
	
	return true;
}


/**
 * Update File Transfers.
 *
 * This function causes the file transfers manager to re-check the pending file
 * tranfers immediately.
 *
 * @since 4.6.0
 *
 * @redeclarable
 *
 * @param bool $clearfiles Optional. If it is true then all pending file
 *        transfers will be cleared.
 */
function sfu_process_all_transfers($clearfiles = false) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;
	if ( $clearfiles ) {
		$table_name1 = $wpdb->prefix . "sfu_log";
		$table_name3 = $wpdb->prefix . "sfu_dbxqueue";
		$wpdb->query('DELETE FROM '.$table_name3);
	}
	sfu_schedule_transfermanager(true);
}

/**
 * Check and Execute Reset of File Transfers.
 *
 * This function performs security checks whether reset of file transfers can be
 * executed and then executes this operation.
 *
 * @since 4.6.0
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 *
 * @return bool Always true.
 */
function sfu_reset_all_transfers_controller($nonce) {
	if ( !current_user_can( 'manage_options' ) ) return false;
	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return false;
	
	sfu_process_all_transfers();
	
	return true;
}

/**
 * Check and Execute Clear of File Transfers.
 *
 * This function performs security checks whether clear of file transfers can be
 * executed and then executes this operation.
 *
 * @since 4.6.0
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 *
 * @return bool Always true.
 */
function sfu_clear_all_transfers_controller($nonce) {
	if ( !current_user_can( 'manage_options' ) ) return false;
	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return false;
	
	sfu_process_all_transfers(true);
	
	return true;
}

/**
 * Toggle Debug Logging.
 *
 * This function activates or deactivate debug logging.
 *
 * @since 4.24.2
 *
 * @param bool $status The new status of debug logging, true or false.
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 */
function sfu_toggle_debug_logging($status, $nonce) {
	if ( !current_user_can( 'manage_options' ) ) return false;
	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return false;

	$maintenance_options = get_option( "sfu_maintenance_options", array() );
	
	if ( $status === true ) $maintenance_options["debug_logging"] = true;
	elseif ( $status === false ) $maintenance_options["debug_logging"] = false;
	else return;
	
	sfu_update_option( "sfu_maintenance_options", $maintenance_options );
}

/**
 * Reset Debug Log Data.
 *
 * This function clears the contents of debug log file, if it exists.
 *
 * @since 4.24.2
 *
 * @param string $nonce A string that verifies that the request came from
 *        Maintenance Actions page.
 */
function sfu_reset_debuglog_data($nonce) {
	if ( !current_user_can( 'manage_options' ) ) return false;
	$nonce = sanitize_text_field( wp_unslash ( $nonce ) );
	if ( !wp_verify_nonce($nonce, 'sfu_maintenance_actions') ) return false;

	$logfile = sfu_debug_log_filepath();
	if ( !file_exists($logfile) ) return;
	
	file_put_contents($logfile, "");
}

/**
 * Remove Waste Items From Options.
 *
 * This function retrieves any waste options and removes them. Waste options are
 * plugin options stored in Wordpress options table that are no longer used.
 *
 * @since 4.24.14
 *
 * @redeclarable
 */
function sfu_remove_waste_items_from_options() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$waste = sfu_update_waste_options();
	$affected = sfu_process_waste($waste);
	$message = ( $affected <= 0 ? __('No items affected', 'simple-file-upload') : sprintf(_n('%s item affected', '%s items affected', $affected, 'simple-file-upload'), $affected) );
	sfu_add_admin_notification(__('Completed cleaning database periodic action.', 'simple-file-upload').' '.$message, 'info', 'db_cleaning', __('Plugin maintenance.', 'simple-file-upload'), null, true);
}

/**
 * Update Waste Options.
 *
 * This function returns any waste options that need to be processed and it also
 * collects any new waste options that need to be processed in the future.
 *
 * Waste options are not processed immediately but after an amount of time. This
 * happens in order to ensure that they are no longer used. Such a case is
 * "sfu_queue_*" options. We do not know which of them are still used by running
 * upload scripts. For this reason, we collect and store a current list of them.
 * After a certain period of time, when we are certain that they are no longer
 * used (e.g. after 4 days, when session has surely expired), we retrieve the
 * list and we remove them.
 *
 * @since 4.24.14
 *
 * @redeclarable
 *
 * @global object $wpdb The database object.
 *
 * @return array An array of waste items that need to be processed.
 */
function sfu_update_waste_options() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;
	$table_name1 = $wpdb->prefix . "options";
	
	$ret = array();
	$maintenance_options = get_option( "sfu_maintenance_options", array() );
	$waste_options = sfu_arr_get_array_item($maintenance_options, "waste_options");
	$now = time();
	$changed = false;
	
	// process sfu_queue items
	$sfu_queue_waste = sfu_arr_get_array_item($waste_options, "sfu_queue");
	// get $process_time to check if there are any waste items that are ready
	// to be processed provided that process time has passed
	$process_time = ( isset($sfu_queue_waste["process_time"]) ? intval($sfu_queue_waste["process_time"]) : 0 );
	if ( $process_time > 0 && $now >= $process_time ) {
		$items = ( isset($sfu_queue_waste["items"]) ? trim($sfu_queue_waste["items"]) : "" );
		// if there are waste items then add then to the return list and clear
		// $waste_options
		if ( !empty($items) ) {
			$ret["sfu_queue"] = $items;
		}
		$waste_options["sfu_queue"] = array( "process_time" => 0, "items" => "" );
		$changed = true;
	}
	// get again any waste items from the database provided that any previous
	// waste has been processed
	if ( $process_time <= 0 || $now >= $process_time ) {
		$limit = intval(SFU_VAR("SFU_WASTE_BATCHSIZE"));
		$limit = ( $limit == 0 ? 500 : $limit );
		$items = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT GROUP_CONCAT(option_id ORDER BY option_id SEPARATOR ',') FROM $table_name1 WHERE option_name LIKE 'sfu_queue_%' LIMIT %d",
				$limit
			)
		);
		if ( $items !== null && !empty($items) ) {
			$process_after = intval(SFU_VAR("SFU_UPLOADWASTE_PROCESSAFTER"));
			$process_after = ( $process_after == 0 ? 4 : $process_after ) * 86400;
			$waste_options["sfu_queue"] = array( "process_time" => $now + $process_after, "items" => $items );
			$changed = true;
		}
	}
	
	// update sfu_maintenance_options if changes have been done
	if ( $changed ) {
		$maintenance_options["waste_options"] = $waste_options;
		sfu_update_option( "sfu_maintenance_options", $maintenance_options );
	}
	
	return $ret;
}

/**
 * Process Waste Items.
 *
 * This function removes a list of waste items from the database.
 *
 * @since 4.24.14
 *
 * @redeclarable
 *
 * @global object $wpdb The database object.
 *
 * @param array $waste The waste items.
 * @return integer The number of items removed from the database.
 */
function sfu_process_waste($waste) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;
	$table_name1 = $wpdb->prefix . "options";

	if ( !is_array($waste) || count($waste) == 0 ) return 0;
	
	$affected = 0;
	foreach ( $waste as $items ) {
		// we perform a validation of $items because we are using it directly
		// inside the query without $wpdb->prepare()
		if ( preg_match( "/[^[0-9,]/", $items ) === 0 ) {
			$affected += $wpdb->query("DELETE FROM $table_name1 WHERE option_id IN ($items)");
		}
	}
	
	return $affected;
}