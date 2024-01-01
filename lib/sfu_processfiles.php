<?php

/**
 * Process Uploaded Files 
 *
 * This file contains the functions that process the uploaded files.
 *
 * @link /lib/sfu_processfiles.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 2.1.2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function sfu_process_files_queue($params, $method) {
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );
	
	$sid = $params["uploadid"];
	$unique_id = ( isset($_POST['uniqueuploadid_'.$sid]) ? sanitize_text_field($_POST['uniqueuploadid_'.$sid]) : '' );
	$queue = "sfu_queue_".$unique_id;
	if ( $unique_id != "" ) {
		$queue_id = sfu_create_random_string(16);
		sfu_join_queue($queue, $queue_id);
		while (true) {
			$cur_id = sfu_get_queue_thread($queue);
			if ( $cur_id == $queue_id ) break;
			usleep(100000);
		}
	}
	$queue_count = intval(sfu_get_option("sfu_queue_".$unique_id."_count", 0, "string")) + 1;
	$chunk_data = explode(",", ( isset($_POST['chunk_data']) ? sanitize_text_field($_POST['chunk_data']) : "0,0,0,0," ));
	if ( count($chunk_data) != 5 ) $chunk_data = array( "0", "0", "0", "0", "" );
	list($file_id, $file_size, $chunk_count, $chunk_id, $filename_enc) = $chunk_data;
	$file_id = sfu_sanitize_int($file_id);
	$file_size = sfu_sanitize_int($file_size);
	$chunk_id = sfu_sanitize_int($chunk_id);
	sfu_update_option("sfu_queue_".$unique_id."_count", $queue_count, "string", false, "sfu_queue");
	/*if ( $queue_count >= 3 && $queue_count <= 5 ) $ret = "abort";
	else */$ret = sfu_process_files_net($params, $method);
	sfu_advance_queue($queue);
	return $ret;
}

