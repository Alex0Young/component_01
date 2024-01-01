<?php

/**
 * Uploaded Files Page in Dashboard Area of Plugin
 *
 * This file contains functions related to Uploaded Files page of plugin's
 * Dashboard area.
 *
 * @link /lib/sfu_admin_uploadedfiles.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 4.7.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Process Dashboard Requests for Uploaded Files Page
 *
 * This function processes Dashboard requests and shows main Uploaded Files page
 * of the plugin.
 *
 * @since 4.7.0
 */
function sfu_uploadedfiles_menu() {
	// check nonce
	$nonce = ( isset($_REQUEST['c']) ? sanitize_text_field( wp_unslash ( $_REQUEST['c'] ) ) : null );
	$valid_nonce = ( $nonce !== null && wp_verify_nonce($nonce, 'sfu_uploadedfiles_nonce') !== false );
	if ( $nonce !== null && !$valid_nonce ) exit(esc_html__('Not allowed!', 'simple-file-upload'));

	// read params from request only on valid nonce
	if ( $valid_nonce ) $_GET = stripslashes_deep($_GET);
	$tag = ( $valid_nonce && !empty($_GET['tag']) ? sfu_sanitize_int($_GET['tag']) : '1' );

	$page = max((int)$tag, 1);
	echo sfu_uploadedfiles_manager($page);
}

/**
 * Display the Uploaded Files Page.
 *
 * This function displays the Uploaded Files page of the plugin.
 *
 * @since 4.7.0
 *
 * @param integer $page Optional. The page to display in case contents are
 *        paginated.
 * @param bool $only_table_rows Optional. Return only the HTML code of the table
 *        rows.
 *
 * @return string The HTML output of the plugin's Uploaded Files Dashboard page.
 */
