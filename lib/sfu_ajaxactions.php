<?php

/**
 * AJAX Handlers of the Plugin
 *
 * This file contains AJAX handlers of the plugin.
 *
 * @link /lib/sfu_ajaxactions.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 2.1.2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Execute Email Notification Dispatching
 *
 * This function sends an email notification after files have been uploaded.
 *
 * @since 2.1.2
 */
function sfu_ajax_action_send_email_notification() {
	check_ajax_referer( 'sfu-uploader-nonce', 'nonce' );

	$_POST = stripslashes_deep($_POST);
	
	$user = wp_get_current_user();
	if ( 0 == $user->ID ) $is_admin = false;
	else $is_admin = current_user_can('manage_options');

	$params_index = ( isset($_POST['params_index']) ? sanitize_text_field($_POST['params_index']) : '' );
	$session_token = ( isset($_POST['session_token']) ? sanitize_text_field($_POST['session_token']) : '' );

	$arr = sfu_get_params_fields_from_index($params_index, $session_token);
	//check referer using server sessions to avoid CSRF attacks
	$sid = $arr['shortcode_id'];
	if ( SFU_USVAR("sfu_token_".$sid) != $session_token ) die();
	if ( $user->user_login != $arr['user_login'] ) {
		$arr = sfu_get_params_fields_from_index($params_index.'[|][|]'.$arr['page_id'].'[|][|]'.$sid.'[|][|]'.$arr['user_login'], $session_token);
		if ( $user->user_login != $arr['user_login'] ) die();
	}

	$params_str = get_option('sfu_params_'.$arr['unique_id']);
	$params = sfu_decode_array_from_string($params_str);
	/**
	 * Customize Params Array.
	 *
	 * This is an internal filter which allows to modify params array before it
	 * is used by the function.
	 *
	 * @since 4.14.0
	 *
	 * @param array $params The params array
	 * @param array $arr {
	 *     Basic information about the upload.
	 *
	 *     @type string $unique_id Optional. The unique ID of the upload.
	 *     @type string $page_id Optional. The post ID of the upload form.
	 *     @type array $shortcode_id Optional. The ID of the upload form.
	 *     @type array $user_login Optional. The username of the upload user.
	 * }
	 * @param string $caller A string identifying the caller of this filter.
	 */
	$params = apply_filters("_sfu_get_params", $params, $arr, 'sfu_ajax_action_send_email_notification');
	
	//check whether email notifications are activated
	if ( $params["notify"] != "true" ) die();
	
	$uniqueid = ( isset($_POST['uniqueuploadid_'.$sid]) ? sanitize_text_field($_POST['uniqueuploadid_'.$sid]) : "" );
	//uniqueid cannot be empty and cannot be "no-ajax"
	if ( $uniqueid == "" || $uniqueid == "no-ajax" ) die();

	//retrieve the list of uploaded files from session
	$target_path_list = array();
	$all_files_count = 0;
	if ( SFU_USVAR_exists("filedata_".$uniqueid) && is_array(SFU_USVAR("filedata_".$uniqueid)) ) {
		$all_files_count = count(SFU_USVAR("filedata_".$uniqueid));
		foreach ( SFU_USVAR("filedata_".$uniqueid) as $file ) {
			if ( isset($file["upload_result"]) && ( $file["upload_result"] == "success" || $file["upload_result"] == "warning" ) )
				array_push($target_path_list, strip_tags($file["filepath"]));
		}
	}
	$uploaded_files_count = count($target_path_list);
	$nofileupload = ( $params["allownofile"] == "true" && $all_files_count == 0 );
	$force_notifications = ( SFU_VAR("SFU_FORCE_NOTIFICATIONS") == "true" );
	
	//in case no files have been uploaded and this is not a nofileupload
	//situation and Force Email Notifications option is not active then abort
	if ( $uploaded_files_count == 0 && !$nofileupload && !$force_notifications ) die();
	
	/* initialize return array */
	$params_output_array["version"] = "full";
	$params_output_array["general"]['shortcode_id'] = $params["uploadid"];
	$params_output_array["general"]['unique_id'] = $uniqueid;
	$params_output_array["general"]['state'] = 0;
	$params_output_array["general"]['files_count'] = 0;
	$params_output_array["general"]['update_wpfilebase'] = "";
	$params_output_array["general"]['redirect_link'] = "";
	$params_output_array["general"]['upload_finish_time'] = "";
	$params_output_array["general"]['message'] = "";
	$params_output_array["general"]['message_type'] = "";
	$params_output_array["general"]['admin_messages']['wpfilebase'] = "";
	$params_output_array["general"]['admin_messages']['notify'] = "";
	$params_output_array["general"]['admin_messages']['redirect'] = "";
	$params_output_array["general"]['admin_messages']['other'] = "";
	$params_output_array["general"]['errors']['wpfilebase'] = "";
	$params_output_array["general"]['errors']['notify'] = "";
	$params_output_array["general"]['errors']['redirect'] = "";
	$params_output_array["general"]['color'] = "black";
	$params_output_array["general"]['bgcolor'] = "#F5F5F5";
	$params_output_array["general"]['borcolor'] = "#D3D3D3";
	$params_output_array["general"]['notify_by_email'] = 0;
	$params_output_array["general"]['fail_message'] = SFU_ERROR_UNKNOWN;

	//retrieve userdata, first get default userdata from $params
	$userdata_fields = $params["userdata_fields"];
	//remove any honeypot fields and initialize default values
	foreach ( $userdata_fields as $userdata_key => $userdata_field )
		if ( $userdata_field["type"] == "honeypot" ) unset($userdata_fields[$userdata_key]);
		else $userdata_fields[$userdata_key]["value"] = "";
	//then retrieve userdata from session if files exist
	if ( $all_files_count > 0 && SFU_USVAR_exists("filedata_".$uniqueid) && is_array(SFU_USVAR("filedata_".$uniqueid)) ) {
		foreach ( SFU_USVAR("filedata_".$uniqueid) as $file ) {
			if ( isset($file["user_data"]) && is_array($file["user_data"]) ) {
				$userdata_fields = array();
				foreach ( $file["user_data"] as $userdata_key => $userdata_field ) {
					$userdata_key = strip_tags($userdata_key);
					$userdata_fields[$userdata_key] = array( "label" => strip_tags($userdata_field["label"]), "value" => strip_tags($userdata_field["value"]) );
				}
				break;
			}
		}
	}
	//in case there are no files in session (because allownofile attribute is
	//active and the user did not select any files for upload) then retrieve
	//userdata from the database based on uploadid
	else {
		$userdata_saved = sfu_get_userdata_from_uploadid($uniqueid);
		if ( $userdata_saved != null && is_array($userdata_saved) ) {
			$userdata_fields = array();
			foreach ( $userdata_saved as $userdata_saved_rec )
				$userdata_fields[$userdata_saved_rec->propkey] = array( "label" => $userdata_saved_rec->property, "value" => $userdata_saved_rec->propvalue );
		}
	}

	$send_error = sfu_send_notification_email($user, $target_path_list, $userdata_fields, $params);

	/* suppress any errors if user is not admin */
	if ( !$is_admin ) $send_error = "";

	if ( $send_error != "" ) {
		$params_output_array["general"]['admin_messages']['notify'] = $send_error;
		$params_output_array["general"]['errors']['notify'] = "error";
	}

	/* construct safe output */
	$sout = "0;".SFU_VAR("SFU_DEFAULTMESSAGECOLORS").";0";

	$echo_str = "sfu_fileupload_success::".$sout.":".sfu_encode_array_to_string($params_output_array);
	/**
	 * Customise Email Notification Result.
	 *
	 * This filter allows scripts to customise the result of email notification
	 * operation.
	 *
	 * @since 4.0.0
	 *
	 * @param string $echo_str The result of email notification operation.
	 */
	$echo_str = apply_filters('_sfu_ajax_action_send_email_notification', $echo_str);
	
	die(esc_html($echo_str)); 
}