function sfu_process_files($params, $method) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );
	
	$sid = $params["uploadid"];
	$sesid = sfu_get_session_id();
	$user = wp_get_current_user();
	if ( 0 == $user->ID ) {
		$user_id = 0;
		$user_login = "guest";
		$user_email = "";
		$is_admin = false;
	}
	else {
		$user_id = $user->ID;
		$user_login = $user->user_login;
		$user_email = $user->user_email;
		$is_admin = current_user_can('manage_options');
	}
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$unique_id = ( isset($_POST['uniqueuploadid_'.$sid]) ? sanitize_text_field($_POST['uniqueuploadid_'.$sid]) : '' );
	// determine if this routine is only for checking the file
	$only_check = ( isset($_POST['only_check']) ? ( $_POST['only_check'] == "1" ) : false );
	// determine if this is an upload without a file
	$nofileupload = ( $params["allownofile"] == "true" && isset($_POST['nofileupload_'.$sid]) ? ( $_POST['nofileupload_'.$sid] == "1" ) : false );
	$force_notifications = ( SFU_VAR("SFU_FORCE_NOTIFICATIONS") == "true" );
	$consent_revoked = ( $plugin_options["personaldata"] == "1" && $params["consent_result"] == "0" );
	$not_store_files = ( $params["personaldatatypes"] == "userdata and files" );
	$empty_userdata_fields = $params["userdata_fields"];
	$store_nothing = ( $consent_revoked && $not_store_files );

	$suppress_admin_messages = ( $params["adminmessages"] != "true" || !$is_admin );
	$success_count = 0;
	$warning_count = 0;
	$error_count = 0;
	$default_colors = sfu_prepare_message_colors(SFU_VAR("SFU_DEFAULTMESSAGECOLORS"));
	$notify_by_email = 0;
	$notify_target_path_list = array();
	$uploadedfile = 'uploadedfile_'.$sid;
	$hiddeninput = 'hiddeninput_'.$sid;
	$allowed_patterns = explode(",",$params["uploadpatterns"]);
	foreach ($allowed_patterns as $key => $allowed_pattern) {
		$allowed_patterns[$key] = trim($allowed_pattern);
	}
	$userdata_fields = $params["userdata_fields"]; 
	foreach ( $userdata_fields as $userdata_key => $userdata_field ) {
		$userdata_fields[$userdata_key]["value"] = ( isset($_POST[$hiddeninput.'_userdata_'.$userdata_key]) ? sanitize_textarea_field($_POST[$hiddeninput.'_userdata_'.$userdata_key]) : "" );
	}
	$params_output_array["version"] = "full";
	$params_output_array["general"]['shortcode_id'] = $sid;
	$params_output_array["general"]['unique_id'] = $unique_id;
	$params_output_array["general"]['state'] = 0;
	$params_output_array["general"]['files_count'] = 0;
	$params_output_array["general"]['update_wpfilebase'] = "";
	$params_output_array["general"]['redirect_link'] = ( $params["redirect"] == "true" ? $params["redirectlink"] : "" );
	$params_output_array["general"]['upload_finish_time'] = 0;
	$params_output_array["general"]['message'] = "";
	$params_output_array["general"]['message_type'] = "";
	$params_output_array["general"]['admin_messages']['wpfilebase'] = "";
	$params_output_array["general"]['admin_messages']['notify'] = "";
	$params_output_array["general"]['admin_messages']['redirect'] = "";
	$params_output_array["general"]['admin_messages']['other'] = "";
	$params_output_array["general"]['errors']['wpfilebase'] = "";
	$params_output_array["general"]['errors']['notify'] = "";
	$params_output_array["general"]['errors']['redirect'] = "";
	$params_output_array["general"]['color'] = $default_colors['color'];
	$params_output_array["general"]['bgcolor'] = $default_colors['bgcolor'];
	$params_output_array["general"]['borcolor'] = $default_colors['borcolor'];
	$params_output_array["general"]['notify_by_email'] = 0;
	$params_output_array["general"]['fail_message'] = "";
	$params_output_array["general"]['fail_admin_message'] = "";
	/* safe_output is a minimized version of params_output_array, that is passed as text, in case JSON parse fails
	   its data are separated by semicolon (;) and are the following:
		upload state: the upload state number
		default colors: the default color, bgcolor and borcolor values, separated by comma(,)
		file_count: the number of files processed
		filedata: message type, header, message and admin message of each file, encoded and separated by comma (,) */
	$params_output_array["general"]['safe_output'] = "";
	/* js_script is javascript code that is executed after each file upload and is defined in sfu_after_file_upload action */
	$params_output_array["general"]['js_script'] = "";

	/* adjust $uploadedfile variable (holding file data) if this is a redirection caused because the browser of the user could not handle AJAX upload */
	if ( isset($_FILES[$uploadedfile.'_redirected']) ) $uploadedfile .= '_redirected';
	/* notify admin if this is a redirection caused because the browser of the user could not handle AJAX upload */
	$params_output_array["general"]['admin_messages']['other'] = $params['adminerrors'];

	$uploadedfile_props = array();
	if ( isset($_FILES[$uploadedfile]['name']) || $only_check || $nofileupload ) {
		$files_count = 1;
		// in case of checking of file or no file upload, then the $_FILES
		// variable has not been set because no file has been uploaded,
		// so we set it manually in order to allow the routine to continue
		if ( $only_check || $nofileupload ) {
			//use sfu_basename() function to avoid directory traversal attacks
			$uploadedfile_name_hex = ( isset($_POST[$uploadedfile.'_name']) ? sfu_sanitize_hex($_POST[$uploadedfile.'_name']) : '' );
			$uploadedfile_props['name'] = sanitize_text_field(sfu_basename(sfu_plugin_decode_string($uploadedfile_name_hex)));
			$uploadedfile_props['type'] = 'any';
			$uploadedfile_props['tmp_name'] = 'any';
			$uploadedfile_props['error'] = '';
			$uploadedfile_props['size'] = ( isset($_POST[$uploadedfile.'_size']) ? sfu_sanitize_int($_POST[$uploadedfile.'_size']) : '0' );
		}
		elseif ( !is_array($_FILES[$uploadedfile]['name']) ) {
			$uploadedfile_props['name'] = ( isset($_FILES[$uploadedfile]['name']) ? sanitize_text_field($_FILES[$uploadedfile]['name']) : '' );
			$uploadedfile_props['type'] = ( isset($_FILES[$uploadedfile]['type']) ? sanitize_text_field($_FILES[$uploadedfile]['type']) : '' );
			$uploadedfile_props['tmp_name'] = ( isset($_FILES[$uploadedfile]['tmp_name']) ? sanitize_text_field($_FILES[$uploadedfile]['tmp_name']) : '' );
			$uploadedfile_props['error'] = ( isset($_FILES[$uploadedfile]['error']) ? sanitize_text_field($_FILES[$uploadedfile]['error']) : '' );
			$uploadedfile_props['size'] = ( isset($_FILES[$uploadedfile]['size']) ? sanitize_text_field($_FILES[$uploadedfile]['size']) : '' );			
		}
		else {
			$uploadedfile_props['name'] = ( isset($_FILES[$uploadedfile]['name']) ? array_map('sanitize_text_field', $_FILES[$uploadedfile]['name']) : array() );
			$uploadedfile_props['type'] = ( isset($_FILES[$uploadedfile]['type']) ? array_map('sanitize_text_field', $_FILES[$uploadedfile]['type']) : array() );
			$uploadedfile_props['tmp_name'] = ( isset($_FILES[$uploadedfile]['tmp_name']) ? array_map('sanitize_text_field', $_FILES[$uploadedfile]['tmp_name']) : array() );
			$uploadedfile_props['error'] = ( isset($_FILES[$uploadedfile]['error']) ? array_map('sanitize_text_field', $_FILES[$uploadedfile]['error']) : array() );
			$uploadedfile_props['size'] = ( isset($_FILES[$uploadedfile]['size']) ? array_map('sanitize_text_field', $_FILES[$uploadedfile]['size']) : array() );
		}
	}
	else $files_count = 0;
	$params_output_array["general"]['files_count'] = $files_count;
	// index of uploaded file in case of ajax uploads (in ajax uploads only one file is uploaded in every ajax call)
	// the index is used to store any file data in session variables, in case the file is uploaded in two or more passes
	// (like the case were in the first pass it is only checked) 
	$single_file_index = ( isset($_POST[$uploadedfile.'_index']) ? sanitize_text_field($_POST[$uploadedfile.'_index']) : -1 );
	$single_file_index = sfu_sanitize_int($single_file_index);

	/* append userdata fields to upload path */
	$search = array ( );	 
	$replace = array ( );
	foreach ( $userdata_fields as $userdata_key => $userdata_field ) { 
		$ind = 1 + $userdata_key;
		array_push($search, '/%userdata'.$ind.'%/');  
		array_push($replace, $userdata_field["value"]);
	}   
	$params["uploadpath"] =  preg_replace($search, $replace, $params["uploadpath"]);

	/* append subfolder name to upload path */
	if ( $params["askforsubfolders"] == "true" ) {
		if ( $params["subfoldertree"] == "auto+" && $params['subdir_selection_index'] != '' ) {
			if ( substr($params["uploadpath"], -1, 1) == "/" ) $params["uploadpath"] .= $params['subdir_selection_index'];
			else $params["uploadpath"] .= '/'.$params['subdir_selection_index'];			
		}
		elseif ( $params["subfoldertree"] != "auto+" && $params['subdir_selection_index'] >= 1 ) {
			if ( substr($params["uploadpath"], -1, 1) == "/" ) $params["uploadpath"] .= $params['subfoldersarray'][$params['subdir_selection_index']];
			else $params["uploadpath"] .= '/'.$params['subfoldersarray'][$params['subdir_selection_index']];
		}
	}

	/* if webcam uploads are enabled, then correct the filename */
	if ( strpos($params["placements"], "webcam") !== false && $params["webcam"] == "true" && isset($_POST[$uploadedfile.'_isblob']) && $_POST[$uploadedfile.'_isblob'] == "1" ) {
			$initial_file_name = ( isset($uploadedfile_props['name']) ? $uploadedfile_props['name'] : '' );
		$initial_file_name = sanitize_file_name($initial_file_name);
		$dotfileext = sfu_fileext($initial_file_name, true);
		$file_name = sfu_filename($initial_file_name);
		if ( $file_name == "videostream" ) $file_name = $params["videoname"];
		else $file_name = $params["imagename"];
		$search = array ('/%userid%/', '/%username%/', '/%blogid%/', '/%pageid%/', '/%pagetitle%/');	
		$replace = array ($user_id, $user_login, $params['blogid'], $params['pageid'], sanitize_text_field(get_the_title($params['pageid'])));
		foreach ( $userdata_fields as $userdata_key => $userdata_field ) { 
			$ind = 1 + $userdata_key;
			array_push($search, '/%userdata'.$ind.'%/');  
			array_push($replace, $userdata_field["value"]);
		}   
		$file_name = preg_replace($search, $replace, $file_name);
		//avoid directory traversal by using sfu_basename
		$file_name = sfu_basename($file_name);
			$uploadedfile_props['name'] = $file_name.$dotfileext;
	}
	
	if ( $files_count == 1 ) {

		foreach ( $uploadedfile_props as $key => $prop )
				$fileprops[$key] = $prop;

		$sftp_not_supported = false;
		$ftps_not_supported = false;
		$upload_path_forbidden = false;
		$upload_path_ok = false;
		$allowed_file_ok = false;
		$security_check_result = "";
		$not_allowed_admin_error = "";
		$size_file_ok = false;
		$size_file_phpenv_ok = true;
		$ignore_server_actions = false;
		$fail_reason = "";
		$file_output['color'] = $default_colors['color'];
		$file_output['bgcolor'] = $default_colors['bgcolor'];
		$file_output['borcolor'] = $default_colors['borcolor'];
		$file_output['header'] = "";
		$file_output['message'] = "";
		$file_output['message_type'] = "";
		$file_output['admin_messages'] = "";
		$file_output['uploaded_file_props'] = "";
		$fileid = -1;

		//calculate index of file
		$real_file_index = $single_file_index;
		if ( $single_file_index == -1 ) $real_file_index = ( isset($i) ? $i : 0 );
		// determine if file data have been saved to session variables, due to a previous pass of this file
		$file_map = "filedata_".$unique_id."_".$real_file_index;
		// retrieve unique id of the file, used in filter actions for identifying each separate file
		if ( SFU_USVAR_exists($file_map) ) {
			$file_map_arr = SFU_USVAR($file_map);
			$file_unique_id = ( is_array($file_map_arr) ? sfu_sanitize_code($file_map_arr['file_unique_id']) : '' );
		}
		else $file_unique_id = '';
		$filedata_previously_defined = ( $file_unique_id != '' );
		/* generate unique id for each file for use in filter actions if it has not been previously defined */
		if ( !$filedata_previously_defined )
			$file_unique_id = sfu_create_random_string(20);

		/* Get uploaded file size in Mbytes */
		// correct file size in case of checking of file or no file upload
		// otherwise $upload_file_size will be zero and the routine will fail
		if ( $only_check || $nofileupload ) {
			$upload_file_size = $fileprops['size'];
			if ( $upload_file_size == 0 ) $upload_file_size ++;
		}
		else {
			$upload_file_size = filesize($fileprops['tmp_name']);
			if ( $upload_file_size == 0 && file_exists($fileprops['tmp_name']) && $fileprops['error'] == 0 ) $upload_file_size ++;
		}
		$upload_file_size_MB = $upload_file_size / 1024 / 1024;
		
		$only_filename = $fileprops['name'];
		$target_path = sfu_upload_plugin_full_path($params).$only_filename;

		if ( $upload_file_size > 0 ) {
			/* Section to perform filter action sfu_before_file_check before file is checked in order to perform
			   any filename or userdata modifications or reject the upload of the file by setting error_message item
			   of $ret_data array to a non-empty value */
			$filter_error_message = '';
			$filter_admin_message = '';
			if ( $file_unique_id != '' && !$filedata_previously_defined ) {
				// get correct file size
				if ( $only_check || $nofileupload ) $filesize = $fileprops['size'];
				else $filesize = filesize($fileprops['tmp_name']);
				/* store file data and upload result to filedata session array 
				   for use by after_upload filters */
				if ( !$nofileupload ) {
					if ( !SFU_USVAR_exists("filedata_".$unique_id) ) SFU_USVAR_store("filedata_".$unique_id, array());
					$filedata_id = SFU_USVAR("filedata_".$unique_id);
					if ( !is_array($filedata_id) ) $filedata_id = array();
					$filedata_id[$real_file_index] = array(
						"file_unique_id"	=> $file_unique_id,
						"original_filename"	=> $only_filename,
						"filesize" 			=> $filesize,
					);
					SFU_USVAR_store("filedata_".$unique_id, $filedata_id);
				}
				// prepare parameters for sfu_before_file_check filter
				// if this is a no file upload the prepare parameters for
				// sfu_before_data_submit filter
				if ( !$nofileupload ) $changable_data['file_path'] = $target_path;
				$changable_data['user_data'] = $userdata_fields;
				$changable_data['error_message'] = $filter_error_message;
				$changable_data['admin_message'] = $filter_admin_message;
				$additional_data['shortcode_id'] = $sid;
				$additional_data['unique_id'] = $unique_id;
				if ( !$nofileupload ) $additional_data['file_unique_id'] = $file_unique_id;
				if ( !$nofileupload ) $additional_data['file_size'] = $filesize;
				$additional_data['user_id'] = $user->ID;
				$additional_data['page_id'] = $params["pageid"];
				if ( !$nofileupload ) {
					/**
					 * Custom Actions Before File Checks
					 * 
					 * Allow custom operations to be executed when the uploaded
					 * file is checked. This filter can change several
					 * properties of the file and also abort the upload.
					 *
					 * @since 2.4.1
					 *
					 * @param array $changable_data {
					 *     Parameters to return to the plugin.
					 *
					 *     @type array $file_path The target file path.
					 *     @type array $user_data Not userdata fields.
					 *     @type string $error_message A custom error message.
					 *           If it is not empty then the upload will be
					 *           aborted.
					 *     @type string $admin_message A custom admin error
					 *           message.
					 * }
					 * @param array $additional_data {
					 *     Additional parameters of the upload.
					 *
					 *     @type string $shortcode_id The shortcode ID of the
					 *           upload form.
					 *     @type string $unique_id The unique ID of the upload.
					 *     @type string $file_unique_id The unique ID of the
					 *           file.
					 *     @type string $file_size The file size.
					 *     @type string $user_id The uploader user ID.
					 *     @type string $page_id The page ID with the upload
					 *           form.
					 * }
					 */
					$ret_data = apply_filters('sfu_before_file_check', $changable_data, $additional_data);
				}
				else {
					/**
					 * Custom Actions Before Data Submission
					 * 
					 * Allow custom operations to be executed when the submitted
					 * data are checked. This filter can change the submitted
					 * data and also abort the submission.
					 *
					 * @since 3.11.0
					 *
					 * @param array $changable_data {
					 *     Parameters to return to the plugin.
					 *
					 *     @type array $user_data Not userdata fields.
					 *     @type string $error_message A custom error message.
					 *           If it is not empty then the upload will be
					 *           aborted.
					 *     @type string $admin_message A custom admin error
					 *           message.
					 * }
					 * @param array $additional_data {
					 *     Additional parameters of the upload.
					 *
					 *     @type string $shortcode_id The shortcode ID of the
					 *           upload form.
					 *     @type string $unique_id The unique ID of the upload.
					 *     @type string $user_id The uploader user ID.
					 *     @type string $page_id The page ID with the upload
					 *           form.
					 * }
					 */
					$ret_data = apply_filters('sfu_before_data_submit', $changable_data, $additional_data);
				}
				if ( !$nofileupload ) $target_path = $ret_data['file_path'];
				if ( !$nofileupload ) $only_filename = sfu_basename($target_path);
				$userdata_fields = $ret_data['user_data'];
				$filter_error_message = $ret_data['error_message'];
				$filter_admin_message = $ret_data['admin_message'];
				// if this is a file check, which means that a second pass of
				// the file will follow, then we do not want to apply the
				// filters again, so we store the changable data to session
				// variables for this specific file
				if ( $only_check && !$nofileupload ) {
					if ( !SFU_USVAR_exists($file_map) ) SFU_USVAR_store($file_map, array());
					$file_map_arr = SFU_USVAR($file_map);
					if ( !is_array($file_map_arr) ) $file_map_arr = array();
					$file_map_arr['file_unique_id'] = $file_unique_id;
					$file_map_arr['filepath'] = $target_path;
					$file_map_arr['filepath_final'] = false;
					$file_map_arr['userdata'] = $userdata_fields;
					SFU_USVAR_store($file_map, $file_map_arr);
				}
			}
			// if this is a second pass of the file, because a first pass with
			// file checking was done before, then retrieve file data that may
			// have previously changed because of application of filters
			if ( $filedata_previously_defined ) {
				$file_map_arr = SFU_USVAR($file_map);
				if ( !is_array($file_map_arr) ) $file_map_arr = array();
				$target_path = strip_tags($file_map_arr['filepath']);
				$only_filename = sfu_basename($target_path);
				$userdata_fields = sfu_sanitize_userdata_fields($file_map_arr['userdata']);
			}
			if ( $filter_error_message != '' ) {
				// errorabort flag designates that file will be aborted and no
				// resuming will be attempted
				$file_output['message_type'] = "errorabort";
				$fail_reason = "filter:".( !$nofileupload ? "sfu_before_file_check" : "" );
				$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], $filter_error_message);
				if ( $filter_admin_message != '' )
					$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $filter_admin_message);
			}
			/* Perform security test for denial-of-service (DOS) attacks by
			   counting the number of files that have been uploaded within a
			   specific time interval, if DOS Attack Check is enabled. If the
			   number of files exceeds the limit then the file is rejected and a
			   message is sent to the administrator. */
			elseif ( SFU_VAR("SFU_DOS_ATTACKS_CHECK") == "true" && sfu_check_DOS_attack() ) {
				//notify admin about DOS attacks
				$last_notification = sfu_get_option("sfu_admin_notification_about_DOS", null);
				if ( $last_notification == null || time() - (int)$last_notification > (int)SFU_VAR("SFU_DOS_ATTACKS_ADMIN_EMAIL_FREQUENCY") ) {
					$home = get_option("home");
					$subject = str_replace("{SITE}", $home, SFU_WARNING_POTENTIAL_DOS_EMAIL_SUBJECT);
					$message = str_replace(array( "{SITE}", "{FILENUM}", "{INTERVAL}" ), array( $home, SFU_VAR("SFU_DOS_ATTACKS_FILE_LIMIT"), SFU_VAR("SFU_DOS_ATTACKS_TIME_INTERVAL") ), SFU_WARNING_POTENTIAL_DOS_EMAIL_MESSAGE);
					sfu_notify_admin($subject, $message);
					sfu_update_option("sfu_admin_notification_about_DOS", time(), "integer", false);
				}
				// errorabort flag designates that file will be aborted and no
				// resuming will be attempted
				$file_output['message_type'] = "errorabort";
				$fail_reason = "dos_attack";
				$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_DOS_ATTACK);
				$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], SFU_ERROR_ADMIN_DOS_ATTACK);
			}
			else {
				if ( !$nofileupload ) {
					/* generate safe filename by removing invalid characters if
					   forcefilename is deactivated */
					if ( $params['forcefilename'] != "true" ) $only_filename = sfu_upload_plugin_clean( $only_filename );
					/* in case that forcefilename is activated then strip tags
					   as a minimum measure against hacking */
					else $only_filename = strip_tags( $only_filename );
					//reconstruct target_path
					$target_path = sfu_basedir($target_path).$only_filename;

					/* if medialink or postlink is activated then the
					   target path becomes the current wordpress upload
					   folder */
					if ( $params["medialink"] == "true" || $params["postlink"] == "true" ) {
						$mediapath = wp_upload_dir();
						$target_path = $mediapath['path'].'/'.$only_filename;
					}
					/* Check if this is an sftp upload and sftp is supported */
					if ( substr($target_path, 0, 7) == "sftp://" && !function_exists("ssh2_connect") ) {
						$upload_path_ok = false;
						$sftp_not_supported = true;
					}
					/* Check if this is an ftps upload and ftps is supported */
					elseif ( substr($target_path, 0, 7) == "ftps://" && !function_exists("ftp_ssl_connect") ) {
						$upload_path_ok = false;
						$ftps_not_supported = true;
					}
					/* Check if upload path is forbidden */
					elseif ( sfu_is_dir_blacklisted( sfu_basedir($target_path) ) ) {		
						$upload_path_ok = false;
						$upload_path_forbidden = true;
					}
					/* Check if upload path exists */
					elseif ( sfu_is_dir( sfu_basedir($target_path), $params["ftpinfo"] ) ) {		
						$upload_path_ok = true;
					}
					/* Attempt to create path if user has selected to do so */ 
					else if ( $params["createpath"] == "true" ) {
						$sfu_create_directory_ret = sfu_create_directory(sfu_basedir($target_path), $params["accessmethod"], $params["ftpinfo"], $params["ftppassivemode"]);
						if ( $sfu_create_directory_ret != "" ) {
							$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $sfu_create_directory_ret);
						}
						if ( sfu_is_dir( sfu_basedir($target_path), $params["ftpinfo"] ) ) {		
							$upload_path_ok = true;
						}
					}

					/* File name control, reject files with .php, .js (and
					   other) extensions for security reasons. This is the first
					   pass of extension control, which only checks the
					   filename. A second pass is performed after the file
					   has completely uploaded, using WP inherent file extension
					   control, which provides better security. */
					if ( !sfu_file_extension_blacklisted(strtolower($only_filename)) )
						foreach ($allowed_patterns as $allowed_pattern) {
							if ( sfu_file_extension_matches_pattern($allowed_pattern, strtolower($only_filename)) ) {
								$allowed_file_ok = true;
								break ;
							}
						}
					
					/* File contents control. It checks if file contents contain
                       PHP tags. By default, it checks only common images types
					   that may be executed, however it can be extended to check
					   all files by setting SFU_CHECKPHPTAGS_FILETYPES variable
					   to 'all'. */
					if ( $allowed_file_ok && is_uploaded_file($fileprops['tmp_name']) && !$only_check ) {
						//$allowed_file_ok = !sfu_file_has_php_tags($fileprops['tmp_name'], strtolower(sfu_fileext($only_filename)));
						$security_check = sfu_during_upload_security_checks($fileprops['tmp_name'], $only_filename, $params);
						if ( !$security_check["pass"] ) {
							list($security_check_result, $not_allowed_admin_error) = explode(":", $security_check["result"], 2);
							$security_check_result .= "-during";
							$allowed_file_ok = false;
						}
						else {
							$security_check_result = $security_check["result"];
						}
					}

					/* File size control */
					if ( $upload_file_size_MB <= $params["maxsize"] ) {
						if ( $params['php_env'] == '32bit' && $upload_file_size > 2147483647 ) $size_file_phpenv_ok = false;
						else $size_file_ok = true;
					}
				}
				/* In case of no file upload then bypass above checks */
				else {
					$upload_path_ok = true;
					$allowed_file_ok = true;
					$size_file_ok = true;
				}
	
				if ( !$upload_path_ok or !$allowed_file_ok or !$size_file_ok ) {
					//abort the file, no resuming will be attempted
					$file_output['message_type'] = "errorabort";
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_UPLOAD_FAILED);

					$additional_file_output = array( "message" => "", "admin_messages" => "" );
					if ( !$upload_path_ok ) {
						$fail_reason = "upload_path";
						$additional_file_output["message"] = ( $sftp_not_supported
							? SFU_ERROR_ADMIN_SFTP_UNSUPPORTED
							: ( $ftps_not_supported
								? SFU_ERROR_ADMIN_FTPS_UNSUPPORTED
								: ( $upload_path_forbidden
									? SFU_ERROR_DIR_ALLOW
									: SFU_ERROR_DIR_EXIST ) ) );
					}
					if ( !$allowed_file_ok ) {
						$fail_reason = ( $security_check_result !== "" ? "security:".$security_check_result : "not_allowed" );
						$additional_file_output["message"] = ( $security_check_result !== "" ? SFU_ERROR_FILE_REJECT : SFU_ERROR_FILE_ALLOW );
						$additional_file_output["admin_messages"] = $not_allowed_admin_error;
					}
					if ( !$size_file_ok ) {
						$fail_reason = "file_size";
						$additional_file_output["message"] = ( $size_file_phpenv_ok ? SFU_ERROR_FILE_PLUGIN_SIZE : SFU_ERROR_FILE_PLUGIN_2GBSIZE );
					}
					
					/**
					 * Custom Output Message
					 * 
					 * Allow extensions to customize the messages shown to the
					 * user upon failed upload.
					 *
					 * @since 4.25.0
					 *
					 * @param array $additional_file_output {
					 *     List of output messages.
					 *
					 *     @type string $message An error message.
					 *     @type string $admin_messages Admin error messages.
					 * }
					 * @param string $fail_reason The fail reason.
					 */
					$additional_file_output = apply_filters("_sfu_processfiles_output", $additional_file_output, $fail_reason);
					
					if ( !empty($additional_file_output["message"]) )
						$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], $additional_file_output["message"]);
					if ( !empty($additional_file_output["admin_messages"]) )
						$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $additional_file_output["admin_messages"]);
				}
			}
		}
		else {
			// This block is executed when there is an error
			$upload_error = $fileprops['error'];
			if ( $upload_error == 1 ) {
				$message_text = SFU_ERROR_FILE_PHP_SIZE;
				$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], sprintf(SFU_ERROR_ADMIN_FILE_PHP_SIZE, ini_get("upload_max_filesize")));
			}
			elseif ( $upload_error == 2 ) $message_text = SFU_ERROR_FILE_HTML_SIZE;
			elseif ( $upload_error == 3 ) $message_text = SFU_ERROR_FILE_PARTIAL;
			elseif ( $upload_error == 4 ) $message_text = SFU_ERROR_FILE_NOTHING;
			elseif ( $upload_error == 6 ) $message_text = SFU_ERROR_DIR_NOTEMP;
			elseif ( $upload_error == 7 ) $message_text = SFU_ERROR_FILE_WRITE;
			elseif ( $upload_error == 8 ) $message_text = SFU_ERROR_UPLOAD_STOPPED;
			else {
				$upload_time_limit = ini_get("max_input_time");
				$params_output_array["general"]['upload_finish_time'] = $params["upload_start_time"] + $upload_time_limit * 1000;
				$message_text = SFU_ERROR_FILE_PHP_TIME;
				$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], sprintf(SFU_ERROR_ADMIN_FILE_PHP_TIME, ini_get("max_input_time")));
			}
			//error (and not errorabort) flag designates that a resuming of the file may be attempted
			$file_output['message_type'] = "error";
			$fail_reason = "upload_error:".$upload_error;
			$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], $message_text);
		}
		
		$message_processed = false;