function sfu_uploadedfiles_manager($page = 1, $only_table_rows = false) {
	global $wpdb;
	$table_name1 = $wpdb->prefix . "sfu_log";
	$table_name3 = $wpdb->prefix . "sfu_dbxqueue";
	$def_other_cols = array( 'upload_date', 'user', 'properties', 'remarks', 'actions' );

	if ( !current_user_can( 'manage_options' ) ) return;

	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	$siteurl = site_url();
	$maxrows = (int)SFU_VAR("SFU_UPLOADEDFILES_TABLE_MAXROWS");

	//get log data from database
	//$files_total = $wpdb->get_var('SELECT COUNT(idlog) FROM '.$table_name1.' WHERE action = \'upload\'');
	//$filerecs = $wpdb->get_results('SELECT * FROM '.$table_name1.' WHERE action = \'upload\' ORDER BY date_from DESC'.( $maxrows > 0 ? ' LIMIT '.$maxrows.' OFFSET '.(($page - 1) * $maxrows) : '' ));
	$files_total = 0;
	$filerecs = array();
	$has_history = false;
	extract(sfu_uploadedfiles_get_filerecs($page));
	
	//get last record already read
	$last_idlog = get_option( "simple_file_upload_last_idlog", array( "pre" => 0, "post" => 0, "time" => 0 ) );
	
	//get visible columns and their order
	$cols = array();
	$cols_raw = explode(',', SFU_VAR("SFU_UPLOADEDFILES_COLUMNS"));
	//normalize column list
	foreach ( $cols_raw as $ind => $col ) $cols_raw[$ind] = strtolower(trim($col));
	//check if '#' column is visible
	$id_visible = in_array('#', $cols_raw);
	//'file' column is always visible and follows '#' column
	//create an associative array $cols where keys are the columns and values
	//are either true for visible columns or false for hidden ones
	$visible_cols_count = 0;
	foreach ( $cols_raw as $col )
		if ( ($key = array_search($col, $def_other_cols)) !== false ) {
			unset($def_other_cols[$key]);
			$cols[$col] = true;
			$visible_cols_count ++;
		}
	foreach ( $def_other_cols as $col ) $cols[$col] = false;
		
	//prepare html
	$echo_str = "";
	if ( !$only_table_rows ) {
		//Update last_idlog option so that next time Uploaded Files menu item is
		//pressed files have been read.
		//Option last_idlog requires a minimum interval of some seconds, defined
		//by advanced variable SFU_UPLOADEDFILES_RESET_TIME, before it can be
		//updated. This way, if the admin presses Uploaded Files menu item two
		//times immediately, the same number of unread files will not change.
		//It is noted that last_idlog option uses two values, 'pre' and 'post'.
		//The way they are updated makes sure that the number of unread files
		//gets reset only when Uploaded Files menu item is pressed and not
		//when the admin browses through the pages of the list (when pagination
		//is activated).
		$limit = (int)SFU_VAR("SFU_UPLOADEDFILES_RESET_TIME");
		if ( $limit == -1 || time() > $last_idlog["time"] + $limit ) {
			$last_idlog["pre"] = $last_idlog["post"];
			$last_idlog["post"] = $wpdb->get_var('SELECT MAX(idlog) FROM '.$table_name1);
			$last_idlog["time"] = time();
			sfu_update_option( "simple_file_upload_last_idlog", $last_idlog );
		}
		
		$echo_str .= "\n".'<div class="wrap">';
		$echo_str .= "\n\t".'<h2>'.esc_html__('List of Uploaded Files', 'simple-file-upload').'</h2>';
		$echo_str .= "\n\t".'<div style="position:relative;">';
		$echo_str .= sfu_add_loading_overlay("\n\t\t", "uploadedfiles");
		$echo_str .= "\n\t\t".'<div class="sfu_uploadedfiles_header" style="width: 100%;">';
		if ( $maxrows > 0 ) {
			$pages = ceil($files_total / $maxrows);
			$echo_str .= sfu_add_pagination_header("\n\t\t\t", "uploadedfiles", $page, $pages);
		}
		$echo_str .= "\n\t\t\t".'<input id="sfu_download_file_nonce" type="hidden" value="'.wp_create_nonce('sfu_download_file_invoker').'" />';
		$echo_str .= "\n\t\t".'</div>';
		$echo_str .= "\n\t\t".'<table id="sfu_uploadedfiles_table" class="sfu-uploadedfiles wp-list-table widefat fixed striped">';
		$echo_str .= "\n\t\t\t".'<thead>';
		$echo_str .= "\n\t\t\t\t".'<tr>';
		$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="5%" class="manage-column'.( $id_visible ? '' : ' hidden' ).'">';
		$echo_str .= "\n\t\t\t\t\t\t".'<label>#</label>';
		$echo_str .= "\n\t\t\t\t\t".'</th>';
		$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="30%" class="manage-column column-primary">';
		$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('File', 'simple-file-upload').'</label>';
		$echo_str .= "\n\t\t\t\t\t".'</th>';
		foreach ( $cols as $col => $is_visible ) {
			if ( $col == 'upload_date' ) {
				$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" class="manage-column'.( $is_visible ? '' : ' hidden' ).'">';
				$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Upload Date', 'simple-file-upload').'</label>';
				$echo_str .= "\n\t\t\t\t\t".'</th>';
			}
			elseif ( $col == 'user' ) {
				$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" class="manage-column'.( $is_visible ? '' : ' hidden' ).'">';
				$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('User', 'simple-file-upload').'</label>';
				$echo_str .= "\n\t\t\t\t\t".'</th>';
			}
			elseif ( $col == 'properties' ) {
				$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" class="manage-column'.( $is_visible ? '' : ' hidden' ).'">';
				$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Properties', 'simple-file-upload').'</label>';
				$echo_str .= "\n\t\t\t\t\t".'</th>';
			}
			elseif ( $col == 'remarks' ) {
				$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="25%" class="manage-column'.( $is_visible ? '' : ' hidden' ).'">';
				$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Remarks', 'simple-file-upload').'</label>';
				$echo_str .= "\n\t\t\t\t\t".'</th>';
			}
			elseif ( $col == 'actions' ) {
				$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" class="manage-column'.( $is_visible ? '' : ' hidden' ).'">';
				$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Actions', 'simple-file-upload').'</label>';
				$echo_str .= "\n\t\t\t\t\t".'</th>';
			}
		}
		$echo_str .= "\n\t\t\t\t".'</tr>';
		$echo_str .= "\n\t\t\t".'</thead>';
		$echo_str .= "\n\t\t\t".'<tbody>';
	}
	//echo the number of unread uploaded files in order to update the
	//notification bubble of the toplevel menu item
	$unread_files_count = sfu_get_new_files_count($last_idlog["pre"]);
	$echo_str .= "\n\t\t\t".'<!-- sfu_uploadedfiles_unread['.$unread_files_count.'] -->';
	
	$i = ($page - 1) * $maxrows;
	$abspath_notrailing_slash = substr(sfu_abspath(), 0, -1);
	$pagecode = sfu_safe_store_browser_params('sfu_uploaded_files&tag='.$page);
	$nopagecode = sfu_safe_store_browser_params('no_referer');
	foreach ( $filerecs as $filerec ) {
		$i ++;
		$initialrec = $filerec;
		//get all newer associated file records
		$historyrecs = array();
		if ( $has_history ) $historyrecs = $filerec->history;
		else $historyrecs = sfu_get_rec_new_history($initialrec->idlog);
		//get the latest record of this upload
		$filerec = $historyrecs[count($historyrecs) - 1];
		$filedata = sfu_get_filedata_from_rec($filerec, false, true, false);
		if ( $filedata == null ) $filedata = array();

		$echo_str .= "\n\t\t\t\t".'<tr class="sfu_row-'.$i.( $initialrec->idlog > $last_idlog["pre"] ? ' sfu_unread' : '' ).'">';
		$file_abspath = sfu_path_rel2abs($filerec->filepath);
		$file_relpath = ( substr($filerec->filepath, 0, 4) == 'abs:' ? substr($filerec->filepath, 4) : $filerec->filepath );
		$remote = sfu_check_file_remote_basic($file_abspath);
		$displayed_data = array(
			"file"			=> sfu_hide_credentials_from_ftpurl($file_relpath),
			"date"			=> get_date_from_gmt($initialrec->date_from),
			"user"			=> sfu_get_username_by_id($filerec->uploaduserid),
			"properties"	=> '',
			"remarks"		=> '<div class="sfu-remarks-container"></div>',
			"actions"		=> ''
		);
		$properties = sfu_init_uploadedfiles_properties();
		$actions = sfu_init_uploadedfiles_actions();
		$remarks = '';
		//check if file is stored in FTP location
		$file_in_ftp = ( substr($file_abspath, 0, 6) == 'ftp://' || substr($file_abspath, 0, 7) == 'ftps://' || substr($file_abspath, 0, 7) == 'sftp://' );
		//check if file resides inside WP root
		$file_in_root = ( !$file_in_ftp && substr($file_abspath, 0, strlen($abspath_notrailing_slash)) == $abspath_notrailing_slash );
		$file_is_local = !$file_in_ftp;
		//check if record is obsolete
		$obsolete = ( $filerec->date_to != "0000-00-00 00:00:00" );
		//check if file exists for non-obsolete or local uploads
		$file_exists = ( !$obsolete || $file_is_local ? sfu_file_exists($file_abspath, "sfu_uploadedfiles_manager") : false );
		//check if file is associated with Media item
		$has_media = ( $file_in_root && $file_exists && !$obsolete && isset($filedata["media"]) );
		
		//update properties
		$properties['status']['icon'] = ( $file_exists ? ( $obsolete ? "obsolete" : "ok" ) : "notexists" );
		$properties['userdata']['visible'] = ( count(sfu_get_userdata_from_rec($filerec)) > 0 );
		if ( $has_media ) {
			$properties['media']['visible'] = true;
			$properties['media']['remarks'] = sprintf(__('File is associated with Media item ID %s', 'simple-file-upload'), '<strong>'.$filedata["media"]["attach_id"].'</strong>');
		}
		$properties['ftp']['visible'] = $file_in_ftp;
		/**
		 * Customize Uploaded File Properties.
		 *
		 * This filter allows scripts to customize the list of properties of an
		 * uploaded file.
		 *
		 * @since 4.8.0
		 *
		 * @param array $properties The list of properties of the file.
		 * @param object $filerec The database record of the uploaded file.
		 * @param integer $i The file's index in the list of uploaded files.
		*/
		$properties = apply_filters("_sfu_uploadefiles_file_properties", $properties, $filerec, $i);

		//update actions
		$details_href_net = $siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=file_details&file=byID:'.$filerec->idlog;
		if ( $actions['details']['allowed'] ) {
			$actions['details']['visible'] = true;
			$actions['details']['href'] = $details_href_net.'&invoker='.$nopagecode.'&c='.$admin_nonce;
		}
		$media_href = null;
		if ( $has_media && $actions['media']['allowed'] ) {
			$actions['media']['visible'] = true;
			$media_href = get_attachment_link( $filedata["media"]["attach_id"] );
			$actions['media']['href'] = $media_href;
		}
		$adminbrowser_href = false;
		if ( $file_in_root && $file_exists && !$obsolete && $actions['adminbrowser']['allowed'] ) {
			$only_path = sfu_basedir($file_relpath);
			$dir_code = sfu_prepare_to_batch_safe_store_filepath($only_path.'{{'.sfu_basename($file_relpath).'}}');
			$adminbrowser_href = $siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=file_browser&dir='.$dir_code.'&c='.$admin_nonce;
			$actions['adminbrowser']['visible'] = true;
			$actions['adminbrowser']['href'] = $adminbrowser_href;
		}
		$historylog_href = $siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=view_log&invoker='.$initialrec->idlog.'&c='.$admin_nonce;
		if ( $actions['historylog']['allowed'] ) {
			$actions['historylog']['visible'] = true;
			$actions['historylog']['href'] = $historylog_href;
		}
		$link_href = ( $file_in_root ? site_url().( substr($file_relpath, 0, 1) == '/' ? '' : '/' ) : '' ).$file_relpath;
		if ( $file_in_root && $file_exists && !$obsolete && $actions['link']['allowed'] ) {
			$actions['link']['visible'] = true;
			$actions['link']['href'] = $link_href;
		}
		$download_href = false;
		if ( $file_exists && !$obsolete && !$remote && $actions['download']['allowed'] ) {
			$file_code = sfu_prepare_to_batch_safe_store_filepath(sfu_path_abs2rel($file_abspath));
			$download_href = 'sfu_download_file(\''.$file_code.'\', '.$i.'); return false;';
			$actions['download']['visible'] = true;
			$actions['download']['href'] = '';
			$actions['download']['onclick'] = $download_href;
			$actions['download']['newtab'] = false;
		}
		/**
		 * Customize Uploaded File Actions.
		 *
		 * This filter allows scripts to customize the list of actions of an
		 * uploaded file.
		 *
		 * @since 4.8.0
		 *
		 * @param array $actions The list of actions of the file.
		 * @param object $filerec The database record of the uploaded file.
		 * @param integer $i The file's index in the list of uploaded files.
		*/
		$actions = apply_filters("_sfu_uploadefiles_file_actions", $actions, $filerec, $i);

		//update default file link action
		$default_link = esc_html($displayed_data["file"]);
		if ( SFU_VAR("SFU_UPLOADEDFILES_DEFACTION") == "details" )
			$default_link = '<a href="'.esc_url($details_href_net).'&invoker='.esc_attr($pagecode).'" title="'.esc_html__('Go to file details', 'simple-file-upload').'">'.esc_html($file_relpath).'</a>';
		elseif ( $file_in_root && $file_exists && !$obsolete && SFU_VAR("SFU_UPLOADEDFILES_DEFACTION") == "adminbrowser" ) {
			if ( $adminbrowser_href === false ) {
				$only_path = sfu_basedir($file_relpath);
				$dir_code = sfu_prepare_to_batch_safe_store_filepath($only_path.'{{'.sfu_basename($file_relpath).'}}');
				$adminbrowser_href = $siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=file_browser&dir='.$dir_code.'&c='.$admin_nonce;
			}
			$default_link = '<a href="'.esc_url($adminbrowser_href).'" title="'.esc_html__('Open file in File Browser', 'simple-file-upload').'">'.esc_html($file_relpath).'</a>';
		}
		elseif ( SFU_VAR("SFU_UPLOADEDFILES_DEFACTION") == "historylog" )
			$default_link = '<a href="'.esc_url($historylog_href).'" title="'.esc_html__('Go to View Log record of file', 'simple-file-upload').'">'.esc_html($file_relpath).'</a>';
		elseif ( ( $file_in_ftp || $file_in_root ) && $file_exists && !$obsolete && SFU_VAR("SFU_UPLOADEDFILES_DEFACTION") == "link" )
			$default_link = '<a href="'.esc_url($link_href).'" title="'.esc_html__('Open file link', 'simple-file-upload').'">'.esc_html($file_relpath).'</a>';
		elseif ( !$file_in_ftp && $file_exists && !$obsolete && SFU_VAR("SFU_UPLOADEDFILES_DEFACTION") == "download" ) {
			if ( $download_href === false ) {
				$file_code = sfu_prepare_to_batch_safe_store_filepath(sfu_path_abs2rel($file_abspath));
				$download_href = 'sfu_download_file(\''.esc_attr($file_code).'\', '.$i.'); return false;';
			}
			$default_link = '<a href="" title="'.esc_html__('Download file', 'simple-file-upload').'" onclick="'.esc_attr($download_href).'">'.esc_html($file_relpath).'</a>';
		}
		/**
		 * Customize Default File Link.
		 *
		 * This filter allows scripts to customize the default file link action
		 * of an uploaded file.
		 *
		 * @since 4.8.0
		 *
		 * @param string $default_link The default file link action.
		 * @param object $filerec The database record of the uploaded file.
		 * @param integer $i The file's index in the list of uploaded files.
		*/
		$default_link = apply_filters("_sfu_uploadefiles_file_link", $default_link, $filerec, $i);

		$displayed_data["file"] = $default_link;
		$displayed_data["properties"] = sfu_render_uploadedfiles_properties($properties, $i);
		$displayed_data["actions"] = sfu_render_uploadedfiles_actions($actions);
		$echo_str .= "\n\t\t\t\t\t".'<th style="word-wrap: break-word;"'.( $id_visible ? '' : ' class="hidden"' ).'>'.$i.'</th>';
		$echo_str .= "\n\t\t\t\t\t".'<td class="column-primary" data-colname="'.esc_html__('File', 'simple-file-upload').'">'.$displayed_data["file"];
		$echo_str .= "\n\t\t\t\t\t\t".'<div id="sfu_file_download_container_'.$i.'" style="display: none;"></div>';
		if ( $visible_cols_count > 0 ) $echo_str .= "\n\t\t\t\t\t\t".'<button type="button" class="toggle-row"><span class="screen-reader-text">'.esc_html__('Show more details', 'simple-file-upload').'</span></button>';
		$echo_str .= "\n\t\t\t\t\t".'</td>';
		foreach ( $cols as $col => $is_visible )
			if ( $col == 'upload_date' ) $echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Upload Date', 'simple-file-upload').'"'.( $is_visible ? '' : ' class="hidden"' ).'>'.esc_html($displayed_data["date"]).'</td>';
			elseif ( $col == 'user' ) $echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('User', 'simple-file-upload').'"'.( $is_visible ? '' : ' class="hidden"' ).'>'.esc_html($displayed_data["user"]).'</td>';
			elseif ( $col == 'properties' ) $echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Properties', 'simple-file-upload').'"'.( $is_visible ? '' : ' class="hidden"' ).'>'.$displayed_data["properties"].'</td>';
			elseif ( $col == 'remarks' ) $echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Remarks', 'simple-file-upload').'"'.( $is_visible ? '' : ' class="hidden"' ).'>'.$displayed_data["remarks"].'</td>';
			elseif ( $col == 'actions' ) $echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Actions', 'simple-file-upload').'"'.( $is_visible ? '' : ' class="hidden"' ).'>'.$displayed_data["actions"].'</td>';
		$echo_str .= "\n\t\t\t\t".'</tr>';
	}
	//store file paths to safe
	sfu_batch_safe_store_filepaths();
	if ( !$only_table_rows ) {
		$echo_str .= "\n\t\t\t".'</tbody>';
		$echo_str .= "\n\t\t".'</table>';
		$echo_str .= "\n\t".'</div>';
		$handler = 'function() { sfu_attach_uploadedfiles_events(); }';
		$echo_str .= "\n\t".'<script type="text/javascript">if(window.addEventListener) { window.addEventListener("load", '.$handler.', false); } else if(window.attachEvent) { window.attachEvent("onload", '.$handler.'); } else { window["onload"] = '.$handler.'; }</script>';
		$echo_str .= "\n".'</div>';
	}

	/**
	 * Customize Uploaded Files Page Output.
	 *
	 * This filter allows scripts to customize the HTML code of Uploaded Files
	 * Dashboard page.
	 *
	 * @since 4.8.0
	 *
	 * @param string $echo_str The HTML code of Uploaded Files page.
	 * @param integer $page The current shown page of uploaded files list.
	 * @param bool $only_table_rows Return only HTML code of table rows.
	*/
	$echo_str = apply_filters("_sfu_uploadedfiles_output", $echo_str, $page, $only_table_rows);
	return $echo_str;
}