/**
 * Execute Pre-Upload Actions
 *
 * This function executes server-side actions before the upload starts, in order
 * to determine whether the upload will continue, or any other custom actions.
 *
 * @since 3.7.0
 */
function sfu_ajax_action_ask_server() {
	if ( !isset($_REQUEST['session_token']) || !isset($_REQUEST['sid']) || !isset($_REQUEST['unique_id']) ) die();

	// check referrer using Wordpress nonces and server sessions to avoid CSRF
	// attacks
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );

	$_REQUEST = stripslashes_deep($_REQUEST);

	$session_token = sanitize_text_field( $_REQUEST["session_token"] );
	$sid = sanitize_text_field( $_REQUEST["sid"] );
	$unique_id = sfu_sanitize_code($_REQUEST['unique_id']);
	if ( $session_token == "" ) die();
	if ( SFU_USVAR("sfu_token_".$sid) != $session_token ) die();
	
	//prepare parameters for before-upload filters
	$ret = array( "status" => "", "echo" => "" );
	//retrieve file names, sizes and userdata from request parameters
	$filenames_raw = ( isset($_REQUEST['filenames']) ? sanitize_text_field($_REQUEST['filenames']) : "" );
	$filenames = array();
	if ( trim($filenames_raw) != "" ) $filenames = explode(";", $filenames_raw);
	//use sfu_basename() function in order to avoid directory traversal attacks
	foreach ( $filenames as $ind => $filename ) $filenames[$ind] = sfu_basename(esc_attr(sfu_plugin_decode_string(trim($filename))));
	$filesizes_raw = ( isset($_REQUEST['filesizes']) ? sanitize_text_field($_REQUEST['filesizes']) : "" );
	$filesizes = array();
	if ( trim($filesizes_raw) != "" ) $filesizes = explode(";", $filesizes_raw);
	foreach ( $filesizes as $ind => $filesize ) $filesizes[$ind] = sfu_sanitize_int($filesize);
	$userdata_raw = ( isset($_REQUEST['userdata']) ? sanitize_textarea_field($_REQUEST['userdata']) : "" );
	$userdata = array();
	if ( trim($userdata_raw) != "" ) $userdata = explode(";", $userdata_raw);
	// we remove from each item the underscore character
	foreach ( $userdata as $ind => $item ) $userdata[$ind] = strip_tags(sfu_plugin_decode_string(trim(substr($item, 1))));

	$files = array();
	foreach ( $filenames as $ind => $filename ) {
		$filesize = "";
		if ( isset($filesizes[$ind]) ) $filesize = $filesizes[$ind];
		array_push($files, array( "filename" => $filename, "filesize" => $filesize ));
	}
	$attr = array( "sid" => $sid, "unique_id" => $unique_id, "files" => $files, "userdata" => $userdata );
	//execute before upload filters
	$echo_str = "";
	//first execute any custom filters created by admin
	if ( has_filter("sfu_before_upload") ) {
		$changable_data = array( "error_message" => "", "js_script" => "" );
		/**
		 * Execute Custom Actions Before Upload Starts.
		 *
		 * This filter allows to execute custom actions before upload starts. It
		 * can cancel the upload returning an error message.
		 *
		 * @since 3.7.0
		 *
		 * @param array $changable_data {
		 *     Controls the upload.
		 *
		 *     @type string $error_message An error message to display if the
		 *           upload must be cancelled.
		 *     @type string $js_script Javascript code to execute on user's
		 *           browser after this filter finishes.
		 * }
		 * @param array $attr {
		 *     Various attributes of the upload.
		 *
		 *     @type string $sid The ID of the shortcode.
		 *     @type string $unique_id The unique ID of the upload.
		 *     @type array $files {
		 *         Contains an array of the uploaded files.
		 *
		 *         @type array $file {
		 *             Contains information for each uploaded file.
		 *
		 *             @type string $filename The filename of the file.
		 *             @type int $filesize The size of the file.
		 *         }
		 *     }
		 *     @type array $userdata An array of userdata, if they exist.
		 * }
		 */
		$changable_data = apply_filters("sfu_before_upload", $changable_data, $attr);
		if ( $changable_data["error_message"] == "" ) $ret["status"] = "success";
		else {
			$ret["status"] = "error";
			$echo_str .= "CBUV[".$changable_data["error_message"]."]";
		}
		if ( $changable_data["js_script"] != "" ) $echo_str .= "CBUVJS[".sfu_plugin_encode_string($changable_data["js_script"])."]";
	}
	/**
	 * Execute Custom Internal Actions Before Upload Starts.
	 *
	 * This filter allows to execute custom internal actions by extensions
	 * before upload starts. It can cancel the upload.
	 *
	 * @since 3.7.0
	 *
	 * @param array $ret {
	 *     Controls the upload and output of this function.
	 *
	 *     @type string $status The status of the upload. It must be 'success'
	 *           or 'error'.
	 *     @type string $echo Additional content to the echoed by the function.
	 * }
	 * @param array $attr {
	 *     Various attributes of the upload.
	 *
	 *     @type string $sid The ID of the shortcode.
	 *     @type string $unique_id The unique ID of the upload.
	 *     @type array $files {
	 *         Contains an array of the uploaded files.
	 *
	 *         @type array $file {
	 *             Contains information for each uploaded file.
	 *
	 *             @type string $filename The filename of the file.
	 *             @type int $filesize The size of the file.
	 *         }
	 *     }
	 *     @type array $userdata An array of userdata, if they exist.
	 * }
	 */
	$ret = apply_filters("_sfu_before_upload", $ret, $attr);
	$echo_str .= $ret["echo"];
	//in case that no filters were executed, because $ret["status"] is
	//empty, then this call to sfu_ajax_action_ask_server was erroneous
	if ( $ret["status"] == "" )	$ret["status"] = "die";
	//create an internal flag stored in session regarding the status of this
	//upload, that will be used to verify or not the upload
	if ( $ret["status"] == "success" ) SFU_USVAR_store("sfu_uploadstatus_".$attr["unique_id"], 1);
	else SFU_USVAR_store("sfu_uploadstatus_".$attr["unique_id"], 0);
	
	if ( $ret["status"] == "success" || $ret["status"] == "error" )
		echo "sfu_askserver_".esc_attr($ret["status"]).":".esc_html($echo_str);
	
	die();
}

/**
 * Execute Cancellation of Classic Upload
 *
 * This function sets the necessary User State variables to denote cancellation
 * of the upload that was requested by the user. This function applies only to
 * classic (non-AJAX) uploads.
 *
 * @since 4.0.0
 */
