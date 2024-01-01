<?php

/**
 * Settings Page in Dashboard Area of Plugin
 *
 * This file contains functions related to Settings page of plugin's Dashboard
 * area.
 *
 * @link /lib/sfu_admin_settings.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Initialize Plugin's Settings.
 *
 * This function initializes the plugin's settings.
 *
 * @since 4.1.0
 *
 * @return array Array containing plugin settings and their default values.
 */
function sfu_settings_definitions() {
	$settings = array(
		"version" => array("number", "1.0"),
		"shortcode" => array("string", ""),
		"hashfiles" => array("number", ""),
		"basedir" => array("string", ""),
		"personaldata" => array("number", ""),
		"postmethod" => array("number", ""),
		"modsecurity" => array("number", ""),
		"userstatehandler" => array("number", "dboption"),
		"relaxcss" => array("number", ""),
		"admindomain" => array("number", ""),
		"mediacustom" => array("number", ""),
		"createthumbnails" => array("number", ""),
		"includeotherfiles" => array("number", ""),
		"altserver" => array("number", ""),
		"captcha_sitekey" => array("string", ""),
		"captcha_secretkey" => array("string", ""),
		"browser_permissions" => array("array", "")
	);
	/**
	 * Customize settings definitions.
	 *
	 * This filter allows extensions to add their own settings.
	 *
	 * @since 4.1.0
	 *
	 * @param array $settings Array containing plugin settings and their
	 *        default values.
	*/
	$settings = apply_filters("_sfu_settings_definitions", $settings);
	
	return $settings;
}

/**
 * Encode Plugin Settings.
 *
 * This function encodes the plugin settings array into a string.
 *
 * @since 2.1.3
 *
 * @param array $plugin_options The plugin settings.
 *
 * @return string The encoded plugin settings.
 */
function sfu_encode_plugin_options($plugin_options) {
	$settings = sfu_settings_definitions();
	$encoded_options = array();
	foreach ( $settings as $setting => $data ) {
		$encoded = $setting."=";
		if ( !isset($plugin_options[$setting]) ) $encoded .= $data[1];
		elseif ( $data[0] == "string" ) $encoded .= sfu_plugin_encode_string($plugin_options[$setting]);
		elseif ( $data[0] == "array" ) $encoded .= sfu_encode_array_to_string($plugin_options[$setting]);
		else $encoded .= $plugin_options[$setting];
		array_push($encoded_options, $encoded);
	}
	
	return implode(";", $encoded_options);
}

/**
 * Decode Plugin Settings.
 *
 * This function decodes the plugin settings string into an array.
 *
 * @since 2.1.3
 *
 * @global array $simple_file_upload_options Holds the plugin settings so
 *         that they do not need to be recalculated whenever
 *         sfu_decode_plugin_options() is called.
 *
 * @param string $encoded_options The encoded plugin settings.
 *
 * @return array The decoded plugin settings.
 */
function sfu_decode_plugin_options($encoded_options) {
	global $simple_file_upload_options;
	if ( !isset($simple_file_upload_options) || !is_array($simple_file_upload_options) ) {
		$plugin_options = array();
		$settings = sfu_settings_definitions();
		foreach ( $settings as $setting => $data )
			$plugin_options[$setting] = $data[1];

		$decoded_array = explode(';', $encoded_options);
		foreach ($decoded_array as $decoded_item) {
			if ( trim($decoded_item) != "" ) {
				list($item_key, $item_value) = explode("=", $decoded_item, 2);
				if ( isset($settings[$item_key]) ) {
					if ( $settings[$item_key][0] == "string" ) $plugin_options[$item_key] = sfu_plugin_decode_string($item_value);
					elseif ( $settings[$item_key][0] == "array" ) $plugin_options[$item_key] = sfu_decode_array_from_string($item_value);
					else $plugin_options[$item_key] = $item_value;
				}
			}
		}
		$simple_file_upload_options = $plugin_options;
	}
	else {
		$plugin_options = $simple_file_upload_options;
	}

	return $plugin_options;
}

/**
 * Display the Settings Page.
 *
 * This function displays the Settings page of the plugin's Dashboard area.
 *
 * @since 2.1.2
 *
 * @param string $message Optional. A message to display on top of the page.
 *
 * @return string The HTML output of the plugin's Settings Dashboard page.
 */