/**
 * Get List of Uploaded Files.
 *
 * This function returns the list of uploaded files to be displayed in Uploaded
 * Files Dashboard page.
 *
 * @since 4.9.1
 *
 * @redeclarable
 *
 * @param integer $page The page number where the uploaded files belong.
 *
 * @return array An array holding the list of uploaded files.
 */
function sfu_uploadedfiles_get_filerecs($page) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $wpdb;
	$table_name1 = $wpdb->prefix . "sfu_log";
	$maxrows = (int)SFU_VAR("SFU_UPLOADEDFILES_TABLE_MAXROWS");
	$ret = array(
		"files_total"	=> 0,
		"filerecs"		=> array(),
		"has_history"	=> false
	);

	if ( SFU_VAR("SFU_UPLOADEDFILES_HIDEINVALID") != "true" ) {
		$ret["files_total"] = $wpdb->get_var('SELECT COUNT(idlog) FROM '.$table_name1.' WHERE action = \'upload\'');
		$ret["filerecs"] = $wpdb->get_results('SELECT * FROM '.$table_name1.' WHERE action = \'upload\' ORDER BY date_from DESC'.( $maxrows > 0 ? ' LIMIT '.$maxrows.' OFFSET '.(($page - 1) * $maxrows) : '' ));
	}
	else {
		$filerecs = $wpdb->get_results('SELECT * FROM '.$table_name1.' WHERE action = \'upload\' ORDER BY date_from DESC');
		foreach ( $filerecs as $ind => $filerec ) {
			$initialrec = $filerec;
			//get all newer associated file records
			$historyrecs = sfu_get_rec_new_history($initialrec->idlog);
			//get the latest record of this upload
			$filerec = $historyrecs[count($historyrecs) - 1];
			$file_abspath = sfu_path_rel2abs($filerec->filepath);
			//check if record is obsolete
			$obsolete = ( $filerec->date_to != "0000-00-00 00:00:00" );
			//remove record if it is obsolete or file does not exist
			if ( $obsolete || !sfu_file_exists($file_abspath, "sfu_uploadedfiles_get_filerecs") ) unset($filerecs[$ind]);
			else $filerecs[$ind]->history = $historyrecs;
		}
		$ret["files_total"] = count($filerecs);
		if (  $maxrows > 0 ) $filerecs = array_slice($filerecs, ($page - 1) * $maxrows, $maxrows);
		$ret["filerecs"] = $filerecs;
		$ret["has_history"] = true;
	}
	
	return $ret;
}