function sfu_ajax_action_cancel_upload() {
	if ( !isset($_REQUEST['session_token']) || !isset($_REQUEST['sid']) || !isset($_REQUEST['unique_id']) || !isset($_REQUEST['index']) || !isset($_REQUEST['mode']) ) die();

	//check referrer using Wordpress nonces and server sessions to avoid CSRF attacks
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );

	$_REQUEST = stripslashes_deep($_REQUEST);

	$session_token = sanitize_text_field( $_REQUEST["session_token"] );
	$sid = sanitize_text_field( $_REQUEST["sid"] );
	$unique_id = sfu_sanitize_code($_REQUEST['unique_id']);
	$index = intval(sfu_sanitize_int($_REQUEST['index']));
	$mode = ( $_REQUEST['mode'] === "ajax" || $_REQUEST['mode'] === "no-ajax" ? $_REQUEST['mode'] : "" );
	if ( $session_token == "" || $mode == "" ) die();
	if ( SFU_USVAR("sfu_token_".$sid) != $session_token ) die();
	
	if ( $mode === "no-ajax" ) {
		// Setting status to 0 denotes cancelling of the upload. There is no
		// need to unreserve the uploaded files because sfu_process_files() is
		// not called.
		SFU_USVAR_store("sfu_uploadstatus_".$unique_id, 0);
	}
	else {
		// Unreserve any uploaded files that have been reserved and were
		// cancelled before their upload was completed.
		// First, find the indices of the uploaded files. If only one file was
		// cancelled then use its index. If all were cancelled then find their
		// indices from the User State.
		$filedata = array();
		if ( $index >= 0 ) {
			$filedata[$index] = array();
		}
		else {
			$filedata_id = "filedata_".$unique_id;
			if ( SFU_USVAR_exists($filedata_id) ) {
				$filedata = SFU_USVAR($filedata_id);
			}
		}
		// Iterate the found indices and find the filename of each cancelled
		// file from the User State.
		$for_unreserve = array();
		foreach ( $filedata as $index => $fileinfo ) {
			$file_map = "filedata_".$unique_id."_".$index;
			if ( SFU_USVAR_exists($file_map) ) {
				$file_map_arr = SFU_USVAR($file_map);
				// Only add the file to the unreserve list if its filename is
				// final. A filename is final when it has passed all duplicate
				// filename checks.
				if ( array_key_exists( "filepath_final", $file_map_arr ) && $file_map_arr["filepath_final"] == true && isset($file_map_arr["filepath"]) ) {
					array_push( $for_unreserve, $file_map_arr["filepath"] );
				}
			}
		}
		if ( count($for_unreserve) > 0 ) {
			sfu_unreserve_files($for_unreserve);
		}
	}
	
	die("success");
}

/**
 * Execute AJAX Upload
 *
 * This function is the main callback of an AJAX upload of a whole file or a
 * chunk. It performs security checks to verify the user, then it performs pre-
 * upload actions, then it executes sfu_process_files() function that processes
 * and saves the files and then performs post-upload actions and filters.
 *
 * @since 2.1.2
 *
 * @global string $sfu_user_state_handler The defined User State handler.
 */
function sfu_ajax_action_callback() {
	global $sfu_user_state_handler;

	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );

	if ( !isset($_REQUEST['session_token']) ) die();

	$_REQUEST = stripslashes_deep($_REQUEST);
	$_POST = stripslashes_deep($_POST);
	
	$session_token = sanitize_text_field( $_REQUEST["session_token"] );
	if ( $session_token == "" ) die();

	if ( !isset($_REQUEST['params_index']) ) die();
	
	$params_index = sanitize_text_field( $_REQUEST["params_index"] );
	
	if ( $params_index == "" ) die();
	
	$user = wp_get_current_user();
	$arr = sfu_get_params_fields_from_index($params_index, $session_token);
	$sid = $arr['shortcode_id'];
	//check referrer using server sessions to avoid CSRF attacks
	if ( SFU_USVAR("sfu_token_".$sid) != $session_token ) {
		$echo_str = __('Session failed!', 'simple-file-upload')."<br/><br/>".__('Session Data:', 'simple-file-upload')."<br/>";
		$echo_str .= esc_html(print_r(sfu_sanitize(SFU_USALL()), true));
		$echo_str .= "<br/><br/>".__('Post Data:', 'simple-file-upload')."<br/>";
		$echo_str .= esc_html(print_r(sfu_sanitize($_REQUEST), true));
		$echo_str .= 'force_errorabort_code';
		/**
		 * Customise Output on Session Error.
		 *
		 * This filter allows scripts to customise output of the function in
		 * case of session error.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The escaped output in case of session error.
		 */
		$echo_str = apply_filters('_sfu_upload_session_failed', $echo_str);
		die($echo_str);
	}

	if ( $user->user_login != $arr['user_login'] ) {
		$arr = sfu_get_params_fields_from_index($params_index.'[|][|]'.$arr['page_id'].'[|][|]'.$sid.'[|][|]'.$arr['user_login'], $session_token);
		if ( $user->user_login != $arr['user_login'] ) {
			$echo_str = __('User failed!', 'simple-file-upload')."<br/><br/>".__('User Data:', 'simple-file-upload')."<br/>";
			$echo_str .= esc_html(print_r(sfu_sanitize($user), true));
			$echo_str .= "<br/><br/>".__('Post Data:', 'simple-file-upload')."<br/>";
			$echo_str .= esc_html(print_r(sfu_sanitize($_REQUEST), true));
			$echo_str .= "<br/><br/>".__('Params Data:', 'simple-file-upload')."<br/>";
			$echo_str .= esc_html(print_r(sfu_sanitize($arr), true));
			$echo_str .= 'force_errorabort_code';
			/**
			 * Customise Output on User Error.
			 *
			 * This filter allows scripts to customise output of the function in
			 * case of user error.
			 *
			 * @since 3.11.0
			 *
			 * @param string $echo_str The escaped output in case of user error.
			 */
			$echo_str = apply_filters('_sfu_upload_user_failed', $echo_str);
			die($echo_str);
		}
	}

	//if force_connection_close is set, then the first pass to this callback
	//script is for closing the previous connection
	if ( isset($_POST["force_connection_close"]) && $_POST["force_connection_close"] === "1" ) {
		header("Connection: Close");
		/**
		 * Customise Output on Forced Connection Close.
		 *
		 * This filter allows scripts to customise return of the function in
		 * case of forced connection close.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The return in case of forced connection
		 *        close.
		 */
		die(esc_html(apply_filters('_sfu_upload_force_connection_close', 'success')));
	}
	
	//get the unique id of the upload
	$unique_id = ( isset($_POST['uniqueuploadid_'.$sid]) ? sanitize_text_field($_POST['uniqueuploadid_'.$sid]) : "" );
	if ( strlen($unique_id) != 10 ) {
		/**
		 * Customise Output on Unique ID Fail.
		 *
		 * This filter allows scripts to customise return of the function in
		 * case that the retrieved unique ID is invalid.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The return in case of unique ID fail.
		 */
		die(esc_html(apply_filters('_sfu_upload_uniqueid_failed', 'force_errorabort_code')));
	}
	
	//if before upload actions have been executed and they have rejected the 
	//upload, but for some reason (hack attempt) the upload continued, then
	//terminate it
	if ( SFU_USVAR_exists("sfu_uploadstatus_".$unique_id) && SFU_USVAR("sfu_uploadstatus_".$unique_id) == 0 ) die('force_errorabort_code');
	
	//get stored shortcode parameters
	$params_str = get_option('sfu_params_'.$arr['unique_id']);
	$params = sfu_decode_array_from_string($params_str);
	/** This filter is documented above. */
	$params = apply_filters("_sfu_get_params", $params, $arr, 'sfu_ajax_action_callback');
	
	//if upload has finished then perform post upload actions
	if ( isset($_POST["upload_finished"]) && $_POST["upload_finished"] === "1" ) {
		//remove any queues that were generated during the upload process
		sfu_remove_queue($unique_id);
		$echo_str = "";
		//execute after upload filters
		$ret = sfu_execute_after_upload_filters($sid, $unique_id, $params);
		if ( $ret["js_script"] != "" ) $echo_str = "CBUVJS[".sfu_plugin_encode_string($ret["js_script"])."]";
		die(esc_html($echo_str));
	}
	
	//check if honeypot userdata fields have been added to the form and if they
	//contain any data; if sfu_check_remove_honeypot_fields returns true this
	//means that at least one honeypot field has beed filled with a value and
	//the upload must be aborted because it was not done by a human
	if ( $params["userdata"] == "true" && sfu_check_remove_honeypot_fields($params["userdata_fields"], 'hiddeninput_'.$sid.'_userdata_') ) die("force_abortsuccess_code");

	//apply filters to determine if the upload will continue or stop
	$ret = array( "status" => "", "echo" => "" );
	$attr = array( "sid" => $sid, "unique_id" => $unique_id, "params" => $params );
	/**
	 * Execute Pre-Upload Checks.
	 *
	 * This is an internal filter which allows to execute custom actions right
	 * before an upload starts. It can cancel the upload.
	 *
	 * @since 3.7.0
	 *
	 * @param array $ret {
	 *     Controls the Upload.
	 *
	 *     @type string $status Status of the upload. If it is 'die' then the
	 *           upload will be cancelled.
	 *     @type string $echo A message to return in case of upload
	 *           cancellation.
	 * }
	 * @param array $attr {
	 *     Various attributes of the upload.
	 *
	 *     @type string $sid The ID of the shortcode.
	 *     @type string $unique_id The unique ID of the upload.
	 *     @type array $params The shortcode parameters of the upload form.
	 */
	$ret = apply_filters("_sfu_pre_upload_check", $ret, $attr);
	if ( $ret["status"] == "die" ) die(esc_html($ret["echo"]));

	//if this is the first pass of an upload attempt then perform pre-upload actions
	if ( !SFU_USVAR_exists('sfu_upload_first_pass_'.$unique_id) || SFU_USVAR('sfu_upload_first_pass_'.$unique_id) != 'true' ) {
		SFU_USVAR_store('sfu_upload_first_pass_'.$unique_id, 'true');
	}

	if ( !isset($_POST["subdir_sel_index"]) ) die();
	$subdir_sel_index = sanitize_text_field( $_POST["subdir_sel_index"] );
	$params['subdir_selection_index'] = $subdir_sel_index;
	SFU_USVAR_store('sfu_check_refresh_'.$params["uploadid"], 'do not process');
	
	//update consent status of user
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$params["consent_result"] = sfu_check_user_consent($user);
	$require_consent = ( $plugin_options["personaldata"] == "1" && ( $params["notrememberconsent"] == "true" || $params["consent_result"] == "" ) && $params["askconsent"] == "true" );
	if ( $require_consent ) {
		if ( !isset($_POST['consent_result']) ) die();
		$consent_result = ( $_POST['consent_result'] == "yes" ? "yes" : ( $_POST['consent_result'] == "no" ? "no" : "" ) );
		$params["consent_result"] = ( $_POST['consent_result'] == "yes" ? "1" : ( $_POST['consent_result'] == "no" ? "0" : "" ) );
		sfu_update_user_consent($user, $consent_result);
	}

	if ( $sfu_user_state_handler == "dboption" )
		$proc_ret = sfu_run_process_in_queue($unique_id, "sfu_process_files", array( $params, 'ajax' ));
	else {
		$proc_ret["result"] = true;
		$proc_ret["output"] = sfu_process_files($params, 'ajax');
	}
	$echo_str = "";
	if ( $proc_ret["result"] ) {
		$sfu_process_file_array = $proc_ret["output"];
		//extract safe_output from sfu_process_file_array and pass it as
		//separate part of the response text
		$safe_output = $sfu_process_file_array["general"]['safe_output'];
		unset($sfu_process_file_array["general"]['safe_output']);
		//get javascript code that has been defined in sfu_after_file_upload
		//action
		$js_script = sfu_plugin_encode_string($sfu_process_file_array["general"]['js_script']);
		unset($sfu_process_file_array["general"]['js_script']);

		$echo_str = "sfu_fileupload_success:".$js_script.":".$safe_output.":".sfu_encode_array_to_string($sfu_process_file_array);
	}
	elseif ( $proc_ret["error"] == "abort_thread" ) sfu_advance_queue($unique_id);
	/**
	 * Customise Output of Successful AJAX Upload.
	 *
	 * This filter allows scripts to customise return of the function in case
	 * that the AJAX upload was successful.
	 *
	 * @since 3.11.0
	 *
	 * @param string $echo_str The return in case of successful AJAX upload.
	 */
	$echo_str = apply_filters('_sfu_upload_callback_success', $echo_str);
	die(esc_html($echo_str)); 
}