//		if ( $upload_path_ok and $allowed_file_ok and $size_file_ok ) {
		if ( substr($file_output['message_type'], 0, 5) != "error" ) {

			if ( is_uploaded_file($fileprops['tmp_name']) || $only_check || $nofileupload ) {
				$source_path = $fileprops['tmp_name'];
				
				if ( $only_check || $ignore_server_actions || $nofileupload ) $file_copied = true;
				else {
					$file_copied = false;

					if ($source_path) {
						$file_available = !sfu_file_exists_extended($target_path) && ( $file_unique_id == '' || !sfu_is_file_reserved($target_path) );
						if ( $file_available || $params["duplicatespolicy"] == "" || $params["duplicatespolicy"] == "overwrite" ) {
							//redirect echo in internal buffer to receive and process any unwanted warning messages from sfu_upload_file
							ob_start();
							ob_clean();
							if ( $file_unique_id != '' ) {
								/**
								 * Custom Actions Before File Upload
								 * 
								 * Allow custom operations to be executed before
								 * the file is stored to its final location.
								 *
								 * If additional data are required, such as
								 * user_id or userdata values, they can be
								 * retrieved by implementing the previous filter
								 * sfu_before_file_check, corresponding them to
								 * the unique file id.
								 *
								 * @since 2.4.1
								 *
								 * @param string $target_path The target path.
								 * @param string $file_unique_id The unique ID
								 *        of the file.
								 */
								$target_path = apply_filters('sfu_before_file_upload', $target_path, $file_unique_id);
								if ( SFU_USVAR_exists($file_map) ) {
									$file_map_arr = SFU_USVAR($file_map);
									if ( !is_array($file_map_arr) ) $file_map_arr = array();
									$file_map_arr['filepath'] = $target_path;
									$file_map_arr['filepath_final'] = true;
									SFU_USVAR_store($file_map, $file_map_arr);
								}
								// reserve the uploaded file path so that no
								// other uploaded file can use it
								sfu_reserve_file($target_path);
							}
							//recalculate $only_filename in case it changed with sfu_before_file_upload filter
							$only_filename = sfu_basename($target_path);
							//move the uploaded file to its final destination
							$sfu_upload_file_ret = sfu_upload_file($source_path, $target_path, $params["accessmethod"], $params["ftpinfo"], $params["ftppassivemode"], $params["ftpfilepermissions"]);
							$file_copied = $sfu_upload_file_ret["uploaded"];
							//process warning messages from sfu_upload_file
							$echo_message = ob_get_contents();
							//finish redirecting of echo to internal buffer
							ob_end_clean();
							if ( $echo_message != "" && !$file_copied ) {
								//error (and not errorabort) flag designates that file may be resumed
								$file_output['message_type'] = "error";
								$fail_reason = "not_copied";
								if ( stristr($echo_message, "warning") && stristr($echo_message, "permission denied") && stristr($echo_message, "unable to move") ) {
									$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_DIR_PERMISSION);
									$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], SFU_ERROR_ADMIN_DIR_PERMISSION);
								}
								else { 
									$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_FILE_MOVE);
									$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], strip_tags($echo_message));
								}
								$message_processed = true;
							}
							if ( $sfu_upload_file_ret["admin_message"] != "" ) {
								$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $sfu_upload_file_ret["admin_message"]);
							}
						}
						else if ( !$file_available && $params["duplicatespolicy"] == "maintain both" ) {
							$full_path = sfu_basedir($target_path);
							$name_part = $only_filename;
							$ext_part = "";
							$dot_pos = strrpos($name_part, ".");
							if ( $dot_pos ) {
								$ext_part = substr($name_part, $dot_pos);
								$name_part = substr($name_part, 0, $dot_pos);
							}
							if ( $params["uniquepattern"] != "datetimestamp" ) {
								$unique_ind = 1;
								do {
									$unique_ind += 1;
									$only_filename = $name_part . "(" . $unique_ind . ")" . $ext_part;
									$target_path = $full_path . $only_filename;
								}
								while ( sfu_file_exists_extended($target_path) || sfu_is_file_reserved($target_path) );
							}
							else {
								$current_datetime = gmdate("U") - 1;
								do {
									$current_datetime += 1;
									$only_filename = $name_part . "-" . gmdate("YmdHis", $current_datetime) . $ext_part;
									$target_path = $full_path . $only_filename;
								}
								while ( sfu_file_exists_extended($target_path) || sfu_is_file_reserved($target_path) );
							}
							//redirect echo in internal buffer to receive and process any unwanted warning messages from move_uploaded_file
							ob_start();
							ob_clean();
							if ( $file_unique_id != '' ) {
								/* This filter is documented above. */
								$target_path = apply_filters('sfu_before_file_upload', $target_path, $file_unique_id);
								$file_map_arr = SFU_USVAR($file_map);
								if ( !is_array($file_map_arr) ) $file_map_arr = array();
								$file_map_arr['filepath'] = $target_path;
								$file_map_arr['filepath_final'] = true;
								SFU_USVAR_store($file_map, $file_map_arr);
								// reserve the uploaded file path so that no
								// other uploaded file can use it
								sfu_reserve_file($target_path);
							}
							//recalculate $only_filename in case it changed with sfu_before_file_upload filter
							$only_filename = sfu_basename($target_path);
							//move the uploaded file to its final destination
							$sfu_upload_file_ret = sfu_upload_file($source_path, $target_path, $params["accessmethod"], $params["ftpinfo"], $params["ftppassivemode"], $params["ftpfilepermissions"]);
							$file_copied = $sfu_upload_file_ret["uploaded"];
							//process warning messages from move_uploaded_file
							$echo_message = ob_get_contents();
							//finish redirecting of echo to internal buffer
							ob_end_clean();
							if ( $echo_message != "" && !$file_copied ) {
								//error (and not errorabort) flag designates that file may be resumed
								$file_output['message_type'] = "error";
								$fail_reason = "not_copied";
								if ( stristr($echo_message, "warning") && stristr($echo_message, "permission denied") && stristr($echo_message, "unable to move") ) {
									$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_DIR_PERMISSION);
									$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], SFU_ERROR_ADMIN_DIR_PERMISSION);
								}
								else { 
									$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_FILE_MOVE);
									$file_output['admin_messages'] = sfu_join_strings("<br />n", $file_output['admin_messages'], strip_tags($echo_message));
								}
								$message_processed = true;
							}
							if ( $sfu_upload_file_ret["admin_message"] != "" ) {
								$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $sfu_upload_file_ret["admin_message"]);
							}
						}
						else {
							//abort the file and do not allow resuming
							$file_output['message_type'] = "errorabort";
							$fail_reason = "not_copied";
							$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_WARNING_FILE_EXISTS);
							$message_processed = true;
							$file_copied = false;
						}
					}
				}

				if ( $file_copied ) {
					/* prepare email notification parameters if email notification is enabled */
					if ( $params["notify"] == "true" && (!$only_check || $nofileupload) ) {
						if ( !$nofileupload ) array_push($notify_target_path_list, $target_path);
					} 

					/* prepare redirect link if redirection is enabled */
					if ( $params["redirect"] == "true" ) {
						/* Define dynamic redirect link from variables */
						$search = array ('/%filename%/', '/%username%/');	 
						$replace = array ($only_filename, $user_login);
						$params_output_array["general"]['redirect_link'] =  trim(preg_replace($search, $replace, $params["redirectlink"]));
					}
					
					if ( !$message_processed ) {
						$file_output['message_type'] = "success";
					}
				}
				else if ( !$message_processed ) {
					//abort the file and do not allow resuming
					$file_output['message_type'] = "errorabort";
					$fail_reason = "message_not_processed";
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_UNKNOWN);
				}

				/* Delete temporary file (in tmp directory) */