/**
 * Generate Default List of Properties of an Uploaded File.
 *
 * This function generates the list of default properties of an uploaded file.
 * Each property has an icon, a title (when the mouse hovers over the icon) and
 * remarks (shown in Remarks column when the mouse hovers over the icon).
 *
 * @since 4.7.0
 *
 * @return array An array of default properties of an uploaded file.
 */
function sfu_init_uploadedfiles_properties() {
	$props["status"] = array(
		"icon"			=> "obsolete",
		"icon-list"		=> array(
			"ok"			=> "dashicons-yes",
			"notexists"		=> "dashicons-trash",
			"obsolete"		=> "dashicons-warning"
		),
		"title"			=> "",
		"title-list"	=> array(
			"ok"			=> __('File is Ok', 'simple-file-upload'),
			"notexists"		=> __('File does not exist', 'simple-file-upload'),
			"obsolete"		=> __('Record is invalid', 'simple-file-upload')
		),
		"visible"		=> true,
		"remarks"		=> '',
		"remarks-list"	=> array(
			"ok"			=> __('File uploaded successfully to the website', 'simple-file-upload'),
			"notexists"		=> __('File does not exist anymore in the website', 'simple-file-upload'),
			"obsolete"		=> __('Record is not valid anymore', 'simple-file-upload')
		),
		"code"		=> sfu_create_random_string(6)
	);
	$props["userdata"] = array(
		"icon"		=> "dashicons-id-alt",
		"title"		=> __('File has user data', 'simple-file-upload'),
		"visible"	=> false,
		"remarks"	=> __('File has user data, accessible in File Details', 'simple-file-upload'),
		"code"		=> sfu_create_random_string(6)
	);
	$props["media"] = array(
		"icon"		=> "dashicons-admin-media",
		"title"		=> __('File is associated with Media item', 'simple-file-upload'),
		"visible"	=> false,
		"remarks"	=> __('File is associated with Media item', 'simple-file-upload'),
		"code"		=> sfu_create_random_string(6)
	);
	$props["ftp"] = array(
		"icon"		=> "sfu-dashicons-ftp",
		"title"		=> __('File saved in FTP', 'simple-file-upload'),
		"visible"	=> false,
		"remarks"	=> __('File has been saved in FTP location', 'simple-file-upload'),
		"code"		=> sfu_create_random_string(6)
	);
	
	return $props;
}