/**
 * Execute Saving of Shortcode
 *
 * This function executes saving of a shortcode after it has been edited through
 * the shortcode composer.
 *
 * @since 2.1.3
 */
function sfu_ajax_action_save_shortcode() {
	$is_admin = current_user_can( 'manage_options' );
	//$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) ) );
	if ( !$is_admin /*&& !$can_open_composer*/ ) die();
	sfu_ajax_action_save_shortcode_after_user_check();
}

/**
 * Execute Saving of Shortcode After User Check
 *
 * This function executes saving of a shortcode after the initial check of the
 * user has been completed.
 *
 * @since 4.24.8
 *
 * @global array $simple_file_upload_options Holds the plugin settings.
 */
function sfu_ajax_action_save_shortcode_after_user_check() {
	if ( !isset($_POST['shortcode']) || !isset($_POST['shortcode_original']) || !isset($_POST['post_id']) || !isset($_POST['post_hash']) || !isset($_POST['shortcode_position']) || !isset($_POST['shortcode_tag']) || !isset($_POST['widget_id']) || !isset($_POST['nonce']) ) die();
	
	global $simple_file_upload_options;
	
	check_ajax_referer( 'sfu-admin-composer', 'nonce' );

	$_POST = stripslashes_deep($_POST);
	
	//sanitize parameters
	$shortcode = sfu_sanitize_code($_POST['shortcode']);
	$shortcode_original = sfu_sanitize_code($_POST['shortcode_original']);
	$post_id = sfu_sanitize_int($_POST['post_id']);
	$post_hash = sfu_sanitize_code($_POST['post_hash']);
	$shortcode_position = sfu_sanitize_int($_POST['shortcode_position']);
	$shortcode_tag = sfu_sanitize_tag($_POST['shortcode_tag']);
	$widget_id = sanitize_text_field($_POST['widget_id']);

	$shortcode = sfu_sanitize_shortcode(sfu_plugin_decode_string($shortcode), $shortcode_tag);
	
	if ( $post_id == "" && $widget_id == "" ) {
		die();
	}
	else {
		$data['post_id'] = $post_id;
		$data['post_hash'] = $post_hash;
		$data['shortcode'] = sfu_plugin_decode_string($shortcode_original);
		$data['position'] = $shortcode_position;
		if ( $post_id != "" && !sfu_check_edit_shortcode($data) ) $echo_str = "sfu_save_shortcode:fail:post_modified";
		else {
			if ( $widget_id == "" ) {
				$new_shortcode = "[".$shortcode_tag." ".$shortcode."]";
				if ( sfu_replace_shortcode($data, $new_shortcode) ) {
					$post = get_post($post_id);
					/** This filter is described in sfu_loader.php */
					$content = apply_filters("_sfu_get_post_content", $post->post_content, $post);
					$hash = hash('md5', $content);
					$echo_str = "sfu_save_shortcode:success:".$hash;
				}
				else $echo_str = "sfu_save_shortcode:fail:post_update_failed";
			}
			else {
				$widget_obj = sfu_get_widget_obj_from_id($widget_id);
				if ( $widget_obj === false ) $echo_str = "sfu_save_shortcode:fail:post_update_failed";
				else {
					$widget_sidebar = is_active_widget(false, $widget_id, "simple_file_upload_widget");
					if ( !$widget_sidebar ) $echo_str = "sfu_save_shortcode:fail:post_update_failed";
					else {
						$widget_obj->update_external($shortcode);
						$hash = $data['post_hash'];
						$echo_str = "sfu_save_shortcode:success:".$hash;
					}
				}
			}
		}
	}

	/**
	 * Customise Output on Shortcode Saving.
	 *
	 * This filter allows scripts to customise return of the function after
	 * finish of it.
	 *
	 * @since 3.11.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	$echo_str = apply_filters('_sfu_ajax_action_save_shortcode', $echo_str);
	die(esc_html($echo_str));
}

/**
 * Execute Checking of Post Contents
 *
 * This function executes checking of post contents to determine whether they
 * are current or obsolete (they have changed).
 *
 * @since 2.6.0
 */
function sfu_ajax_action_check_page_contents() {
	check_ajax_referer( 'sfu-shortcode-editor-nonce', 'nonce' );

	if ( !current_user_can( 'manage_options' ) ) die();
	if ( !isset($_POST['post_id']) || !isset($_POST['post_hash']) ) die();
	if ( $_POST['post_id'] == "" ) die();
	
	$_POST = stripslashes_deep($_POST);

	$data['post_id'] = sfu_sanitize_int($_POST['post_id']);
	$data['post_hash'] = sfu_sanitize_code($_POST['post_hash']);
	if ( sfu_check_edit_shortcode($data) ) $echo_str = "sfu_check_page_contents:current:";
	else $echo_str = "sfu_check_page_contents:obsolete:";

	/**
	 * Customise Output of Post Contents Checking Function.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 3.11.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	$echo_str = apply_filters('_sfu_ajax_action_check_page_contents', $echo_str);
	die(esc_html($echo_str));
}

/**
 * Initiate Editing of Shortcode
 *
 * This function invokes the shortcode composer in order to edit a shortcode. It
 * applies when editing a shortcode from Main page of the plugin in Dashboard or
 * from a front-end post or page or from a sidebar.
 *
 * @since 2.6.0
 */
function sfu_ajax_action_edit_shortcode() {
	global $wp_registered_widgets;
	global $wp_registered_sidebars;
	
	check_ajax_referer( 'sfu-shortcode-editor-nonce', 'nonce' );
	
	$is_admin = current_user_can( 'manage_options' );
	$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) ) );
	if ( !$is_admin && !$can_open_composer ) die();
	if ( !isset($_POST['upload_id']) || !isset($_POST['post_id']) || !isset($_POST['post_hash']) || !isset($_POST['shortcode_tag']) || !isset($_POST['widget_id']) ) die();
	
	$_POST = stripslashes_deep($_POST);
	
	//sanitize parameters
	$upload_id = sanitize_text_field($_POST['upload_id']);
	$widget_id = sanitize_text_field($_POST['widget_id']);
	$post_id = sfu_sanitize_int($_POST['post_id']);
	$post_hash = sfu_sanitize_code($_POST['post_hash']);
	$shortcode_tag = sfu_sanitize_tag($_POST['shortcode_tag']);

	$keyname = "uploadid";
	if ( $shortcode_tag == "simple_file_upload_browser" ) $keyname = "browserid";

	$data['post_id'] = $post_id;
	$data['post_hash'] = $post_hash;
	if ( sfu_check_edit_shortcode($data) ) {
		if ( $widget_id == "" ) {
			$post = get_post($data['post_id']);
			//get default value for uploadid
			if ( $shortcode_tag == "simple_file_upload_browser" ) $defs = sfu_browser_attribute_definitions();
			else $defs = sfu_attribute_definitions();
			$default = "";
			foreach ( $defs as $key => $def ) {
				if ( $def['attribute'] == $keyname ) {
					$default = $def['value'];
					break;
				}
			}
			//get page shortcodes
			$sfu_shortcodes = sfu_get_content_shortcodes($post, $shortcode_tag);
			//find the shortcodes' uploadid and the correct one
			$validkey = -1;
			foreach ( $sfu_shortcodes as $key => $data ) {
				$shortcode = trim(substr($data['shortcode'], strlen('['.$shortcode_tag), -1));
				$shortcode_attrs = sfu_shortcode_string_to_array($shortcode);
				if ( array_key_exists($keyname, $shortcode_attrs) ) $uploadid = $shortcode_attrs[$keyname];
				else $uploadid = $default;
				if ( $uploadid == $upload_id ) {
					$validkey = $key;
					break;
				}
			}
			if ( $validkey == -1 ) die();
			$data_enc = sfu_safe_store_shortcode_data(sfu_encode_array_to_string($sfu_shortcodes[$validkey]));
		}
		else {
			$widget_obj = sfu_get_widget_obj_from_id($widget_id);
			if ( $widget_obj === false ) die();
			$widget_sidebar = is_active_widget(false, $widget_id, "simple_file_upload_widget");
			if ( !$widget_sidebar ) die();
			if ( isset($wp_registered_sidebars[$widget_sidebar]) && isset($wp_registered_sidebars[$widget_sidebar]['name']) ) $widget_sidebar = $wp_registered_sidebars[$widget_sidebar]['name'];
			$data['shortcode'] = $widget_obj->shortcode();
			$data['position'] = 0;
			$data['widgetid'] = $widget_id;
			$data['sidebar'] = $widget_sidebar;
			$data_enc = sfu_safe_store_shortcode_data(sfu_encode_array_to_string($data));
		}
		if( $is_admin ) $url = site_url().'/wp-admin/options-general.php?page=simple_file_upload&tag='.$shortcode_tag.'&action=edit_shortcode&data='.$data_enc.'&c='.wp_create_nonce('sfu_admin_nonce');
		//conditional that will open the shortcode composer for non-admin users
		//who can edit posts or pages
		else $url = site_url().'/wp-admin/admin.php?page=simple_file_upload&tag='.$shortcode_tag.'&action=edit_shortcode&data='.$data_enc.'&c='.wp_create_nonce('sfu_admin_nonce');
		$echo_str = "sfu_edit_shortcode:success:".sfu_plugin_encode_string($url);
	}
	else $echo_str = "sfu_edit_shortcode:check_page_obsolete:".SFU_ERROR_PAGE_OBSOLETE;

	/**
	 * Customise Output of Shortcode Editing Initiation Function.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 3.11.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	$echo_str = apply_filters('_sfu_ajax_action_edit_shortcode', $echo_str);
	die(esc_html($echo_str));
}

/**
 * Initiate Editing of Shortcode in Gutenberg Editor
 *
 * This function invokes the shortcode composer in order to edit a shortcode. It
 * applies when editing a shortcode from the new Gutenberg page editor of
 * Wordpress.
 *
 * @since 4.11.0
 */