function sfu_manage_settings($message = '') {
	if ( !current_user_can( 'manage_options' ) ) return;

	/**
	 * Render The Current Value.
	 *
	 * Renders the current value of a setting.
	 *
	 * @param mixed $value The current value of the setting.
	 * @return string The HTML code of the rendered current value.
	 */
	$render_current_value = function($value) {
		$echo_str = '';
		if ( is_bool($value) ) {
			$echo_str = '<p style="cursor: text; font-size:9px; padding: 0px; margin: 0px; width: 95%; color: #AAAAAA;">'.esc_html__('Current value:', 'simple-file-upload').' <strong>'.($value ? esc_html__('Yes', 'simple-file-upload') : esc_html__('No', 'simple-file-upload') ).'</strong></p>';
		}
		else {
			$echo_str = '<p style="cursor: text; font-size:9px; padding: 0px; margin: 0px; width: 95%; color: #AAAAAA;">'.esc_html__('Current value:', 'simple-file-upload').' <strong>'.esc_html($value).'</strong></p>';
		}
		return $echo_str;
	};

	$siteurl = site_url();
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	
	// correctly escape text settings to avoid XSS
	$plugin_options['basedir'] = esc_attr($plugin_options['basedir']);
	
	$echo_str = '<div class="wrap">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t");
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= sfu_generate_dashboard_menu("\n\t\t", "Settings");
	$echo_str .= "\n\t\t".'<form enctype="multipart/form-data" name="editsettings" id="editsettings" method="post" action="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=edit_settings').'" class="validate">';
	$nonce = wp_nonce_field('sfu_edit_admin_settings', '_wpnonce', false, false);
	$nonce_ref = wp_referer_field(false);
	$echo_str .= "\n\t\t\t".$nonce;
	$echo_str .= "\n\t\t\t".$nonce_ref;
	$echo_str .= "\n\t\t\t".'<input type="hidden" name="c" value="'.$admin_nonce.'" />';
	$echo_str .= "\n\t\t\t".'<input type="hidden" name="action" value="edit_settings">';
	$echo_str .= "\n\t\t\t".'<table class="form-table">';
	$echo_str .= "\n\t\t\t\t".'<tbody>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<h3>'.esc_html__('General Settings', 'simple-file-upload').'</h3>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_hashfiles">'.esc_html__('Hash Files', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_hashfiles" id="sfu_hashfiles" type="checkbox"'.($plugin_options['hashfiles'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('Enables better control of uploaded files, but slows down performance when uploaded files are larger than 100MBytes', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['hashfiles'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_basedir">'.esc_html__('Base Directory', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_basedir" id="sfu_basedir" type="text" value="'.esc_attr($plugin_options['basedir']).'" />';
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['basedir']);
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_personaldata">'.esc_html__('Personal Data', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_personaldata" id="sfu_personaldata" type="checkbox"'.($plugin_options['personaldata'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('Enable this option if your website is subject to EU GDPR regulation and you want to define how to handle personal data', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['personaldata'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_userstatehandler">'.esc_html__('User State Handler', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<select name="sfu_userstatehandler" id="sfu_userstatehandler" value="'.esc_attr($plugin_options['userstatehandler']).'">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="dboption"'.( $plugin_options['userstatehandler'] == 'dboption' ? ' selected="selected"' : '' ).'>'.esc_html__('Cookies/DB (default)', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="session"'.( $plugin_options['userstatehandler'] == 'session' || $plugin_options['userstatehandler'] == '' ? ' selected="selected"' : '' ).'>'.esc_html__('Session', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</select>';
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['userstatehandler'] == 'session' || $plugin_options['userstatehandler'] == '' ? __('Session', 'simple-file-upload') : ( $plugin_options['userstatehandler'] == 'dboption' ? __('Cookies/DB', 'simple-file-upload') : __('Session', 'simple-file-upload') ));
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_relaxcss">'.esc_html__('Relax CSS Rules', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_relaxcss" id="sfu_relaxcss" type="checkbox"'.($plugin_options['relaxcss'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('If enabled then the textboxes and the buttons of the plugin will inherit the theme\'s styling', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['relaxcss'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_admindomain">'.esc_html__('Admin Domain', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<select name="sfu_admindomain" id="sfu_admindomain" value="'.esc_attr($plugin_options['admindomain']).'">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="siteurl"'.( $plugin_options['admindomain'] == 'siteurl' || $plugin_options['admindomain'] == '' ? ' selected="selected"' : '' ).'>'.esc_html__('Using site_url (default)', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="adminurl"'.( $plugin_options['admindomain'] == 'adminurl' ? ' selected="selected"' : '' ).'>'.esc_html__('Using admin_url', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<option value="homeurl"'.( $plugin_options['admindomain'] == 'homeurl' ? ' selected="selected"' : '' ).'>'.esc_html__('Using home_url', 'simple-file-upload').'</option>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'</select>';
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['admindomain'] == 'siteurl' || $plugin_options['admindomain'] == '' ? __('Using site_url', 'simple-file-upload') : ( $plugin_options['admindomain'] == 'adminurl' ? __('Using admin_url', 'simple-file-upload') : __('Using home_url', 'simple-file-upload') ));
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_mediacustom">'.esc_html__('Show Custom Fields in Media Library', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_mediacustom" id="sfu_mediacustom" type="checkbox"'.($plugin_options['mediacustom'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('If enabled and the uploaded files are added to Media Library then any user fields submitted together with the files will be shown in Media Library', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['mediacustom'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_includeotherfiles">'.esc_html__('Include Other Files in Plugin\'s Database', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_includeotherfiles" id="sfu_includeotherfiles" type="checkbox"'.($plugin_options['includeotherfiles'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('If enabled administrators can include in the plugin\'s database additional files through the File Browser', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['includeotherfiles'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label for="sfu_altserver">'.esc_html__('Use Alternative Example Server', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<input name="sfu_altserver" id="sfu_altserver" type="checkbox"'.($plugin_options['altserver'] == '1' ? ' checked="checked"' : '' ).' style="width:auto;" /> '.esc_html__('Switches to the alternative Example server, residing on Google Cloud, for getting information such as latest version number.', 'simple-file-upload');
	$echo_str .= "\n\t\t\t\t\t\t\t".$render_current_value($plugin_options['altserver'] == '1');
	$echo_str .= "\n\t\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t\t".'</table>';
	$echo_str .= "\n\t\t\t".'<p class="submit">';
	$echo_str .= "\n\t\t\t\t".'<button class="button-primary" name="submitform" value="Update">'.esc_html__('Update', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t\t".'</p>';
	$echo_str .= "\n\t\t".'</form>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n".'</div>';
	
	echo $echo_str;
}


/**
 * Update Settings.
 *
 * This function updates plugin's settings.
 *
 * @since 2.1.2
 *
 * @global array $simple_file_upload_options Holds the plugin settings.
 *
 * @return bool Always true.
 */
function sfu_update_settings() {
	global $simple_file_upload_options;
	
	if ( !current_user_can( 'manage_options' ) ) return;
	if ( !check_admin_referer('sfu_edit_admin_settings') ) return;
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$new_plugin_options = array();

//	$enabled = ( isset($_POST['sfu_enabled']) ? ( $_POST['sfu_enabled'] == "on" ? 1 : 0 ) : 0 ); 
	$hashfiles = ( isset($_POST['sfu_hashfiles']) ? ( $_POST['sfu_hashfiles'] == "on" ? 1 : 0 ) : 0 );
	$personaldata = ( isset($_POST['sfu_personaldata']) ? ( $_POST['sfu_personaldata'] == "on" ? 1 : 0 ) : 0 );
	$relaxcss = ( isset($_POST['sfu_relaxcss']) ? ( $_POST['sfu_relaxcss'] == "on" ? 1 : 0 ) : 0 ); 
	$mediacustom = ( isset($_POST['sfu_mediacustom']) ? ( $_POST['sfu_mediacustom'] == "on" ? 1 : 0 ) : 0 ); 
	$includeotherfiles = ( isset($_POST['sfu_includeotherfiles']) ? ( $_POST['sfu_includeotherfiles'] == "on" ? 1 : 0 ) : 0 ); 
	$altserver = ( isset($_POST['sfu_altserver']) ? ( $_POST['sfu_altserver'] == "on" ? 1 : 0 ) : 0 ); 
	if ( isset($_POST['sfu_basedir']) && isset($_POST['sfu_userstatehandler']) && isset($_POST['sfu_admindomain']) && isset($_POST['submitform']) ) {
		if ( $_POST['submitform'] == "Update" ) {
			$new_plugin_options['version'] = '1.0';
			$new_plugin_options['shortcode'] = $plugin_options['shortcode'];
			$new_plugin_options['hashfiles'] = $hashfiles;
			$new_plugin_options['basedir'] = sanitize_url($_POST['sfu_basedir']);
			$new_plugin_options['personaldata'] = $personaldata;
			$new_plugin_options['userstatehandler'] = sanitize_key($_POST['sfu_userstatehandler']);
			$new_plugin_options['relaxcss'] = $relaxcss;
			$new_plugin_options['admindomain'] = sanitize_text_field($_POST['sfu_admindomain']);
			$new_plugin_options['mediacustom'] = $mediacustom;
			$new_plugin_options['includeotherfiles'] = $includeotherfiles;
			$new_plugin_options['altserver'] = $altserver;
			$simple_file_upload_options = $new_plugin_options;
			$encoded_options = sfu_encode_plugin_options($new_plugin_options);
			sfu_update_option( "simple_file_upload_options", $encoded_options );
			if ( $new_plugin_options['hashfiles'] == '1' && $plugin_options['hashfiles'] != '1' )
				sfu_reassign_hashes();
		}
	}

	return true;
}

/**
 * Update a Plugin Setting.
 *
 * This function updates an individual plugin setting.
 *
 * @since 4.12.0
 *
 * @global array $simple_file_upload_options Holds the plugin settings.
 *
 * @param string $option The plugin option to change.
 * @param mixed $value The new value of the option.
 */
function sfu_update_setting($option, $value) {
	global $simple_file_upload_options;
	
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$plugin_options[$option] = $value;
	
	$simple_file_upload_options = $plugin_options;
	$encoded_options = sfu_encode_plugin_options($plugin_options);
	sfu_update_option( "simple_file_upload_options", $encoded_options );
}