/**
 * Generate Default List of Actions of an Uploaded File.
 *
 * This function generates the list of default actions of an uploaded file. Each
 * action has an icon, a title (when the mouse hovers over the icon) and a link
 * URL (the action itself).
 *
 * @since 4.7.0
 *
 * @return array An array of default actions of an uploaded file.
 */
function sfu_init_uploadedfiles_actions() {
	$def_actions["details"] = array(
		"icon"		=> "dashicons-info",
		"title"		=> __('View file details', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	$def_actions["media"] = array(
		"icon"		=> "sfu-dashicons-media-external",
		"title"		=> __('Open associated Media item', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	$def_actions["adminbrowser"] = array(
		"icon"		=> "dashicons-portfolio",
		"title"		=> __('Locate file in File Browser', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	$def_actions["historylog"] = array(
		"icon"		=> "dashicons-backup",
		"title"		=> __('Locate file record in View Log', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	$def_actions["link"] = array(
		"icon"		=> "dashicons-external",
		"title"		=> __('Open file link', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	$def_actions["download"] = array(
		"icon"		=> "dashicons-download",
		"title"		=> __('Download file', 'simple-file-upload'),
		"allowed"	=> false,
		"visible"	=> false,
		"href"		=> "",
		"newtab"	=> true,
		"color"		=> "default"
	);
	
	//get visible actions and their order
	$actions = array();
	$actions_raw = explode(',', SFU_VAR("SFU_UPLOADEDFILES_ACTIONS"));
	//normalize action list
	foreach ( $actions_raw as $ind => $action ) $actions_raw[$ind] = strtolower(trim($action));
	//generate associative array of actions adjusting order and 'allowed'
	//property
	foreach ( $actions_raw as $ind => $action )
		if ( isset($def_actions[$action]) ) {
			$actions[$action] = $def_actions[$action];
			$actions[$action]['allowed'] = true;
			unset($def_actions[$action]);
		}
	foreach ( $def_actions as $action => $props ) $actions[$action] = $props;
	
	return $actions;
}

/**
 * Display Properties of an Uploaded File.
 *
 * This function generates the HTML code of the properties of an uploaded file
 * that will be shown in Properties column.
 *
 * @since 4.7.0
 *
 * @redeclarable
 *
 * @param array $props The properties of the uploaded file.
 * @param integer $index The index of the uploaded file.
 *
 * @return string The HTML code of the properties of an uploaded file.
 */
function sfu_render_uploadedfiles_properties($props, $index) {
	$a = func_get_args(); switch(SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out)) { case 'X': break; case 'R': return $out; break; case 'D': die($out); break; }
	$i = 0;
	$echo_str = "";
	foreach ( $props as $key => $prop ) {
		$ii = $i + 1;
		$iconclass = $prop['icon'];
		if ( isset($prop['icon-list']) ) $iconclass = $prop['icon-list'][$prop['icon']];
		$title = $prop['title'];
		if ( isset($prop['title-list']) ) $title = $prop['title-list'][$prop['icon']];
		$remarks = $prop['remarks'];
		if ( isset($prop['remarks-list']) ) $remarks = $prop['remarks-list'][$prop['icon']];
		$echo_str .= '<div id="p_'.esc_attr($index.'_'.$ii).'" class="sfu-properties dashicons '.esc_attr($iconclass).( $i == 0 ? '' : ' sfu-dashicons-after' ).( $prop['visible'] ? '' : ' sfu-dashicons-hidden' ).'" title="'.esc_attr($title).'"><input type="hidden" class="sfu-remarks" value="'.sfu_plugin_encode_string($remarks).'" /></div>';
		$i ++;
	}
	
	return $echo_str;
}

/**
 * Display Actions of an Uploaded File.
 *
 * This function generates the HTML code of the actions of an uploaded file that
 * will be shown in Actions column.
 *
 * @since 4.7.0
 *
 * @redeclarable
 *
 * @param array $actions The actions of the uploaded file.
 *
 * @return string The HTML code of the actions of an uploaded file.
 */
function sfu_render_uploadedfiles_actions($actions) {
	$a = func_get_args(); switch(SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out)) { case 'X': break; case 'R': return $out; break; case 'D': die($out); break; }
	$i = 0;
	$echo_str = "";
	foreach ( $actions as $key => $action ) {
		$iconclass = $action['icon'];
		if ( isset($action['icon-list']) ) $iconclass = $action['icon-list'][$action['icon']];
		$title = $action['title'];
		if ( isset($action['title-list']) ) $title = $action['title-list'][$action['icon']];
		$onclick = ( isset($action['onclick']) ? ' onclick="'.esc_attr($action['onclick']).'"' : '' );
		$echo_str .= '<a class="dashicons '.esc_attr($iconclass).( $i == 0 ? '' : ' sfu-dashicons-after' ).( $action['visible'] ? '' : ' sfu-dashicons-hidden' ).'" href="'.esc_url($action['href']).'" target="'.( !isset($action['newtab']) || $action['newtab'] ? '_blank' : '_self' ).'" title="'.esc_attr($title).'"'.( isset($action['color']) && $action['color'] != 'default' ? ' style="color:'.esc_attr($action['color']).';"' : '' ).$onclick.'></a>';
		$i ++;
	}
	
	return $echo_str;
}

/**
 * Display Unread Uploaded File in Admin Bar.
 *
 * This function displays the number of unread uploaded files in Admin Bar.
 *
 * @since 4.8.0
 */
function sfu_admin_toolbar_new_uploads() {
	global $wp_admin_bar;
	$is_admin = current_user_can( 'manage_options' );
	
	if ( $is_admin && SFU_VAR("SFU_UPLOADEDFILES_BARMENU") == "true" ) {
		//get the number of new (unread) uploaded files
		$unread_files_count = sfu_get_unread_files_count();
		$text = $unread_files_count;
		if ( $unread_files_count > 99 ) $text = "99+";
		$title = ( $unread_files_count <= 0 ? __('No new files uploaded', 'simple-file-upload') : sprintf(_n('%s new file uploaded', '%s new files uploaded', $unread_files_count, 'simple-file-upload'), $unread_files_count) );

		$args = array(
			'id'     => 'sfu_uploads',
			'title'  => '<span class="ab-icon"></span><span class="ab-label">'.esc_html($unread_files_count).'</span><span class="screen-reader-text">'.esc_html($title).'</span>',
			'href'   => admin_url( 'admin.php?page=sfu_uploaded_files' ),
			'group'  => false,
			'meta'   => array(
				'title'    => $title,
				'class'    => ( $unread_files_count == 0 && SFU_VAR("SFU_UPLOADEDFILES_BARAUTOHIDE") == "true" ? 'hidden' : '' )
			),
		);
		$wp_admin_bar->add_menu( $args );
	}
}

/**
 * Display Files Per Page in Uploaded Files Screen Options.
 *
 * This function displays the number of uploaded files per page to display in
 * the screen options section of Uploaded Files Dashboard page.
 *
 * @since 4.8.0
 */
function sfu_uploadedfiles_screen_options() {
	global $sfu_uploadedfiles_hook_suffix;

	$screen = get_current_screen();
	// get out of here if we are not on uploadedfiles page
	if( !is_object($screen) || $screen->id != $sfu_uploadedfiles_hook_suffix ) return;

	$args = array(
		'label'    => __('Files per page', 'simple-file-upload'),
		'default'  => SFU_VAR("SFU_UPLOADEDFILES_TABLE_MAXROWS"),
		'option'   => 'sfu_uploadedfiles_per_page'
	);
	add_screen_option( 'per_page', $args );
}