function sfu_ajax_action_gutedit_shortcode() {
	//security check to avoid CSRF attacks
	check_ajax_referer( 'sfu-gutedit-shortcode', 'nonce' );

	$is_admin = current_user_can( 'manage_options' );
	$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) ) );
	if ( !$is_admin && !$can_open_composer ) die();
	if ( !isset($_POST['shortcode']) || !isset($_POST['post_id']) || !isset($_POST['shortcode_tag']) || !isset($_POST['nonce']) ) die();

	$_POST = stripslashes_deep($_POST);
	
	//sanitize parameters
	$shortcode = sfu_sanitize_code($_POST['shortcode']);
	$post_id = sfu_sanitize_int($_POST['post_id']);
	$shortcode_tag = sfu_sanitize_tag($_POST['shortcode_tag']);

	$shortcode = sfu_sanitize_shortcode(sfu_plugin_decode_string($shortcode), $shortcode_tag);
	
	if ( $post_id == "" ) die();
	
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');

	$data['shortcode'] = '['.$shortcode_tag.' '.$shortcode.']';
	$data['post_id'] = $post_id;
	$data['post_hash'] = '';
	$data['position'] = 0;
	$data_enc = sfu_safe_store_shortcode_data(sfu_encode_array_to_string($data));
	if ( $is_admin ) $url = site_url().'/wp-admin/options-general.php?page=simple_file_upload&tag='.$shortcode_tag.'&action=edit_shortcode&data='.$data_enc.'&referer=guteditor&c='.$admin_nonce;
	//conditional that will open the shortcode composer for non-admin users who
	//can edit posts or pages
	else $url = site_url().'/wp-admin/admin.php?page=simple_file_upload&tag='.$shortcode_tag.'&action=edit_shortcode&data='.$data_enc.'&referer=guteditor&c='.$admin_nonce;

	$echo_str = "sfu_gutedit_shortcode:success:".sfu_plugin_encode_string($url);
	/**
	 * Customise Output of Gutenberg Shortcode Editing Initiation Function.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 4.11.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	$echo_str = apply_filters('_sfu_ajax_action_gutedit_shortcode', $echo_str);
	die(esc_html($echo_str));
}

/**
 * Retrieve Subfolder Structure of a Folder
 *
 * This function is used to retrieve the subfolder structure of a folder,
 * together with the subfolder structure of one of the subfolders. It is used
 * when defining the subfolders of the subfolders element of the upload form
 * using the shortcode composer.
 *
 * @since 2.4.1
 */