//				unlink($source_path);			
			}
			else {
				//abort the file and do not allow resuming
				$file_output['message_type'] = "errorabort";
				$fail_reason = "wrong_conditions";
				$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_UNKNOWN);
			}
		}

		/* last check of output file status */
		if ( $file_output['message_type'] == "" ) {
			if ( $file_copied ) $file_output['message_type'] = "success";
			else {
				//abort the file and do not allow resuming
				$file_output['message_type'] = "errorabort";
				$fail_reason = "not_copied";
				$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_UNKNOWN);
			}
		}

		/* suppress any admin messages if user is not administrator or adminmessages is not activated */		
		if ( $suppress_admin_messages ) $file_output['admin_messages'] = "";

		/* set file status to "warning" if the file has been uploaded but there are messages */
		if ( $file_output['message_type'] == "success" ) {
			if ( $file_output['message'] != "" || $file_output['admin_messages'] != "" )
				$file_output['message_type'] = "warning";
		}

		/* set success status of the file, to be used for medialink and post actions */
		$file_finished_successfully = ( (!$only_check || $nofileupload) && ( $file_output['message_type'] == "success" || $file_output['message_type'] == "warning" ) );
		/* set non-success status of the file, to be used for medialink and post actions */
		$file_finished_unsuccessfully = ( substr($file_output['message_type'], 0, 5) == "error" );
		/* set flag for deleting target file if it is required */
		$delete_file = false;


		/* perform custom actions after file is completely uploaded in order to
		   determine if file is valid ir not */
		if ( $file_finished_successfully && !$ignore_server_actions && !$nofileupload ) {
			/* Here the second pass of file extension control is performed after
			   the file has completely uploaded, using WP inherent functions
			   that determine the real extension from analyzing the data and not
			   from the filename extension. If this check reveals an extension
			   which is not permitted then the file will be rejected and erased.
			   If the real extension is different than the original one but it
			   is permitted, then the file will remain as it is but a warning
			   message will notify the user that the extension of the file does
			   not match its contents. */
			$check = sfu_wp_check_filetype_and_ext( $target_path, $only_filename, null );
			if ( $check['proper_filename'] !== false ) {
				$proper_filename = $check['proper_filename'];
				if ( sfu_file_extension_blacklisted(strtolower($proper_filename)) ) {
					$file_finished_successfully = false;
					$file_finished_unsuccessfully = true;
					//sfu_unlink($target_path, "sfu_process_files:1");
					$delete_file = true;
					$file_output['message_type'] = "errorabort";
					$fail_reason = "blacklisted";
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_ERROR_FILE_REJECT);
					$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], SFU_ERROR_ADMIN_FILE_WRONGEXT.$check['proper_filename']);
				}
				else {
					$file_output['message_type'] = "warning";
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_WARNING_FILE_SUSPICIOUS);
					$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], SFU_WARNING_ADMIN_FILE_SUSPICIOUS.$check['proper_filename']);
				}
			}
			/* Perform additional security checks after file has fully loaded.
			   These checks refer to MIME type and content scanning. */
			if ( $file_finished_successfully ) {
				$check = sfu_post_load_security_checks($target_path, $params);
				if ( !$check["pass"] ) {
					$file_finished_successfully = false;
					$file_finished_unsuccessfully = true;
					//sfu_unlink($target_path, "sfu_process_files:2");
					$delete_file = true;
					$file_output['message_type'] = "errorabort";
					list($reason, $error_message) = explode(":", $check["result"], 2);
					$fail_reason = "security:".$reason."-post";
					
					$additional_file_output = array( "message" => SFU_ERROR_FILE_REJECT, "admin_messages" => $error_message );
					/* This filter is documented above. */
					$additional_file_output = apply_filters("_sfu_processfiles_output", $additional_file_output, $fail_reason);
					
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], $additional_file_output['message']);
					$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $additional_file_output['admin_messages']);
				}
				else {
					$security_check_result = $check["result"];
				}
			}
			// run any sfu_after_file_loaded filters to make any last file checks and accept or reject it
			if ( $file_finished_successfully ) {
				$filter_error_message = '';
				$filter_admin_message = '';
				$changable_data['error_message'] = $filter_error_message;
				$changable_data['admin_message'] = $filter_admin_message;
				$additional_data['file_unique_id'] = $file_unique_id;
				$additional_data['file_path'] = $target_path;
				$additional_data['shortcode_id'] = $sid;
				/**
				 * Custom Actions After File Has Fully Loaded
				 * 
				 * Allow custom actions to run after the file has been fully
				 * loaded on the web server and its contents can be analysed by
				 * PHP scripts. This filter can abort the upload.
				 *
				 * @since 3.7.0
				 *
				 * @param array $changable_data {
				 *     Parameters to return to the plugin.
				 *
				 *     @type string $error_message An error message. If it is
				 *           not empty then the upload will be aborted.
				 *     @type string $admin_message An admin error message.
				 * }
				 * @param array $additional_data {
				 *     Additional parameters of the upload.
				 *
				 *     @type string $shortcode_id The shortcode ID of the upload
				 *           form.
				 *     @type string $file_unique_id The unique ID of the file.
				 *     @type string $file_path The upload path.
				 * }
				 */
				$ret_data = apply_filters('sfu_after_file_loaded', $changable_data, $additional_data);
				//this is a call to sfu_after_file_complete filters, which is
				//the old name of sfu_after_file_loaded filters, for maintaining
				//backward compatibility
				$changable_data = $ret_data;
				/* This filter has the same documentation as
				   sfu_after_file_loaded above. It is not used anymoe and
				   remains for maintaining backward compatibility. */
				$ret_data = apply_filters('sfu_after_file_complete', $changable_data, $additional_data);
				$filter_error_message = $ret_data['error_message'];
				$filter_admin_message = $ret_data['admin_message'];
				if ( $filter_error_message != '' ) {
					$file_finished_successfully = false;
					$file_finished_unsuccessfully = true;
					//sfu_unlink($target_path, "sfu_process_files:4");
					$delete_file = true;
					$file_output['message_type'] = "errorabort";
					$fail_reason = "filter:sfu_after_file_loaded";
					$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], $filter_error_message);
					if ( $filter_admin_message != '' )
						$file_output['admin_messages'] = sfu_join_strings("<br />", $file_output['admin_messages'], $filter_admin_message);
				}
			}			
		}
	
		/* in case that the file will not be saved due to personal data policy
		   then convert any success message_type to warning */
		if ( $store_nothing && $file_output['message_type'] == "success" ) {
			$file_output['message_type'] = "warning";
			$file_output['message'] = sfu_join_strings("<br />", $file_output['message'], SFU_UPLOAD_STATE19_SINGLEFILE);
		}
		
		/* adjust message details and colors according to file result */
		/* FileResult: A */
		$search = array ('/%username%/', '/%useremail%/', '/%filename%/', '/%filepath%/');	 
		$replace = array ($user_login, ( $user_email == "" ? "no email" : $user_email ), $only_filename, $target_path);
		if ( $file_output['message_type'] == "success" ) {
			$success_count ++;
			$color_array = explode(",", $params['successmessagecolors']);
			$file_output['color'] = $color_array[0];
			$file_output['bgcolor'] = $color_array[1];
			$file_output['borcolor'] = $color_array[2];
			$file_output['header'] = esc_html(preg_replace($search, $replace, $params['successmessage']));
			/* prepare details of successful file upload, visible only to
			   administrator */
			$file_output['admin_messages'] = sfu_join_strings("<br />", preg_replace($search, $replace, sfu_unesc_percent(SFU_SUCCESSMESSAGE_DETAILS)), $file_output['admin_messages']);
		}
		/* FileResult: B */
		elseif ( $file_output['message_type'] == "warning" ) {
			$warning_count ++;
			$color_array = explode(",", $params['warningmessagecolors']);
			$file_output['color'] = $color_array[0];
			$file_output['bgcolor'] = $color_array[1];
			$file_output['borcolor'] = $color_array[2];
			$file_output['header'] = esc_html(preg_replace($search, $replace, ( $store_nothing ? sfu_unesc_percent(SFU_WARNINGMESSAGE_NOSAVE) : $params['warningmessage'] )));
			/* prepare and prepend details of successful file upload, visible
			   only to administrator */
			$file_output['admin_messages'] = sfu_join_strings("<br />", preg_replace($search, $replace, sfu_unesc_percent(SFU_SUCCESSMESSAGE_DETAILS)), $file_output['admin_messages']);
		}
		/* FileResult: C */
		elseif ( substr($file_output['message_type'], 0, 5) == "error" ) {
			$error_count ++;
			$color_array = explode(",", $params['failmessagecolors']);
			$file_output['color'] = $color_array[0];
			$file_output['bgcolor'] = $color_array[1];
			$file_output['borcolor'] = $color_array[2];
			$replace = array ($user_login, ( $user_email == "" ? "no email" : $user_email ), $only_filename, $target_path);
			$file_output['header'] = esc_html(preg_replace($search, $replace, $params['errormessage']));
			/* prepare and prepend details of failed file upload, visible only to administrator */
			if ( !$nofileupload ) $file_output['admin_messages'] = sfu_join_strings("<br />", preg_replace($search, $replace, sfu_unesc_percent(SFU_FAILMESSAGE_DETAILS)), $file_output['admin_messages']);
		}

		/* suppress again any admin messages if user is not administrator or
		   adminmessages is not activated */		
		if ( $suppress_admin_messages ) $file_output['admin_messages'] = "";

			$params_output_array[0] = $file_output;

		if ( $file_unique_id != '' && $file_finished_unsuccessfully && !$ignore_server_actions ) {
			$changable_data['ret_value'] = null;
			$changable_data['js_script'] = '';
			$additional_data['shortcode_id'] = $sid;
			$additional_data['unique_id'] = $unique_id;
			if ( !$nofileupload ) $additional_data['file_unique_id'] = $file_unique_id;
			if ( !$nofileupload ) $additional_data['file_path'] = $target_path;
			if ( !$nofileupload ) $additional_data['upload_result'] = $file_output['message_type'];
			else $additional_data['submit_result'] = $file_output['message_type'];
			$additional_data['error_message'] = $file_output['message'];
			$additional_data['admin_messages'] = $file_output['admin_messages'];
			if ( !$nofileupload ) {
				$changable_data_internal = $changable_data + array(
					"delete_file" => $delete_file
				);
				$additional_data_internal = $additional_data + array(
					"fail_reason" => $fail_reason,
					"source_path" => $fileprops['tmp_name'],
					"target_path" => $target_path,
					"userdata" => $userdata_fields,
					"params" => $params
				);
				/**
				 * Custom Internal Actions After File Upload Failed
				 * 
				 * Allows internal processes to perform actions when a file has
				 * failed to be uploaded.
				 *
				 * @since 4.24.15
				 *
				 * @param array $changable_data {
				 *     Parameters to return to the plugin.
				 *
				 *     @type string $ret_value Not used for the moment,
				 *           it exists for future additions.
				 *     @type string $js_script Custom Javascript code to execute
				 *           on user's browser.
				 *     @type bool $delete_file Whether the uploaded file should
				 *           be deleted or not.
				 * }
				 * @param array $additional_data {
				 *     Additional parameters of the upload.
				 *
				 *     @type string $shortcode_id The shortcode ID of the upload
				 *           form.
				 *     @type string $unique_id The unique ID of the upload.
				 *     @type string $file_unique_id The unique ID of the file.
				 *     @type string $file_path The upload path.
				 *     @type string $upload_result The upload result.
				 *     @type string $error_message Any upload error message.
				 *     @type string $admin_messages Any upload admin error
				 *           messages.
				 *     @type string $fail_reason A code that represents the
				 *           reason the file failed to be uploaded.
				 *     @type string $source_path The path to the temp file of 
				 *           the upload.
				 *     @type string $target_path The path to the final file of 
				 *           the upload.
				 *     @type array $userdata The userdata fields.
				 *     @type array $params The parameters of the upload.
				 * }
				 */
				$ret_data = apply_filters('_sfu_after_file_upload_failed', $changable_data_internal, $additional_data_internal);
				$delete_file = $ret_data["delete_file"];
				unset($ret_data["delete_file"]);
				$changable_data = $ret_data;
				/**
				 * Custom Actions After File Upload
				 * 
				 * Apply sfu_after_file_upload filter after failed upload, in
			     * order to allow the user to perform any post-upload actions.
			     * If additional data are required, such as user_id or userdata
				 * values or filepath, they can be retrieved by implementing the
				 * previous filters sfu_before_file_check and
				 * sfu_before_file_upload, corresponding them to the unique file
				 * id. This actions allows to define custom javascript code to
				 * run after each file finishes (either succeeded or failed).
				 * For backward compatibility, the sfu_after_file_upload action
				 * that was implemented in previous version of the plugin still
				 * remains.
				 *
				 * @since 2.4.1
				 *
				 * @param array $changable_data {
				 *     Parameters to return to the plugin.
				 *
				 *     @type string $ret_value Not used for the moment,
				 *           it exists for future additions.
				 *     @type string $js_script Custom Javascript code to execute
				 *           on user's browser.
				 * }
				 * @param array $additional_data {
				 *     Additional parameters of the upload.
				 *
				 *     @type string $shortcode_id The shortcode ID of the upload
				 *           form.
				 *     @type string $unique_id The unique ID of the upload.
				 *     @type string $file_unique_id The unique ID of the file.
				 *     @type string $file_path The upload path.
				 *     @type string $upload_result The upload result.
				 *     @type string $error_message Any upload error message.
				 *     @type string $admin_messages Any upload admin error
				 *           messages.
				 * }
				 */
				$ret_data = apply_filters('sfu_after_file_upload', $changable_data, $additional_data);
			}
			else {
				/**
				 * Custom Actions After Data Submission
				 * 
				 * Apply sfu_after_data_submit filter after failed data
				 * submission, in order to allow the user to perform any post-
				 * upload actions.
				 *
				 * @since 3.11.0
				 *
				 * @param array $changable_data {
				 *     Parameters to return to the plugin.
				 *
				 *     @type string $ret_value Not used for the moment,
				 *           it exists for future additions.
				 *     @type string $js_script Custom Javascript code to execute
				 *           on user's browser.
				 * }
				 * @param array $additional_data {
				 *     Additional parameters of the upload.
				 *
				 *     @type string $shortcode_id The shortcode ID of the upload
				 *           form.
				 *     @type string $unique_id The unique ID of the upload.
				 *     @type string $submit_result The submission result.
				 *     @type string $error_message Any upload error message.
				 *     @type string $admin_messages Any upload admin error
				 *           messages.
				 * }
				 */
				$ret_data = apply_filters('sfu_after_data_submit', $changable_data, $additional_data);
			}
			$params_output_array["general"]['js_script'] = $ret_data['js_script'];
			if ( $delete_file ) {
				sfu_unlink($target_path, "sfu_process_files");
			}
//			do_action('sfu_after_file_upload', $file_unique_id, $file_output['message_type'], $file_output['message'], $file_output['admin_messages']);
		}

		if ( $file_finished_successfully && !$ignore_server_actions ) {
			/* Log file upload action if file has finished uploading
			   uccessfully. If this is a no file upload then log action will be
			   datasubmit. */
			if ( !$nofileupload ) {
				if ( !$consent_revoked ) $fileid = sfu_log_action('upload', $target_path, $user->ID, $unique_id, $params['pageid'], $params['blogid'], $sid, $userdata_fields);
				elseif ( !$not_store_files ) $fileid = sfu_log_action('upload', $target_path, 0, $unique_id, $params['pageid'], $params['blogid'], $sid, $empty_userdata_fields);
			}
			else {
				if ( !$consent_revoked ) $fileid = sfu_log_action('datasubmit', '', $user->ID, $unique_id, $params['pageid'], $params['blogid'], $sid, $userdata_fields);
			}
			/* Apply sfu_after_file_upload filter after failed upload, in order
			   to allow the user to perform any post-upload actions. If
			   additional data are required, such as user_id or userdata values
			   or filepath, they can be retrieved by implementing the previous
			   filters sfu_before_file_check and sfu_before_file_upload,
			   corresponding them to the unique file id. This actions allows to
			   define custom javascript code to run after each file finishes
			   (either suceeded or failed). For backward compatibility,
			   the sfu_after_file_upload action that was implemented in previous
			   version of the plugin still remains. */
			$changable_data['ret_value'] = null;
			$changable_data['js_script'] = '';
			$additional_data['shortcode_id'] = $sid;
			$additional_data['unique_id'] = $unique_id;
			if ( !$nofileupload ) $additional_data['file_unique_id'] = $file_unique_id;
			if ( !$nofileupload ) $additional_data['file_path'] = $target_path;
			if ( !$nofileupload ) $additional_data['upload_result'] = $file_output['message_type'];
			else $additional_data['submit_result'] = $file_output['message_type'];
			$additional_data['error_message'] = $file_output['message'];
			$additional_data['admin_messages'] = $file_output['admin_messages'];
			if ( !$nofileupload ) {
				$changable_data_internal = $changable_data;
				$additional_data_internal = $additional_data + array(
					"fileid" => $fileid,
					"security_check_result" => $security_check_result,
					"userdata" => $userdata_fields,
					"params" => $params
				);
				/**
				 * Custom Internal Actions After File Upload Succeeded
				 * 
				 * Allows internal processes to perform actions when a file has
				 * been uploaded successfully.
				 *
				 * @since 4.25.0
				 *
				 * @param array $changable_data {
				 *     Parameters to return to the plugin.
				 *
				 *     @type string $ret_value Not used for the moment,
				 *           it exists for future additions.
				 *     @type string $js_script Custom Javascript code to execute
				 *           on user's browser.
				 * }
				 * @param array $additional_data {
				 *     Additional parameters of the upload.
				 *
				 *     @type string $shortcode_id The shortcode ID of the upload
				 *           form.
				 *     @type string $unique_id The unique ID of the upload.
				 *     @type string $file_unique_id The unique ID of the file.
				 *     @type string $file_path The upload path.
				 *     @type string $upload_result The upload result.
				 *     @type string $error_message Any upload error message.
				 *     @type string $admin_messages Any upload admin error
				 *           messages.
				 *     @type int $fileid The db record ID of the uploaded file.
				 *     @type string $security_check_result Security check data. 
				 *     @type array $userdata The userdata fields.
				 *     @type array $params The parameters of the upload.
				 * }
				 */
				$ret_data = apply_filters('_sfu_after_file_upload_succeeded', $changable_data_internal, $additional_data_internal);
				$changable_data = $ret_data;
				/* This filter is documented above. */
				$ret_data = apply_filters('sfu_after_file_upload', $changable_data, $additional_data);
			}
			else {
				/* This filter is documented above. */
				$ret_data = apply_filters('sfu_after_data_submit', $changable_data, $additional_data);
			}
			$params_output_array["general"]['js_script'] = $ret_data['js_script'];
//			do_action('sfu_after_file_upload', $file_unique_id, $file_output['message_type'], $file_output['message'], $file_output['admin_messages']);
		}

		/* add file to Media or attach file to current post if any of these
		   options is activated and the file has finished uploading
		   successfully */
		if ( ( $params["medialink"] == "true" || $params["postlink"] == "true" ) && $file_finished_successfully && !$ignore_server_actions && !$nofileupload ) {
			$pageid = ( $params["postlink"] == "true" ? $params['pageid'] : 0 );
			if ( !$consent_revoked ) sfu_process_media_insert($target_path, $userdata_fields, $pageid);
			elseif ( !$not_store_files ) sfu_process_media_insert($target_path, empty_userdata_fields, $pageid);
		}

		/* store final file data and upload result to filemap session array for
		   use by after_upload filters */
		if ( ( $file_finished_successfully || $file_finished_unsuccessfully ) && !$ignore_server_actions && !$nofileupload ) {
			if ( SFU_USVAR_exists("filedata_".$unique_id) ) {
				$filedata_id = SFU_USVAR("filedata_".$unique_id);
				if ( is_array($filedata_id) && isset($filedata_id[$real_file_index]) ) {
					$filedata_id[$real_file_index]["filepath"] = $target_path;
					$filedata_id[$real_file_index]["user_data"] = $userdata_fields;
					$filedata_id[$real_file_index]["upload_result"] = $file_output['message_type'];
					$filedata_id[$real_file_index]["message"] = $file_output['message'];
					$filedata_id[$real_file_index]["admin_messages"] = $file_output['admin_messages'];
					SFU_USVAR_store("filedata_".$unique_id, $filedata_id);
				}
			}
		}
		
		/* remove file from reservation list */
		if ( ( $file_finished_successfully || $file_finished_unsuccessfully ) && !$ignore_server_actions && !$nofileupload ) {
			sfu_unreserve_files($target_path);
		}
	}

	// in case of file check set files_count to 0 in order to denote that the file was not really uploaded
	if ( $only_check && !$nofileupload ) $params_output_array["general"]['files_count'] = 0;

	$somefiles_Ok = ( ( $warning_count + $success_count ) > 0 );
	$allfiles_Ok = ( $somefiles_Ok && ( $error_count == 0 ) );

	/* Prepare WPFileBase Plugin update url, if this option has been selected
	   and only if at least one file has been successfully uploaded. Execution
	   will happen only if accumulated
	   $params_output_array["general"]['update_wpfilebase'] is not empty */
	if ( $params["filebaselink"] == "true" && !$nofileupload ) {
		if ( $somefiles_Ok ) {		
			$filebaseurl = site_url();
			if ( substr($filebaseurl, -1, 1) == "/" ) $filebaseurl = substr($filebaseurl, 0, strlen($filebaseurl) - 1);
			/* if the following variable is not empty, then WPFileBase Plugin
			   update must be executed and any admin messages must be
			   suppressed */
			$params_output_array["general"]['update_wpfilebase'] = $filebaseurl;
		}
		else {
			$params_output_array["general"]['admin_messages']['wpfilebase'] = SFU_WARNING_WPFILEBASE_NOTUPDATED_NOFILES;
			$params_output_array["general"]['errors']['wpfilebase'] = "error";
		}
	} 

	/* Prepare email notification parameters if email notification is enabled
	   and only if at least one file has been successfully uploaded.
	   	If $method = "no-ajax" then send the email to the recipients.
	   	If $method = "ajax" then return the notification parameters to the
		handler for further processing.
		In case of ajax, execution will happen only if notify_by_email is
		greater than 0 */
	if ( $params["notify"] == "true" ) {
		/* verify that there are recipients */
		$notifyrecipients =  trim(preg_replace('/%useremail%/', $user_email, $params["notifyrecipients"]));
		if ( $notifyrecipients != "" ) {
			if ( $somefiles_Ok || $force_notifications ) {	
				if ( $method == 'no_ajax' && !$ignore_server_actions ) {
					$send_error = sfu_send_notification_email($user, $notify_target_path_list, $userdata_fields, $params);
					if ( $send_error != "" ) {
						$params_output_array["general"]['admin_messages']['notify'] = $send_error;
						$params_output_array["general"]['errors']['notify'] = "error";
					}
				}
				else {
					/* if the following variable is not empty, then email
					   notification must be sent and any admin messages must be
					   suppressed */
					$params_output_array["general"]['notify_by_email'] = ( !$nofileupload && !$force_notifications ? count($notify_target_path_list) : 1 );
				}
			}
			else {
				$params_output_array["general"]['admin_messages']['notify'] = SFU_WARNING_NOTIFY_NOTSENT_NOFILES;
				$params_output_array["general"]['errors']['notify'] = "error";
			}
		}
		else {
			$params_output_array["general"]['admin_messages']['notify'] = SFU_WARNING_NOTIFY_NOTSENT_NORECIPIENTS;
			$params_output_array["general"]['errors']['notify'] = "error";
		}
	} 

	/* Prepare redirect link if redirection is enabled and only if all files
	   have been successfully uploaded. Execution will happen only if
	   accumulated redirect_link is not empty and accumulated redirect errors
	   are empty. */
	if ( $params["redirect"] == "true" ) {
		if ( $params_output_array["general"]['redirect_link'] == "" ) {
			$params_output_array["general"]['admin_messages']['redirect'] = SFU_WARNING_REDIRECT_NOTEXECUTED_EMPTY;
			$params_output_array["general"]['errors']['redirect'] = "error";
		}
		elseif ( !$allfiles_Ok ) {
			$params_output_array["general"]['admin_messages']['redirect'] = SFU_WARNING_REDIRECT_NOTEXECUTED_FILESFAILED;
			$params_output_array["general"]['errors']['redirect'] = "error";
		}
	}

	/* suppress any admin messages if user is not administrator or adminmessages
	   is not activated */		
	if ( $suppress_admin_messages ) {
		$params_output_array["general"]['admin_messages']['wpfilebase'] = "";
		$params_output_array["general"]['admin_messages']['notify'] = "";
		$params_output_array["general"]['admin_messages']['redirect'] = "";
		$params_output_array["general"]['admin_messages']['other'] = "";
	}

	/* Calculate upload state from file results */
	if ( $allfiles_Ok && ( $warning_count == 0 ) ) $params_output_array["general"]['state'] = ( !$nofileupload ? 4 : 14 );
	else if ( $allfiles_Ok ) $params_output_array["general"]['state'] = 5;
	else if ( $somefiles_Ok ) $params_output_array["general"]['state'] = 6;   //only valid in no-ajax method
	else if ( !$somefiles_Ok && $error_count > 0 ) $params_output_array["general"]['state'] = ( !$nofileupload ? 7 : 15 );
	else $params_output_array["general"]['state'] = 8;
	/* in case that the files will not be saved due to personal data policy
	   then adjust general state accordingly (effective for no-ajax uploads) */
	if ( !$nofileupload && $somefiles_Ok && $store_nothing  ) $params_output_array["general"]['state'] = 19;

	/* construct safe output */
	$sout = $params_output_array["general"]['state'].";".SFU_VAR("SFU_DEFAULTMESSAGECOLORS").";".$files_count;
	for ($i = 0; $i < $files_count; $i++) {
		$sout .= ";".sfu_plugin_encode_string($file_output['message_type']);
		$sout .= ",".sfu_plugin_encode_string($file_output['header']);
		$sout .= ",".sfu_plugin_encode_string($file_output['message']);
		$sout .= ",".sfu_plugin_encode_string($file_output['admin_messages']);
		$sout .= ",".$file_output['uploaded_file_props'];
	}
	$params_output_array["general"]['safe_output'] = $sout;

	return $params_output_array;
}