function sfu_ajax_action_read_subfolders() {
	if ( !isset($_POST['folder1']) || !isset($_POST['folder2']) || !isset($_POST['nonce']) ) die();
	
	check_ajax_referer( 'sfu-admin-composer', 'nonce' );
	
	if ( !current_user_can( 'manage_options' ) ) die();

	$_POST = stripslashes_deep($_POST);

	$folder1 = sfu_sanitize_code($_POST['folder1']);
	$folder1 = sfu_sanitize_url(sfu_plugin_decode_string($folder1));
	$folder2 = sfu_sanitize_code($_POST['folder2']);
	$folder2 = sfu_sanitize_url(sfu_plugin_decode_string($folder2));
	if ( sfu_plugin_encode_string($folder1) != $_POST['folder1'] || sfu_plugin_encode_string($folder2) != $_POST['folder2'] ) die();

	$temp_params = array( 'uploadpath' => $folder1, 'accessmethod' => 'normal', 'ftpinfo' => '', 'useftpdomain' => 'false' );
	$path = sfu_upload_plugin_full_path($temp_params);

	if ( !is_dir($path) ) {
		/**
		 * Customise Output of Shortcode Subfolder Structure Retrieval.
		 *
		 * This filter allows scripts to customise return of this function after
		 * finish of it.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The return of the function.
		 */
		die(esc_html(apply_filters('_sfu_ajax_action_read_subfolders', 'sfu_read_subfolders:error:'.__('Parent folder is not valid! Cannot retrieve subfolder list.', 'simple-file-upload'))));
	}

	$path2 = $folder2;
	$dirlist = "";
	if ( $handle = opendir($path) ) {
		$blacklist = array('.', '..');
		while ( false !== ($file = readdir($handle)) )
			if ( !in_array($file, $blacklist) ) {
				$filepath = $path.$file;
				if ( is_dir($filepath) ) {
					if ( $file == $path2 ) $file = '[['.$file.']]';
					$dirlist .= ( $dirlist == "" ? "" : "," ).$file;
				}
			}
		closedir($handle);
	}
	if ( $path2 != "" ) {
		$dirlist2 = $path2;
		$path .= $path2."/";
		if ( is_dir($path) ) {
			if ( $handle = opendir($path) ) {
				$blacklist = array('.', '..');
				while ( false !== ($file = readdir($handle)) )
					if ( !in_array($file, $blacklist) ) {
						$filepath = $path.$file;
						if ( is_dir($filepath) )
							$dirlist2 .= ",*".$file;
					}
				closedir($handle);
			}
		}
		$dirlist = str_replace('[['.$path2.']]', $dirlist2, $dirlist);
	}

	/** This filter is documnted above. */
	die(esc_html(apply_filters('_sfu_ajax_action_read_subfolders', "sfu_read_subfolders:success:".sfu_plugin_encode_string($dirlist))));
}

/**
 * Initiate a File Download
 *
 * This function initiates a file download. It will first check whether the user
 * has the right to download the file. Then it will return an iframe element
 * that will start the download. Short life tokens are used in order to avoid
 * CSRF attacks. Download is executed outside Wordpress enviroment because some
 * times Wordpress environment outputs warnings that are downloaded with the
 * file, resulting in a broken download.
 *
 * @since 2.6.0
 */
function sfu_ajax_action_download_file_invoker() {
	global $sfu_user_state_handler;
	
	//security check to avoid CSRF attacks
	check_ajax_referer( 'sfu_download_file_invoker', 'nonce' );

	$_POST = stripslashes_deep($_POST);
	$_GET = stripslashes_deep($_GET);
	
	$file_code = (isset($_POST['file']) ? sanitize_text_field($_POST['file']) : (isset($_GET['file']) ? sanitize_text_field($_GET['file']) : ''));
	if ( $file_code == '' ) die();

	//check if user is allowed to download files
	if ( !current_user_can( 'manage_options' ) ) {
			die();
	}
	
	$cookies = array();
	$use_cookies = ( $sfu_user_state_handler == "dboption" && SFU_VAR("SFU_US_DBOPTION_BASE") == "cookies" );
	$filepath = "";
	$filetype = "normal";
	// if file_code is exportdata, then export of data has been requested and
	// we need to create a file with export data and recreate file_code
	// similarly, if file_code is debuglog, then export of debug_log.txt file
	// has been requested and we need to recreate file_code
	if ( ( substr($file_code, 0, 10) == "exportdata" || substr($file_code, 0, 8) == "debuglog" ) && current_user_can( 'manage_options' ) ) {
		if ( substr($file_code, 0, 10) == "exportdata" ) {
			$filetype = "exportdata";
			$params = null;
			$params_str = substr($file_code, 11);
			if ( trim($params_str) != "" ) $params = json_decode($params_str, true);
			$filepath = sfu_export_uploaded_files($params);
			if ( $filepath === false ) die();
			$file_code_clean = sfu_safe_store_filepath($filepath);
			$file_code = "exportdata".$file_code_clean;
		}
		else {
			$filetype = "debuglog";
			$filepath = sfu_debug_log_filepath();
			if ( !file_exists($filepath) ) die();
			$file_code_clean = sfu_safe_store_filepath($filepath);
			$file_code = "debuglog".$file_code_clean;
		}
	}
	//else get the file path from the safe
	else {
		$filepath = sfu_get_filepath_from_safe($file_code);
		if ( $filepath === false ) die();
		$abs_filepath = sfu_path_rel2abs(sfu_flatten_path($filepath));
		//reject download of blacklisted file types for security reasons
		if ( sfu_file_extension_blacklisted($abs_filepath) ) {
			/**
			 * Customise Output of Download Initiation Operation.
			 *
			 * This filter allows scripts to customise return of this function
			 * after finish of it.
			 *
			 * @since 3.11.0
			 *
			 * @param string $echo_str The return of the function.
			 */
			die(esc_html(apply_filters('_sfu_ajax_action_download_file_invoker', 'sfu_ajax_action_download_file_invoker:not_allowed:'.( isset($_POST['browser']) ? SFU_BROWSER_DOWNLOADFILE_NOTALLOWED : 'You are not allowed to download this file!' ))));
		}
		//for front-end browser apply sfu_browser_check_file_action filter to
		//allow or restrict the download
		if ( isset($_POST['browser']) ) {
			$changable_data["error_message"] = "";
			$filerec = sfu_get_file_rec($abs_filepath, true);
			$userdata = array();
			foreach ( $filerec->userdata as $data )
				array_push($userdata, array( "label" => $data->property, "value" => $data->propvalue ));
			$additional_data = array(
				"file_action"	=> "download",
				"filepath"		=> $abs_filepath,
				"uploaduser"	=> $filerec->uploaduserid,
				"userdata"		=> $userdata
			);
			/**
			 * Check if Action is Allowed in Front-End File Browser.
			 *
			 * This filter allows scripts to check whether the action on a file
			 * from the front-end file browser is allowed.
			 *
			 * @since 3.7.2
			 *
			 * @param array $changable_data {
			 *        Controls allowance or rejection of the action.
			 *
			 *        @type string $error_message An error message to return in
			 *              case the action must be rejected.
			 * }
			 * @param array $additional_data {
			 *        Additional data of the file action operation.
			 *
			 *        @type string $file_action The performed action.
			 *        @type string $filepath The full path of the file.
			 *        @type string $uploaduser The ID of the user who uploaded
			 *              the file.
			 *        @type array $userdata Each item of the array contains the
			 *              label and value of any additional userdata exist
			 *              together with the file.
			 * }
			 */
			$changable_data = apply_filters("sfu_browser_check_file_action", $changable_data, $additional_data);
			if ( $changable_data["error_message"] != "" )
				/** This filter is documented above. */
				die(esc_html(apply_filters('_sfu_ajax_action_download_file_invoker', 'sfu_ajax_action_download_file_invoker:not_allowed:'.$changable_data["error_message"])));
		}
		//for back-end browser check if user is allowed to perform this action
		//on this file
		if ( !sfu_current_user_owes_file($abs_filepath) ) die();
	}
	
	//generate download unique id to monitor this download
	$download_id = sfu_create_random_string(16);
	//store download status of this download in user state, so that it can be
	//changed by downloader script; it is noted that the downloader script
	//does not load WP environment, so in case of dboption it cannot access the
	//download status (which is stored in the database); however the downloader
	//script does not need to read it; it only needs to change it after the
	//download; so after the download, the downloader script loads WP
	//environment, so that it can change download status
	SFU_USVAR_store('sfu_download_status_'.$download_id, 'starting');
	//generate download monitor ticket which expires in 30sec and store it in
	//user state; it will be used as security measure for the monitor script
	//that will check download status; it is noted that there is no reason to
	//store download monitor ticket in a cookie in case of dboption, because it
	//is not needed to be read by the downloader script
	SFU_USVAR_store('sfu_download_monitor_ticket_'.$download_id, time() + 30);
	//create array to store all data that need to pass to the downloader; these
	//data will be saved in a file in tmp folder so that they can safely be read
	//by the downloader
	$downloader_data = array(
		//store the ticket id
		'ticket' => $download_id,
		//store the file type and the file path
		'type' => $filetype,
		'filepath' => $filepath,
		//store the user state handler
		'handler' => $sfu_user_state_handler,
		//download expires in 30sec
		'expire' => time() + 30,
		//store ABSPATH
		'sfu_ABSPATH' => sfu_abspath(),
		//store translatable strings
		'sfu_browser_downloadfile_notexist' => ( isset($_POST['browser']) ? SFU_BROWSER_DOWNLOADFILE_NOTEXIST : __('File does not exist!', 'simple-file-upload') ),
		'sfu_browser_downloadfile_failed' => ( isset($_POST['browser']) ? SFU_BROWSER_DOWNLOADFILE_FAILED : __('Could not download file!', 'simple-file-upload') ),
		//store sFTP/FTPS settings
		'sftp_settings' => '',
		'ftps_settings' => 'use_pasv='.( SFU_VAR("SFU_FTPS_USEPASSIVE") === "true" ? '1' : '0' ).'|use_pasvaddr='.( SFU_VAR("SFU_FTPS_USEPASVADDRESS") === "true" ? '1' : '0' ),
	);
	//store downloader data to a temporary file
	$tmpfile = sfu_store_downloader_data($downloader_data);

	//this routine returns a dynamically created iframe element, that will call
	//the actual download script; the actual download script runs outside
	//Wordpress environment in order to ensure that no php warnings or echo from
	//other plugins is generated, that could scramble the downloaded file; the
	//name of a temp file that contains data for the downloader is passed to the
	//iframe as a URL param
	$urlparams = 'source='.sfu_basename($tmpfile);
	$response["html"] = '<iframe src="'.SFU_DOWNLOADER_URL.'?'.$urlparams.'" style="display: none;"></iframe>';
	//if user state handler is set to dboption (cookies), then tickets and other
	//variables must pass to the download script as cookies; the cookies are
	//passed in the response of this function, so that the client browser can
	//add them in cookies by executing sfu_add_cookies() function
	$response["js"] = '';
	$response = sfu_encode_array_to_string($response);

	/** This filter is documented above. */
	die(esc_html(apply_filters('_sfu_ajax_action_download_file_invoker', 'sfu_ajax_action_download_file_invoker:sfu_download_id;'.$download_id.':'.$response)));
}

/**
 * Monitor a File Download
 *
 * This function monitors a file download and performs post-download actions in
 * case the download has ended.
 *
 * @since 2.6.0
 */
function sfu_ajax_action_download_file_monitor() {
	//security check to avoid CSRF attacks
	check_ajax_referer( 'sfu_download_file_invoker', 'nonce' );
	
	$_POST = stripslashes_deep($_POST);
	$_GET = stripslashes_deep($_GET);

	$file_code = (isset($_POST['file']) ? sfu_sanitize_code($_POST['file']) : (isset($_GET['file']) ? sfu_sanitize_code($_GET['file']) : ''));
	$id = (isset($_POST['id']) ? sfu_sanitize_code($_POST['id']) : (isset($_GET['id']) ? sfu_sanitize_code($_GET['id']) : ''));
	if ( $file_code == '' || $id == '' ) die();
	
	//ensure that this is not a CSRF attack by checking validity of a security
	//ticket
	if ( !SFU_USVAR_exists('sfu_download_monitor_ticket_'.$id) || time() > intval(SFU_USVAR('sfu_download_monitor_ticket_'.$id)) ) {
		SFU_USVAR_unset('sfu_download_monitor_ticket_'.$id);
		SFU_USVAR_unset('sfu_download_status_'.$id);
		die();
	}
	//destroy monitor ticket so it cannot be used again
	SFU_USVAR_unset('sfu_download_monitor_ticket_'.$id);
	
	//initiate loop of 30secs to check the download status of the file;
	//the download status is controlled by the actual download script;
	//if the file finishes within the 30secs of the loop, then this routine logs
	//the action and notifies the client side about the download status of the
	//file, otherwise an instruction to the client side to repeat this routine
	//and wait for another 30secs is dispatched
	$end_time = time() + 30;
	$upload_ended = false;
	$download_status = "";
	while ( time() < $end_time ) {
		$upload_ended = false;
		if ( SFU_USVAR_exists('sfu_download_status_'.$id) ) {
			$download_status = SFU_USVAR('sfu_download_status_'.$id);
			$upload_ended = ( $download_status == 'downloaded' || $download_status == 'failed' ? true : false );
		}
		if ( $upload_ended ) break;
		usleep(100);
	}
	
	if ( $upload_ended ) {
		$upload_result = ( $download_status == 'downloaded' || $download_status == 'failed' ? $download_status : "" );
		SFU_USVAR_unset('sfu_download_status_'.$id);
		$user = wp_get_current_user();
//		$filepath = sfu_plugin_decode_string($file_code);
		$filepath = sfu_get_filepath_from_safe($file_code);
		if ( $filepath === false ) die();
		$filepath = sfu_path_rel2abs(sfu_flatten_path($filepath));
		sfu_log_action('download', $filepath, $user->ID, '', 0, 0, '', null);
		/**
		 * Customise Output of Download Monitoring Operation.
		 *
		 * This filter allows scripts to customise return of this function after
		 * finish of it.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The return of the function.
		 */
		die(esc_html(apply_filters('_sfu_ajax_action_download_file_monitor', 'sfu_ajax_action_download_file_monitor:'.$upload_result.':')));
	}
	else {
		//regenerate monitor ticket
		SFU_USVAR_store('sfu_download_monitor_ticket_'.$id, time() + 30);
		/** This filter is documented above. */
		die(esc_html(apply_filters('_sfu_ajax_action_download_file_monitor', 'sfu_ajax_action_download_file_monitor:repeat:'.$id)));
	}
}

/**
 * Get View Log Page
 *
 * This function returns the HTML code of a specific page of View Log feature of
 * the plugin in Dashboard.
 *
 * @since 3.5.0
 */
function sfu_ajax_action_get_historylog_page() {
	if ( !isset($_POST['token']) || !isset($_POST['page']) ) die();
	check_ajax_referer( 'sfu-historylog-page', 'token' );
	if ( !current_user_can( 'manage_options' ) ) die();
	if ( SFU_VAR("SFU_HISTORYLOG_TABLE_MAXROWS") <= 0 ) die();
	
	$_POST = stripslashes_deep($_POST);
	
	$page = sfu_sanitize_int($_POST['page']);
	$rows = sfu_view_log($page, true);
	
	/**
	 * Customise Output of View Log Page Retrieval.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 3.11.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	die(esc_html(apply_filters('_sfu_ajax_action_get_historylog_page', 'sfu_historylog_page_success:'.sfu_plugin_encode_string($rows))));
}

/**
 * Get Uploaded Files Page
 *
 * This function returns the HTML code of a specific page of Uploaded Files area
 * of the plugin in Dashboard.
 *
 * @since 4.7.0
 */
function sfu_ajax_action_get_uploadedfiles_page() {
	if ( !isset($_POST['token']) || !isset($_POST['page']) ) die();
	check_ajax_referer( 'sfu-uploadedfiles-page', 'token' );
	if ( !current_user_can( 'manage_options' ) ) die();
	if ( SFU_VAR("SFU_UPLOADEDFILES_TABLE_MAXROWS") <= 0 ) die();
	
	$_POST = stripslashes_deep($_POST);
	
	$page = sfu_sanitize_int($_POST['page']);
	$rows = sfu_uploadedfiles_manager($page, true);
	
	/**
	 * Customise Output of Uploaded Files Page Retrieval.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 4.7.0
	 *
	 * @param string $echo_str The return of the function.
	 */
	die(esc_html(apply_filters('_sfu_ajax_action_get_uploadedfiles_page', 'sfu_uploadedfiles_page_success:'.sfu_plugin_encode_string($rows))));
}

/**
 * Get File Browser Page
 *
 * This function returns the HTML code of a specific page of File Browser
 * feature of the plugin in Dashboard.
 *
 * @since 4.6.1
 */
function sfu_ajax_action_get_adminbrowser_page() {
	if ( !isset($_POST['code']) || !isset($_POST['token']) || !isset($_POST['page']) ) die();

	$_POST = stripslashes_deep($_POST);
	
	check_ajax_referer( 'sfu-adminbrowser-page', 'token' );
	if ( !current_user_can( 'manage_options' ) ) die();
	if ( SFU_VAR("SFU_ADMINBROWSER_TABLE_MAXROWS") <= 0 ) die();
	
	$code = sfu_sanitize_code($_POST['code']);
	$page = sfu_sanitize_int($_POST['page']);
	//get list of files
	$rows = sfu_browse_files($code, $page, true);
	
	/**
	 * Customise Output of File Browser Page Retrieval.
	 *
	 * This filter allows scripts to customise return of this function after
	 * finish of it.
	 *
	 * @since 4.6.1
	 *
	 * @param string $echo_str The return of the function.
	 */
	die(esc_html(apply_filters('_sfu_ajax_action_get_adminbrowser_page', 'sfu_adminbrowser_page_success:'.sfu_plugin_encode_string($rows))));
}

/**
 * Include a File in Plugin Database
 *
 * This function includes a file in the plugin database.
 *
 * @since 3.8.2
 */
function sfu_ajax_action_include_file() {
	//security check to avoid CSRF attacks
	check_ajax_referer( 'sfu_include_file', 'nonce' );
	
	$_POST = stripslashes_deep($_POST);
	$_GET = stripslashes_deep($_GET);

	$file_code = (isset($_POST['file']) ? sanitize_text_field($_POST['file']) : (isset($_GET['file']) ? sanitize_text_field($_GET['file']) : ''));
	if ( $file_code == '' ) die();

	if ( !current_user_can( 'manage_options' ) ) die();
	
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	if ( $plugin_options['includeotherfiles'] != "1" ) die();
	
	$dec_file = sfu_get_filepath_from_safe($file_code);
	if ( $dec_file === false ) die();

	$user = wp_get_current_user();
	$dec_file = sfu_path_rel2abs(sfu_flatten_path($dec_file));
	$fileid = sfu_log_action('include', $dec_file, $user->ID, '', '', get_current_blog_id(), '', null);
	
	if ( $fileid !== false ) {
		/**
		 * Customise Output of File Inclusion Operation.
		 *
		 * This filter allows scripts to customise return of this function after
		 * finish of it.
		 *
		 * @since 3.11.0
		 *
		 * @param string $echo_str The return of the function.
		 */
		die(esc_html(apply_filters('_sfu_ajax_action_include_file', "sfu_include_file:success:".$fileid)));
	}
	/** This filter is documented above. */
	else die(esc_html(apply_filters('_sfu_ajax_action_include_file', 'sfu_include_file:fail:')));
}

/**
 * Update WPFilebase Manager Plugin
 *
 * This function instructs WPFilebase Manager plugin to synchronize its list of
 * files, after a file upload.
 *
 * @since 2.4.1
 */
function sfu_ajax_action_notify_wpfilebase() {
	check_ajax_referer( 'sfu-uploader-nonce', 'nonce' );
	
	$_POST = stripslashes_deep($_POST);
	$_GET = stripslashes_deep($_GET);

	$params_index = (isset($_POST['params_index']) ? sanitize_text_field($_POST['params_index']) : (isset($_GET['params_index']) ? sanitize_text_field($_GET['params_index']) : ''));
	$session_token = (isset($_POST['session_token']) ? sanitize_text_field($_POST['session_token']) : (isset($_GET['session_token']) ? sanitize_text_field($_GET['session_token']) : ''));
	if ( $params_index == '' || $session_token == '' ) die();

	$arr = sfu_get_params_fields_from_index($params_index, $session_token);
	//check referer using server sessions to avoid CSRF attacks
	if ( SFU_USVAR("sfu_token_".$arr['shortcode_id']) != $session_token ) die();

	//execute WPFilebase plugin sunchronization by calling 'wpfilebase_sync'
	//action
	do_action('wpfilebase_sync');

	die();
}

/**
 * Get List of Users
 *
 * This function returns a list of users meeting specific criteria. Only the
 * first 100 users will be returned, for avoiding performance issues.
 *
 * @since 4.5.0
 */
function sfu_ajax_action_pdusers_get_users() {
	//security check to avoid CSRF attacks
	$nonce = ( isset($_POST['nonce']) ? sanitize_text_field( wp_unslash ( $_POST['nonce'] ) ) : '' );
	if ( !wp_verify_nonce($nonce, 'sfu_edit_policy') ) die();

	$_POST = stripslashes_deep($_POST);
	$_GET = stripslashes_deep($_GET);

	$query = (isset($_POST['query']) ? sanitize_text_field($_POST['query']) : (isset($_GET['query']) ? sanitize_text_field($_GET['query']) : ''));
	if ( $query == '' ) die();

	if ( !current_user_can( 'manage_options' ) ) die();

	$args = array(
		'search'         => $query,
		'search_columns' => array( 'user_login', 'display_name' ),
		'fields'		 => array( 'user_login', 'display_name' ),
		'number'		 => 100
	);
	/** This filter is documented in lib/sfu_admin_browser.php */
	$args = apply_filters("_sfu_get_users", $args, "manage_pdusers");
	$users = get_users($args);
	
	die(esc_html("pdusers_get_users:".sfu_encode_array_to_string($users)));
}

