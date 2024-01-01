<?php

/**
 * Initialize Dashboard Area of Plugin
 *
 * This file initializes the Dashboard area of the plugin; it registers the
 * Dashboard menu pages and processes Dashboard requests.
 *
 * @link /lib/sfu_admin.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 2.1.2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register Dashboard Styles and Scripts.
 *
 * This function registers styles and scripts for Dashboard area.
 *
 * @since 2.4.6
 */
function simple_file_upload_admin_init() {
	$uri = ( isset($_SERVER['REQUEST_URI']) ? sanitize_url($_SERVER['REQUEST_URI']) : '' );
	$is_admin = current_user_can( 'manage_options' );
	$can_edit_posts = ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) );
	$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && $can_edit_posts );
	if ( is_admin() && ( ( $is_admin && strpos($uri, "options-general.php") !== false ) ) ||
		//conditional that will register scripts for non-admin users who can
		//edit posts or pages so that they can open the shortcode composer
		( is_admin() && !$is_admin && $can_open_composer && strpos($uri, "admin.php") !== false ) ) {
		//apply sfu_before_admin_scripts to get additional settings 
		$changable_data = array();
		/**
		 * Execute Custom Actions Before Loading Admin Scripts.
		 *
		 * This filter allows to execute custom actions before scripts and
		 * styles of the plugin's main Dashboard area are loaded. Loading of
		 * plugin's scripts and styles can be completely customised.
		 *
		 * @since 4.1.0
		 *
		 * @param array $changable_data {
		 *     Controls loading of frontpage scripts.
		 *
		 *     @type mixed $return_value Optional. If it is set then no
		 *           frontpage scripts will be loaded.
		 *     @type string $correct_NextGenGallery_incompatibility Optional. If
		 *           it is set to "true" then JQuery UI styles will not be
		 *           loaded in order to avoid incompatibility with NextGEN
		 *           Gallery plugin.
		 *     @type string $correct_JQueryUI_incompatibility Optional. If it is
		 *           set to "true" then JQuery UI styles will not be loaded
		 *           (same as previous parameter).
		 *     @type string $exclude_datepicker Optional. If it is set to "true"
		 *           then jQuery datepicker styles and scripts will not be
		 *           loaded.
		 * }
		 */
		$ret_data = apply_filters('sfu_before_admin_scripts', $changable_data);
		//if $ret_data contains 'return_value' key then no scripts will be
		//registered
		if ( isset($ret_data['return_value']) ) return $ret_data['return_value'];
		//continue with script and style registering
		wp_register_style('simple-file-upload-admin-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminstyle.css',false,'1.0','all');
		wp_register_style('simple-file-upload-adminbar-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminbarstyle.css',false,'1.0','all');
		//do not register JQuery UI css if $ret_data denotes incompatibility
		//issues
		if ( ( !isset($ret_data["correct_NextGenGallery_incompatibility"]) || $ret_data["correct_NextGenGallery_incompatibility"] != "true" ) &&
			( !isset($ret_data["correct_JQueryUI_incompatibility"]) || $ret_data["correct_JQueryUI_incompatibility"] != "true" ) )
			wp_register_style('jquery-ui-css', SFUPLUGIN_DIR.'vendor/jquery/jquery-ui.min.css');
		//don't load datepicker js if $ret_data exclude_datepicker flag is true
		if ( !isset($ret_data["exclude_datepicker"]) || $ret_data["exclude_datepicker"] != "true" )
			wp_register_script('jquery-ui-datepicker', false, array('jquery'));
		wp_register_script('wp-color-picker-alpha', SFUPLUGIN_DIR.'vendor/wp-color-picker-alpha/wp-color-picker-alpha.min.js', array( 'wp-color-picker' ), false, true);
		wp_register_script('simple_file_upload_admin_script', SFUPLUGIN_DIR.'js/simple_file_upload_adminfunctions.js', array( 'wp-color-picker' ), false, true);
		/**
		 * Let Scripts Register Custom Dashboard Styles and Scripts.
		 *
		 * This filter allows extensions or other scripts to register their own
		 * Dashboard scripts and styles.
		 *
		 * @since 4.1.0
		 */
		do_action("_sfu_register_admin_scripts");
		if ( !$is_admin ) {
			add_action('admin_post_edit_shortcode', 'simple_file_upload_manage_dashboard');
			add_action('admin_print_scripts', 'sfu_enqueue_admin_scripts');
		}
	}
	//register scripts for Uploaded Files
	elseif ( is_admin() && $is_admin && strpos($uri, "admin.php") !== false ) {
		//apply sfu_before_admin_scripts to get additional settings 
		$changable_data = array();
		/**
		 * Execute Custom Actions Before Loading Uploaded Files Scripts.
		 *
		 * This filter allows to execute custom actions before scripts and
		 * styles of the plugin's Uploaded Files Dashboard page are loaded.
		 * Loading of plugin's scripts and styles can be completely customised.
		 *
		 * @since 4.7.0
		 *
		 * @param array $changable_data {
		 *     Controls loading of frontpage scripts.
		 *
		 *     @type mixed $return_value Optional. If it is set then no
		 *           frontpage scripts will be loaded.
		 *     @type string $correct_NextGenGallery_incompatibility Optional. If
		 *           it is set to "true" then JQuery UI styles will not be
		 *           loaded in order to avoid incompatibility with NextGEN
		 *           Gallery plugin.
		 *     @type string $correct_JQueryUI_incompatibility Optional. If it is
		 *           set to "true" then JQuery UI styles will not be loaded
		 *           (same as previous parameter).
		 * }
		 */
		$ret_data = apply_filters('sfu_before_uploadedfiles_admin_scripts', $changable_data);
		//if $ret_data contains 'return_value' key then no scripts will be
		//registered
		if ( isset($ret_data['return_value']) ) return $ret_data['return_value'];
		//continue with script and style registering
		wp_register_style('simple-file-upload-admin-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminstyle.css',false,'1.0','all');
		wp_register_style('simple-file-upload-adminbar-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminbarstyle.css',false,'1.0','all');
		//do not register JQuery UI css if $ret_data denotes incompatibility
		//issues
		if ( ( !isset($ret_data["correct_NextGenGallery_incompatibility"]) || $ret_data["correct_NextGenGallery_incompatibility"] != "true" ) &&
			( !isset($ret_data["correct_JQueryUI_incompatibility"]) || $ret_data["correct_JQueryUI_incompatibility"] != "true" ) )
			wp_register_style('jquery-ui-css', SFUPLUGIN_DIR.'vendor/jquery/jquery-ui.min.css');
		wp_register_script('simple_file_upload_admin_script', SFUPLUGIN_DIR.'js/simple_file_upload_adminfunctions.js', array( 'wp-color-picker' ), false, true);
	}
	//register scripts for admin bar menu item
	elseif ( is_admin() && $is_admin ) {
		//script and style registering
		wp_register_style('simple-file-upload-adminbar-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminbarstyle.css',false,'1.0','all');
	}
}

/**
 * Register Dashboard Menu Pages.
 *
 * This function registers the Dashboard pages of the plugin.
 *
 * @since 2.1.2
 */
function simple_file_upload_add_admin_pages() {
	global $wpdb;
	global $sfu_uploadedfiles_hook_suffix;
	$table_name1 = $wpdb->prefix . "sfu_log";

	$page_hook_suffix = false;
	if ( current_user_can( 'manage_options' ) ) $page_hook_suffix = add_options_page(__('Simple Upload', 'simple-file-upload'), __('Simple Upload', 'simple-file-upload'), 'manage_options', 'simple_file_upload', 'simple_file_upload_manage_dashboard');
	if ( $page_hook_suffix !== false ) add_action('admin_print_scripts-'.$page_hook_suffix, 'sfu_enqueue_admin_scripts');
	//conditional that will create Simple Upload Dashboard menu, if it
	//has not already been created, for non-admin users who can edit posts or
	//pages, so that their requests for opening the shortcode composer can be
	//handled
	elseif ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) ) ) {
		$page_hook_suffix = add_menu_page('Simple Upload', 'Simple Upload', 'read', 'simple_file_upload', 'simple_file_upload_manage_dashboard_editor');
		if ( $page_hook_suffix !== false ) add_action('admin_print_scripts-'.$page_hook_suffix, 'sfu_enqueue_admin_scripts');
	}
	//add Uploaded Files menu if it is allowed
	$sfu_uploadedfiles_hook_suffix = false;
	if ( current_user_can( 'manage_options' ) && SFU_VAR("SFU_UPLOADEDFILES_MENU") == "true" ) {
		//get the number of new (unread) uploaded files
		$unread_files_count = sfu_get_unread_files_count();
		$text = $unread_files_count;
		if ( $unread_files_count > 99 ) $text = "99+";
		$title = __('Uploaded Files', 'simple-file-upload').' <span class="update-plugins count-'.$unread_files_count.'"><span class="plugin-count">'.$text.'</span></span>';
		$sfu_uploadedfiles_hook_suffix = add_menu_page( 
			__('Uploaded Files', 'simple-file-upload'),
			$title,
			'manage_options',
			'sfu_uploaded_files',
			'sfu_uploadedfiles_menu',
			'dashicons-upload',
			6
		); 
	}
	if ( $sfu_uploadedfiles_hook_suffix !== false ) {
		add_action('admin_print_scripts-'.$sfu_uploadedfiles_hook_suffix, 'sfu_enqueue_uploadedfiles_admin_scripts');
	}
	//enqueue scripts for admin bar menu item
	if ( current_user_can( 'manage_options' ) )
		add_action('admin_print_scripts', 'sfu_enqueue_uploadedfiles_adminbar_scripts');
}

/**
 * Enqueue Main Dashboard Page Styles and Scripts.
 *
 * This function registers the styles and scripts of the plugin's main
 * Dashboard page.
 *
 * @since 2.4.6
 */
function sfu_enqueue_admin_scripts() {
	$uri = ( isset($_SERVER['REQUEST_URI']) ? sanitize_url($_SERVER['REQUEST_URI']) : '' );
	$is_admin = current_user_can( 'manage_options' );
	$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && ( current_user_can( 'edit_pages' ) || current_user_can( 'edit_posts' ) ) );
	if ( is_admin() && ( ( $is_admin && strpos($uri, "options-general.php") !== false ) ) ||
		//conditional that will enqueue scripts for non-admin users who can
		//edit posts or pages so that they can open the shortcode composer
		( is_admin() && $can_open_composer && strpos($uri, "admin.php") !== false ) ) {
		//apply sfu_before_admin_scripts to get additional settings 
		$changable_data = array();
		/** This filter is documented above */
		$ret_data = apply_filters('sfu_before_admin_scripts', $changable_data);
		//if $ret_data contains 'return_value' key then no scripts will be
		//enqueued
		if ( isset($ret_data['return_value']) ) return $ret_data['return_value'];
		//continue with script and style enqueuing
		wp_enqueue_style('simple-file-upload-admin-style');
		wp_enqueue_style('simple-file-upload-adminbar-style');
		//do not enqueue JQuery UI css if $ret_data denotes incompatibility
		//issues
		if ( ( !isset($ret_data["correct_NextGenGallery_incompatibility"]) || $ret_data["correct_NextGenGallery_incompatibility"] != "true" ) &&
			( !isset($ret_data["correct_JQueryUI_incompatibility"]) || $ret_data["correct_JQueryUI_incompatibility"] != "true" ) )
			wp_enqueue_style('jquery-ui-css');
		wp_enqueue_style( 'wp-color-picker' );
		//don't load datepicker js if $ret_data exclude_datepicker flag is true
		if ( !isset($ret_data["exclude_datepicker"]) || $ret_data["exclude_datepicker"] != "true" )
			wp_enqueue_script('jquery-ui-datepicker');
		wp_enqueue_script( 'wp-color-picker-alpha' );
		wp_enqueue_script('simple_file_upload_admin_script');
		/**
		 * Let Scripts Enqueue Custom Dashboard Styles and Scripts.
		 *
		 * This filter allows extensions or other scripts to enqueue their own
		 * Dashboard scripts and styles.
		 *
		 * @since 4.1.0
		 */
		do_action("_sfu_enqueue_admin_scripts");
		$SFUPluginParams = array("sfu_ajax_url" => sfu_ajaxurl());
		wp_localize_script( 'simple_file_upload_admin_script', 'SFUPluginParams', $SFUPluginParams );
	}
}

/**
 * Enqueue Uploaded Files Dashboard Page Styles and Scripts.
 *
 * This function registers the styles and scripts of the plugin's Uploaded Files
 * Dashboard page.
 *
 * @since 4.7.0
 */
function sfu_enqueue_uploadedfiles_admin_scripts() {
	$uri = ( isset($_SERVER['REQUEST_URI']) ? sanitize_url($_SERVER['REQUEST_URI']) : '' );
	$is_admin = current_user_can( 'manage_options' );
	if ( is_admin() && $is_admin && strpos($uri, "admin.php") !== false ) {
		//apply sfu_before_admin_scripts to get additional settings 
		$changable_data = array();
		/** This filter is documented above */
		$ret_data = apply_filters('sfu_before_uploadedfiles_admin_scripts', $changable_data);
		//if $ret_data contains 'return_value' key then no scripts will be
		//enqueued
		if ( isset($ret_data['return_value']) ) return $ret_data['return_value'];
		//continue with script and style enqueuing
		wp_enqueue_style('simple-file-upload-admin-style');
		wp_enqueue_style('simple-file-upload-adminbar-style');
		//do not enqueue JQuery UI css if $ret_data denotes incompatibility
		//issues
		if ( ( !isset($ret_data["correct_NextGenGallery_incompatibility"]) || $ret_data["correct_NextGenGallery_incompatibility"] != "true" ) &&
			( !isset($ret_data["correct_JQueryUI_incompatibility"]) || $ret_data["correct_JQueryUI_incompatibility"] != "true" ) )
			wp_enqueue_style('jquery-ui-css');
		wp_enqueue_script('simple_file_upload_admin_script');
		$SFUPluginParams = array("sfu_ajax_url" => sfu_ajaxurl());
		wp_localize_script( 'simple_file_upload_admin_script', 'SFUPluginParams', $SFUPluginParams );
	}
}

/**
 * Enqueue Admin Bar Styles and Scripts.
 *
 * This function registers the styles and scripts of the plugin for the Admin
 * Bar.
 *
 * @since 4.8.0
 */
function sfu_enqueue_uploadedfiles_adminbar_scripts() {
	$is_admin = current_user_can( 'manage_options' );
	if ( is_admin() && $is_admin ) {
		//script and style enqueuing
		wp_enqueue_style('simple-file-upload-adminbar-style');
	}
}


function simple_file_upload_install() {
	/**
	 * Execute Install Pre Actions.
	 *
	 * Allow extensions to execute custom actions before plugin is activated.
	 *
	 * @since 4.24.0
	 */
	do_action("_sfu_install_pre_actions");
	simple_file_upload_install_actions();
}

/**
 * Initialize Tables.
 *
 * This function initializes the plugin's database tables and other actions.
 *
 * @since 2.4.1
 */
function simple_file_upload_install_actions() {
	global $wpdb;
	global $sfu_tb_log_version;
	global $sfu_tb_userdata_version;
	global $sfu_tb_dbxqueue_version;
	require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

	//define database tables
	$table_name1 = $wpdb->prefix . "sfu_log";
	$installed_ver = get_option( "simple_file_upload_table_log_version" );
	if( $installed_ver != $sfu_tb_log_version ) {
		$sql = "CREATE TABLE " . $table_name1 . " ( 
			idlog mediumint(9) NOT NULL AUTO_INCREMENT,
			userid int NOT NULL,
			uploaduserid int NOT NULL,
			uploadtime bigint,
			sessionid VARCHAR(40),
			filepath TEXT NOT NULL,
			filehash VARCHAR(100) NOT NULL,
			filesize bigint NOT NULL,
			uploadid VARCHAR(20) NOT NULL,
			pageid mediumint(9),
			blogid mediumint(9),
			sid VARCHAR(10),
			date_from DATETIME,
			date_to DATETIME,
			action VARCHAR(20) NOT NULL,
			linkedto mediumint(9),
			filedata TEXT,
			PRIMARY KEY  (idlog),
			KEY uploadid (uploadid))
			DEFAULT CHARACTER SET = utf8
			DEFAULT COLLATE = utf8_general_ci;";
		dbDelta($sql);
		sfu_update_option("simple_file_upload_table_log_version", $sfu_tb_log_version);
	}

	$table_name2 = $wpdb->prefix . "sfu_userdata";
	$installed_ver = get_option( "simple_file_upload_table_userdata_version" );
	if( $installed_ver != $sfu_tb_userdata_version ) {
		$sql = "CREATE TABLE " . $table_name2 . " ( 
			iduserdata mediumint(9) NOT NULL AUTO_INCREMENT,
			uploadid VARCHAR(20) NOT NULL,
			property VARCHAR(100) NOT NULL,
			propkey mediumint(9) NOT NULL,
			propvalue TEXT,
			date_from DATETIME,
			date_to DATETIME,
			PRIMARY KEY  (iduserdata),
			KEY uploadid (uploadid))
			DEFAULT CHARACTER SET = utf8
			DEFAULT COLLATE = utf8_general_ci;";
		dbDelta($sql);
		sfu_update_option("simple_file_upload_table_userdata_version", $sfu_tb_userdata_version);
	}

	$table_name3 = $wpdb->prefix . "sfu_dbxqueue";
	$installed_ver = get_option( "simple_file_upload_table_dbxqueue_version" );
	if( $installed_ver != $sfu_tb_dbxqueue_version ) {
		$sql = "CREATE TABLE " . $table_name3 . " ( 
			iddbxqueue mediumint(9) NOT NULL AUTO_INCREMENT,
			fileid mediumint(9) NOT NULL,
			priority mediumint(9) NOT NULL,
			status mediumint(9) NOT NULL,
			jobid VARCHAR(10) NOT NULL,
			start_time bigint,
			PRIMARY KEY  (iddbxqueue))
			DEFAULT CHARACTER SET = utf8
			DEFAULT COLLATE = utf8_general_ci;";
		dbDelta($sql);
		sfu_update_option("simple_file_upload_table_dbxqueue_version", $sfu_tb_dbxqueue_version);
	}
	// initialize daily plugin events
	if ( !wp_next_scheduled('sfu_daily_scheduled_events') ) {
		wp_schedule_event(time(), 'daily', 'sfu_daily_scheduled_events');
	}
	//adjust user state handler to 'dboption' except if there are active hooks
	//that use session; adjustment will be done only once
	if ( SFU_VAR("SFU_US_HANDLER_CHANGED") == "false" ) {
		$envars = get_option("sfu_environment_variables", array());
		{
			$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
			if ( $plugin_options["userstatehandler"] != "dboption" ) sfu_update_setting("userstatehandler", "dboption");
			if ( SFU_VAR("SFU_US_DBOPTION_BASE") != "cookies" ) {
				$GLOBALS["SFU_GLOBALS"]["SFU_US_DBOPTION_BASE"][3] = "cookies";
				$envars["SFU_US_DBOPTION_BASE"] = "cookies";
			}
		}
		$GLOBALS["SFU_GLOBALS"]["SFU_US_HANDLER_CHANGED"][3] = "true";
		$envars["SFU_US_HANDLER_CHANGED"] = "true";
		sfu_update_option("sfu_environment_variables", $envars);				
	}
}

/**
 * Actions Before Uninstalling Plugin.
 *
 * This function performs actions before uninstalling the plugin.
 *
 * @since 4.4.0
 */
function simple_file_upload_uninstall() {
	wp_clear_scheduled_hook('sfu_daily_scheduled_events');
}

/**
 * Actions After Plugins are Loaded.
 *
 * This function performs actions after plugin are loaded. It updates the
 * database tables in necessary.
 *
 * @since 2.4.1
 */
function simple_file_upload_update_db_check() {
	global $sfu_tb_log_version;
	global $sfu_tb_userdata_version;
	global $sfu_tb_dbxqueue_version;
//	sfu_update_option("simple_file_upload_table_log_version", "0");
//	sfu_update_option("simple_file_upload_table_userdata_version", "0");
//	sfu_update_option("simple_file_upload_table_dbxqueue_version", "0");
	if ( get_option('simple_file_upload_table_log_version') != $sfu_tb_log_version || get_option('simple_file_upload_table_userdata_version') != $sfu_tb_userdata_version || get_option('simple_file_upload_table_dbxqueue_version') != $sfu_tb_dbxqueue_version ) {
		simple_file_upload_install_actions();
	}
}

/**
 * Process Dashboard Requests.
 *
 * This function processes Dashboard requests and shows main Dashboard pages of
 * the plugin in Settings.
 *
 * @since 2.1.2
 */
function simple_file_upload_manage_dashboard() {
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	// check nonce
	$nonce = ( isset($_REQUEST['c']) ? sanitize_text_field( wp_unslash ( $_REQUEST['c'] ) ) : null );
	$valid_nonce = ( $nonce !== null && wp_verify_nonce($nonce, 'sfu_admin_nonce') !== false );
	if ( $nonce !== null && !$valid_nonce ) exit(esc_html__('Not allowed!', 'simple-file-upload'));

	// read params from request only on valid nonce
	if ( $valid_nonce ) {
		$_POST = stripslashes_deep($_POST);
		$_GET = stripslashes_deep($_GET);
	}
	// Params are read and sanitized here using general Wordpress sanitization.
	// The plugin in several cases imposes additional stricter sanitization
	// later on.
	$action = ( $valid_nonce && !empty($_POST['action']) ? sanitize_key($_POST['action']) : ( $valid_nonce && !empty($_GET['action']) ? sanitize_key($_GET['action']) : '' ) );
	$dir = ( $valid_nonce && !empty($_POST['dir']) ? sanitize_text_field($_POST['dir']) : ( $valid_nonce && !empty($_GET['dir']) ? sanitize_text_field($_GET['dir']) : '') );
	$file = ( $valid_nonce && !empty($_POST['file']) ? sanitize_text_field($_POST['file']) : ( $valid_nonce && !empty($_GET['file']) ? sanitize_text_field($_GET['file']) : '' ) );
	$referer = ( $valid_nonce && !empty($_POST['referer']) ? sanitize_text_field($_POST['referer']) : ( $valid_nonce && !empty($_GET['referer']) ? sanitize_text_field($_GET['referer']) : '' ) );
	$data_enc = ( $valid_nonce && !empty($_POST['data']) ? sanitize_text_field($_POST['data']) : ( $valid_nonce && !empty($_GET['data']) ? sanitize_text_field($_GET['data']) : '' ) );
	$postid = ( $valid_nonce && !empty($_POST['postid']) ? sanitize_text_field($_POST['postid']) : ( $valid_nonce && !empty($_GET['postid']) ? sanitize_text_field($_GET['postid']) : '' ) );
	$nonce = ( $valid_nonce && !empty($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : ( $valid_nonce && !empty($_GET['nonce']) ? sanitize_text_field($_GET['nonce']) : '' ) );
	$tag = ( $valid_nonce && !empty($_POST['tag']) ? sanitize_text_field($_POST['tag']) : ( $valid_nonce && !empty($_GET['tag']) ? sanitize_text_field($_GET['tag']) : '' ) );
	$username = ( $valid_nonce && !empty($_POST['username']) ? sanitize_user($_POST['username']) : ( $valid_nonce && !empty($_GET['username']) ? sanitize_user($_GET['username']) : '' ) );
	$invoker = ( $valid_nonce && !empty($_POST['invoker']) ? sanitize_text_field($_POST['invoker']) : ( $valid_nonce && !empty($_GET['invoker']) ? sanitize_text_field($_GET['invoker']) : '' ) );
	$key = ( $valid_nonce && !empty($_POST['key']) ? sanitize_text_field($_POST['key']) : ( $valid_nonce && !empty($_GET['key']) ? sanitize_text_field($_GET['key']) : '' ) );
	$sort = ( $valid_nonce && !empty($_POST['sort']) ? sanitize_text_field($_POST['sort']) : ( $valid_nonce && !empty($_GET['sort']) ? sanitize_text_field($_GET['sort']) : '' ) );
	$page = ( $valid_nonce && !empty($_POST['pageid']) ? sanitize_text_field($_POST['pageid']) : ( $valid_nonce && !empty($_GET['pageid']) ? sanitize_text_field($_GET['pageid']) : 1 ) );
	$filter = ( $valid_nonce && isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : ( $valid_nonce && isset($_GET['filter']) ? sanitize_text_field($_GET['filter']) : 'all' ) );
	$echo_str = "";

	if ( $action == 'edit_settings' ) {
		sfu_update_settings();
		$echo_str = sfu_manage_settings();
	}
	elseif ( $action == 'shortcode_composer' ) {
		$echo_str = sfu_shortcode_composer();
	}
	elseif ( $action == 'file_browser' ) {
		$echo_str = sfu_browse_files($dir);
	}
	elseif ( $action == 'view_log' ) {
		$page = $tag;
		if ( $page == '' ) $page = 1;
		$page = (int)sfu_sanitize_int($page);
		$located_rec = $invoker;
		if ( $located_rec == '' ) $located_rec = -1;
		$located_rec = (int)sfu_sanitize_int($located_rec);
		$echo_str = sfu_view_log($page, false, $located_rec);
	}
	elseif ( $action == 'rename_file' && $file != "" ) {
		$echo_str = sfu_rename_file_prompt($file, 'file', false);
	}
	elseif ( $action == 'rename_dir' && $file != "" ) {
		$echo_str = sfu_rename_file_prompt($file, 'dir', false);
	}
	elseif ( $action == 'move_file' && $file != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		$echo_str = sfu_move_file_prompt($file, false);
	}
	elseif ( $action == 'renamefile' && $file != "" ) {
		if ( sfu_rename_file($file, 'file') ) $echo_str = sfu_browse_files($dir);
		else $echo_str = sfu_rename_file_prompt($file, 'file', true);
	}
	elseif ( $action == 'renamedir' && $file != "" ) {
		if ( sfu_rename_file($file, 'dir') ) $echo_str = sfu_browse_files($dir);
		else $echo_str = sfu_rename_file_prompt($file, 'dir', true);
	}
	elseif ( $action == 'movefile' && $file != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		if ( sfu_move_file($file) ) $echo_str = sfu_browse_files($dir);
		else $echo_str = sfu_move_file_prompt($file, true);
	}
	elseif ( $action == 'delete_file' && $file != "" && $referer != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		$echo_str = sfu_delete_file_prompt($file, 'file', $referer);
	}
	elseif ( $action == 'delete_dir' && $file != "" && $referer != "" ) {
		$echo_str = sfu_delete_file_prompt($file, 'dir', $referer);
	}
	elseif ( $action == 'deletefile' && $file != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		sfu_delete_file($file, 'file');
		$referer_url = sfu_flatten_path(sfu_get_filepath_from_safe(sfu_sanitize_code($referer)));
		if ( $referer_url === false ) $referer_url = "";
		$match = array();
		preg_match("/\&dir=(.*)/", $referer_url, $match);
		$dir = ( isset($match[1]) ? $match[1] : "" );
		$echo_str = sfu_browse_files($dir);	
	}
	elseif ( $action == 'deletedir' && $file != "" ) {
		sfu_delete_file($file, 'dir');
		$referer_url = sfu_flatten_path(sfu_get_filepath_from_safe(sfu_sanitize_code($referer)));
		if ( $referer_url === false ) $referer_url = "";
		$match = array();
		preg_match("/\&dir=(.*)/", $referer_url, $match);
		$dir = ( isset($match[1]) ? $match[1] : "" );
		$echo_str = sfu_browse_files($dir);	
	}
	elseif ( $action == 'create_dir' ) {
		$echo_str = sfu_create_dir_prompt($dir, false);
	}
	elseif ( $action == 'createdir' ) {
		if ( sfu_create_dir($dir) ) $echo_str = sfu_browse_files($dir);
		else $echo_str = sfu_create_dir_prompt($dir, true);
	}
	elseif ( $action == 'include_file' && $file != "" && $referer != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		$echo_str = sfu_include_file_prompt($file, $referer);
	}
	elseif ( $action == 'includefile' && $file != "" ) {
		if ( substr($file, 0, 5) == "list:" ) $file = explode(",", substr($file, 5));
		sfu_include_file($file);
		$referer_url = sfu_flatten_path(sfu_get_filepath_from_safe(sfu_sanitize_code($referer)));
		if ( $referer_url === false ) $referer_url = "";
		$match = array();
		preg_match("/\&dir=(.*)/", $referer_url, $match);
		$dir = ( isset($match[1]) ? $match[1] : "" );
		$echo_str = sfu_browse_files($dir);	
	}
	elseif ( $action == 'file_details' && $file != "" ) {
		$echo_str = sfu_file_details($file, false, $invoker);
	}
	elseif ( $action == 'edit_filedetails' && $file != "" ) {
		sfu_edit_filedetails($file);
		$echo_str = sfu_file_details($file, false, $invoker);
	}
	elseif ( $action == 'personal_data' && $plugin_options["personaldata"] == "1" ) {
		$echo_str = sfu_manage_personaldata_policies();
	}
	elseif ( $action == 'erase_userdata_ask' && $plugin_options["personaldata"] == "1" && $username != "" ) {
		$echo_str = sfu_erase_userdata_ask_prompt($username);
	}
	elseif ( $action == 'erase_userdata' && $plugin_options["personaldata"] == "1" && $username != "" ) {
		$ret = sfu_erase_userdata($username);
		if ( $ret <= -1 ) $echo_str = sfu_manage_personaldata_policies();
		else $echo_str = sfu_manage_personaldata_policies('Database cleaned. '.$ret.' items where affected.');
	}
	elseif ( $action == 'maintenance_actions' ) {
		$echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'sync_db' && $nonce != "" ) {
		$affected_items = sfu_sync_database_controller($nonce);
		if ( $affected_items > -1 ) $echo_str = sfu_maintenance_actions('Database updated. '.$affected_items.' items where affected.');
		else $echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'clean_log_ask' && $nonce != "" && $data_enc != "" ) {
		$echo_str = sfu_clean_log_prompt($nonce, $data_enc);
	}
	elseif ( $action == 'clean_log' ) {
		$ret = sfu_clean_log();
		if ( $ret["recs_count"] <= -1 && $ret["files_count"] ) $echo_str = sfu_maintenance_actions();
		else $echo_str = sfu_maintenance_actions('Database cleaned. '.$ret["recs_count"].' records and '.$ret["files_count"].' files where deleted.');
	}
	elseif ( $action == 'purge_data_ask' && $nonce != "" ) {
		$echo_str = sfu_purge_data_prompt($nonce);
	}
	elseif ( $action == 'purge_data' ) {
		$ret = sfu_purge_data();
		if ( !$ret ) $echo_str = sfu_maintenance_actions();
		else $echo_str = '<script type="text/javascript">window.location.replace("'.admin_url('plugins.php').'");</script>';
	}
	elseif ( $action == 'debuglogging_on' && $nonce != "" ) {
		sfu_toggle_debug_logging(true, $nonce);
		$echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'debuglogging_off' && $nonce != "" ) {
		sfu_toggle_debug_logging(false, $nonce);
		$echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'reset_debuglog' && $nonce != "" ) {
		sfu_reset_debuglog_data($nonce);
		$echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'reset_all_transfers' && $nonce != "" ) {
		if ( sfu_reset_all_transfers_controller($nonce) === true )
			$echo_str = sfu_maintenance_actions('All file transfers were successfully reset.');
		else $echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'clear_all_transfers' && $nonce != "" ) {
		if ( sfu_clear_all_transfers_controller($nonce) === true )
			$echo_str = sfu_maintenance_actions('All file transfers were successfully cleared.');
		else $echo_str = sfu_maintenance_actions();
	}
	elseif ( $action == 'plugin_settings' ) {
		$echo_str = sfu_manage_settings();	
	}
	elseif ( $action == 'plugin_notifications' ) {
		$sort = sfu_sanitize_xcode($sort);
		$page = sfu_sanitize_int($page);
		$filter = sfu_sanitize_jsonarray($filter);
		$echo_str = sfu_manage_notifications($sort, $page, false, $filter);
	}
	elseif ( $action == 'mark_notification_read' && $key != "" ) {
		$key = sfu_sanitize_int($key);
		$sort = sfu_sanitize_xcode($sort);
		$page = sfu_sanitize_int($page);
		$filter = sfu_sanitize_jsonarray($filter);
		sfu_mark_notifications(array( $key ), 'read');
		sfu_reset_unread_admin_notification_stats();
		$echo_str = sfu_manage_notifications($sort, $page, false, $filter);
	}
	elseif ( $action == 'mark_notification_unread' && $key != "" ) {
		$key = sfu_sanitize_int($key);
		$sort = sfu_sanitize_xcode($sort);
		$page = sfu_sanitize_int($page);
		$filter = sfu_sanitize_jsonarray($filter);
		sfu_mark_notifications(array( $key ), 'unread');
		sfu_reset_unread_admin_notification_stats();
		$echo_str = sfu_manage_notifications($sort, $page, false, $filter);
	}
	elseif ( $action == 'delete_notification' && $key != "" ) {
		$key = sfu_sanitize_int($key);
		$sort = sfu_sanitize_xcode($sort);
		$page = sfu_sanitize_int($page);
		$filter = sfu_sanitize_jsonarray($filter);
		sfu_delete_notifications(array( $key ));
		sfu_reset_unread_admin_notification_stats();
		$echo_str = sfu_manage_notifications($sort, $page, false, $filter);
	}
	elseif ( ( $action == 'mark_notifications_read' || $action == 'mark_notifications_unread' || $action == 'delete_notifications' ) && $key != "" && $nonce != "" ) {
		$keys_raw = explode(",", substr($key, 5));
		$keys = array();
		foreach ( $keys_raw as $ikey ) {
			$k = sfu_sanitize_int($ikey);
			if ( $k === $ikey ) array_push($keys, $k);
		}
		if ( count($keys) > 0 ) {
			if ( $action == 'mark_notifications_read' ) sfu_mark_notifications($keys, 'read');
			elseif ( $action == 'mark_notifications_unread' ) sfu_mark_notifications($keys, 'unread');
			else sfu_delete_notifications($keys);
		}
		$referer_url = sfu_flatten_path(sfu_get_filepath_from_safe(sfu_sanitize_code($referer)));
		if ( $referer_url === false ) $referer_url = "";
		$match = array();
		preg_match("/\&sort=([^&]*)&pageid=([^&]*)&filter=(.*)/", $referer_url, $match);
		$sort = ( isset($match[1]) ? $match[1] : "" );
		$page = ( isset($match[2]) ? $match[2] : 1 );
		$filter = ( isset($match[3]) ? $match[3] : "all" );
		sfu_reset_unread_admin_notification_stats();
		$echo_str = sfu_manage_notifications($sort, $page, false, $filter);
	}
	elseif ( $action == 'add_shortcode' && $postid != "" && $nonce != "" && $tag != "" ) {
		$tag = sfu_sanitize_tag($tag);
		if ( sfu_sanitize_code(SFU_USVAR('sfu_add_shortcode_ticket_for_'.$tag)) != $nonce )
			$echo_str = sfu_manage_mainmenu();
		elseif ( sfu_add_shortcode($postid, $tag) ) $echo_str = sfu_manage_mainmenu();
		else $echo_str = sfu_manage_mainmenu(SFU_DASHBOARD_ADD_SHORTCODE_REJECTED);
		SFU_USVAR_store('sfu_add_shortcode_ticket', 'noticket');
	}
	elseif ( $action == 'edit_shortcode' && $data_enc != "" && $tag != "" ) {
		$tag = sfu_sanitize_tag($tag);
		$data = sfu_decode_array_from_string(sfu_get_shortcode_data_from_safe($data_enc));
		if ( $data['post_id'] == "" || $referer == 'guteditor' || sfu_check_edit_shortcode($data) ) sfu_shortcode_composer($data, $tag, $referer);
		else $echo_str = sfu_manage_mainmenu(SFU_DASHBOARD_EDIT_SHORTCODE_REJECTED);
	}
	elseif ( $action == 'delete_shortcode' && $data_enc != "" ) {
		$data = sfu_decode_array_from_string(sfu_get_shortcode_data_from_safe($data_enc));
		if ( sfu_check_edit_shortcode($data) ) $echo_str = sfu_delete_shortcode_prompt($data_enc);
		else $echo_str = sfu_manage_mainmenu(SFU_DASHBOARD_DELETE_SHORTCODE_REJECTED);
	}
	elseif ( $action == 'deleteshortcode' && $data_enc != "" ) {
		$data = sfu_decode_array_from_string(sfu_get_shortcode_data_from_safe($data_enc));
		if ( sfu_check_edit_shortcode($data) ) {
			if ( sfu_delete_shortcode($data) ) sfu_clear_shortcode_data_from_safe($data_enc);
			$echo_str = sfu_manage_mainmenu();
		}
		else $echo_str = sfu_manage_mainmenu(SFU_DASHBOARD_DELETE_SHORTCODE_REJECTED);
	}
	elseif ( $action == 'add_policy' ) {
		$echo_str = sfu_edit_pd_policy();
	}
	else {
		/**
		 * Let Extensions Process Dashboard Requests.
		 *
		 * This filter allows extensions to do their own processing of
		 * Dashboard requests for showing Dashboard pages of the plugin.
		 *
		 * @since 4.1.0
		 *
		 * @param string $echo_str The HTML output of the plugin's Dashboard
		 *        page.
		 * @param bool $valid_nonce True if the request passed a valid nonce.
		 * @param string $action The 'action' parameter passed in the
		 *        Dashboard request.
		 */
		$echo_str = apply_filters("_sfu_dashboard_actions", "", $valid_nonce, $action);
		if ( $echo_str == "" )
			$echo_str = sfu_manage_mainmenu();
	}

	echo $echo_str;
}

/**
 * Process Dashboard Requests for Non-Admin Users.
 *
 * This function processes Dashboard requests and shows the shortcode composer
 * to users that are not admins but who can edit posts or pages.
 *
 * @since 4.11.0
 */
function simple_file_upload_manage_dashboard_editor() {
	// check nonce
	$nonce = ( isset($_REQUEST['c']) ? sanitize_text_field( wp_unslash ( $_REQUEST['c'] ) ) : null );
	$valid_nonce = ( $nonce !== null && wp_verify_nonce($nonce, 'sfu_admin_nonce') !== false );
	if ( $nonce !== null && !$valid_nonce ) exit(esc_html__('Not allowed!', 'simple-file-upload'));

	// read params from request only on valid nonce
	if ( $valid_nonce ) {
		$_POST = stripslashes_deep($_POST);
		$_GET = stripslashes_deep($_GET);
	}
	// Params are read and sanitized here using general Wordpress sanitization.
	// The plugin in several cases imposes additional stricter sanitization
	// later on.
	$action = ( $valid_nonce && !empty($_POST['action']) ? sanitize_key($_POST['action']) : ( $valid_nonce && !empty($_GET['action']) ? sanitize_key($_GET['action']) : '' ) );
	$referer = ( $valid_nonce && !empty($_POST['referer']) ? sanitize_text_field($_POST['referer']) : ( $valid_nonce && !empty($_GET['referer']) ? sanitize_text_field($_GET['referer']) : '' ) );
	$data_enc = ( $valid_nonce && !empty($_POST['data']) ? sanitize_text_field($_POST['data']) : ( $valid_nonce && !empty($_GET['data']) ? sanitize_text_field($_GET['data']) : '' ) );
	$tag = ( $valid_nonce && !empty($_POST['tag']) ? sanitize_text_field($_POST['tag']) : ( $valid_nonce && !empty($_GET['tag']) ? sanitize_text_field($_GET['tag']) : '' ) );
	$echo_str = "";

	if ( $action == 'edit_shortcode' && $data_enc != "" && $tag != "" ) {
		$tag = sfu_sanitize_tag($tag);
		$data = sfu_decode_array_from_string(sfu_get_shortcode_data_from_safe($data_enc));
		if ( $data['post_id'] == "" || $referer == 'guteditor' || sfu_check_edit_shortcode($data) ) sfu_shortcode_composer($data, $tag, $referer);
		else $echo_str = sfu_manage_mainmenu(SFU_DASHBOARD_EDIT_SHORTCODE_REJECTED);
	}
	else {
			$echo_str = sfu_manage_mainmenu_editor();
	}

	echo $echo_str;
}

/**
 * Display the Main Dashboard Page.
 *
 * This function displays the Main Dashboard page of the plugin.
 *
 * @since 2.5.2
 *
 * @param string $message Optional. A message to display on top when showing
 *        Main page of the plugin in Dashboard.
 *
 * @return string The HTML output of the plugin's Main Dashboard page.
 */
function sfu_manage_mainmenu($message = '') {
	if ( !current_user_can( 'manage_options' ) ) return;
	
	//get php version
	$php_version = preg_replace("/-.*/", "", phpversion());

	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	
	$echo_str = '<div class="wrap sfumain">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t");
	if ( $message != '' ) {
		$echo_str .= "\n\t".'<div class="updated">';
		$echo_str .= "\n\t\t".'<p>'.esc_html($message).'</p>';
		$echo_str .= "\n\t".'</div>';
	}
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= sfu_generate_dashboard_menu("\n\t\t", "Main");
	$echo_str .= "\n\t\t".'<h3 style="margin-bottom: 10px;">'.esc_html__('Status', 'simple-file-upload');
	if ( $plugin_options["altserver"] == "1" && substr(trim(SFU_VAR("SFU_ALT_EXAMPLE_SERVER")), 0, 5) == "http:" ) {
		$echo_str .= '<div style="display: inline-block; margin-left:20px;" title="'.esc_html(SFU_WARNING_ALT_EXAMPLE_SERVER_ACTIVATED).'"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 200 800" version="1.1" style="background:darkorange; border-radius:13px; padding:2px; vertical-align:middle; border: 1px solid silver;"><path d="M 110,567 L 90,567 L 42,132 C 40,114 40,100 40,90 C 40,70 45,49 56,35 C 70,22 83,15 100,15 C 117,15 130,22 144,35 C 155,49 160,70 160,90 C 160,100 160,114 158,132 z M 100,640 A 60,60 0 1,1 100,760 A 60,60 0 1,1 100,640 z"/></svg></div>';
	}
	$echo_str .= '</h3>';
	$echo_str .= "\n\t\t".'<table class="form-table">';
	$echo_str .= "\n\t\t\t".'<tbody>';
	//plugin edition
	$edition = 'Free';
	$edition_props = array(
		'title' => $edition,
		'remarks' => ''
	);
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('Edition', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td class="sfu-td-align-top" style="width:100px; vertical-align:top;">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">'.esc_html($edition_props['title']).'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t\t".'<div style="display:inline-block; background-color:bisque; padding:0 0 0 4px; border-left:3px solid lightcoral;">';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<label style="cursor:default;">'.sfu_esc_html_a(__('Consider :upgrading: to the Professional Version.', 'simple-file-upload'), SFU_PRO_VERSION_URL).'</label>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<button class="button sfu-versioncompare-btn" onclick="if (!this.classList.contains(\'sfu-open\')) {this.innerText = this.getAttribute(\'data-title-open\'); this.classList.add(\'sfu-open\'); document.getElementById(\'sfu_version_comparison\').style.display = \'inline-block\';} else {this.innerText = this.getAttribute(\'data-title-closed\');  this.classList.remove(\'sfu-open\'); document.getElementById(\'sfu_version_comparison\').style.display = \'none\';}" style="vertical-align: middle;" data-title-open="'.esc_html__('Close', 'simple-file-upload').'" data-title-closed="'.esc_html__('See why', 'simple-file-upload').'">'.esc_html__('See why', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t".'<br /><div id="sfu_version_comparison" style="display:none; background-color:lightyellow; border:1px solid yellow; margin:10px 0; padding:10px;">';
	$version_comparison_data = array(
		"File upload form in posts and pages" => "sfu-free sfu-pro",
		"Material UI Theme" => "sfu-free sfu-pro sfu-new",
		"File upload widget" => "sfu-free sfu-pro",
		"Webcam capture" => "sfu-free sfu-pro",
		"Visual editor for easy configuration" => "sfu-free sfu-pro",
		"Dedicated Gutenberg blocks" => "sfu-pro",
		"Responsive behavior" => "sfu-free sfu-pro",
		"Additional form fields" => "sfu-free sfu-pro",
		"Email notifications and redirections" => "sfu-free sfu-pro",
		"Facebook Messenger notifications" => "sfu-pro",
		"Filter files by size, extension, user role" => "sfu-free sfu-pro",
		"Upload files of unlimited size" => "sfu-pro",
		"Google reCaptcha security" => "sfu-pro",
		"Dropbox uploads" => "sfu-pro",
		"Google Drive uploads" => "sfu-pro",
		"Microsoft OneDrive uploads" => "sfu-pro",
		"Amazon S3 Uploads" => "sfu-pro",
		"Upload many files at once" => "sfu-pro",
		"Directory uploads" => "sfu-pro",
		"Progress bars per file" => "sfu-pro",
		"Drag and drop of files" => "sfu-pro",
		"Filter files by user" => "sfu-pro",
		"More than one instances allowed in the same post/page" => "sfu-free sfu-pro",
		"Integration with other plugins and Wordpress features" => "sfu-free sfu-pro",
		"Uploaded files can be added in NextGEN galleries" => "sfu-pro",
		"Advanced customization through filters and actions" => "sfu-free sfu-pro",
		"File browser and activity logging in Dashboard (for admins)" => "sfu-free sfu-pro",
		"Notifications in Dashboard (for admins)" => "sfu-free sfu-pro",
		"Uploaded files list viewer in Dashboard for logged users" => "sfu-pro",
		"Uploaded files list viewer in pages and posts for all users" => "sfu-pro",
		"Remote files manager" => "sfu-pro",
		"Css editor in shortcode composer for better styling" => "sfu-pro",
		"Code hooks for implementing filters and actions" => "sfu-pro",
		"Thumbnails" => "sfu-pro"
	);
	$echo_str .= "\n\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-tb">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-tr sfu-head">';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-th sfu-col-1"><span>'.esc_html__('Feature', 'simple-file-upload').'</span></div>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-th sfu-col-2"><span>'.esc_html__('Free', 'simple-file-upload').'</span></div>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-th sfu-col-3"><span>'.esc_html__('Pro', 'simple-file-upload').'</span></div>';
	$echo_str .= "\n\t\t\t\t\t\t\t\t".'</div>';
	foreach ( $version_comparison_data as $title => $cls ) {
		$echo_str .= "\n\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-tr sfu-body '.$cls.'">';
		$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-td sfu-col-1"><span class="sfu-versioncompare-title">'.esc_html($title).'</span></div>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-td sfu-col-2"><span class="sfu-versioncompare-free"></span></div>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t\t".'<div class="sfu-versioncompare-td sfu-col-3"><span class="sfu-versioncompare-pro"></span></div>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t".'</div>';
	}
	$echo_str .= "\n\t\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t\t\t".'<a class="button-primary" href="'.esc_url(SFU_PRO_VERSION_URL).'">'.esc_html__('Go for the PRO version', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	//plugin version
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('Version', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td style="width:100px;">';
	$cur_version = sfu_get_plugin_version();
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">'.$cur_version.'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$lat_version = sfu_get_latest_version();
	$ret = sfu_compare_versions($cur_version, $lat_version);
	if ( $lat_version == "" && SFU_VAR("SFU_DISABLE_VERSION_CHECK") != "true" ) {
		$echo_str .= "\n\t\t\t\t\t\t".'<div style="display:inline-block; background-color:transparent; padding:0 0 0 4px; color:red;">';
		$echo_str .= "\n\t\t\t\t\t\t\t".'<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 200 800" version="1.1" style="background:transparent; border-radius:13px; padding:2px; vertical-align:middle; border: 2px solid red; fill:red;"><path d="M 110,567 L 90,567 L 42,132 C 40,114 40,100 40,90 C 40,70 45,49 56,35 C 70,22 83,15 100,15 C 117,15 130,22 144,35 C 155,49 160,70 160,90 C 160,100 160,114 158,132 z M 100,640 A 60,60 0 1,1 100,760 A 60,60 0 1,1 100,640 z"/></svg>';
		$warning_text = sfu_esc_html_a(SFU_WARNING_EXAMPLE_SERVER_UNREACHABLE, SFU_EXAMPLE_SERVER_UNREACHABLE_ARTICLE, true, __('Example Services Server Unreachable Error of SFU Plugin', 'simple-file-upload'));
		$echo_str .= "\n\t\t\t\t\t\t\t".'<label style="cursor:default;">'.$warning_text.'</label>';
		$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	}
	elseif ( $ret['status'] && $ret['result'] == 'lower' ) {
		$echo_str .= "\n\t\t\t\t\t\t".'<div style="display:inline-block; background-color:bisque; padding:0 0 0 4px; border-left:3px solid lightcoral;">';
		$echo_str .= "\n\t\t\t\t\t\t\t".'<label style="cursor:default;">'.sprintf(esc_html__('Version %s of the plugin is available. Go to Plugins page of your Dashboard to update to the latest version.', 'simple-file-upload'), '<strong>'.$lat_version.'</strong>').'</label>';
		if ( $ret['custom'] ) $echo_str .= '<label style="cursor:default; color: purple;"> <em>'.esc_html__('Please note that you are using a custom version of the plugin. If you upgrade to the newest version, custom changes will be lost.', 'simple-file-upload').'</em></label>';
		$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	}
	elseif ( $ret['status'] && $ret['result'] == 'equal' ) {
		$echo_str .= "\n\t\t\t\t\t\t".'<div style="display:inline-block; background-color:rgb(220,255,220); padding:0 0 0 4px; border-left:3px solid limegreen;">';
		$echo_str .= "\n\t\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('You have the latest version.', 'simple-file-upload').'</label>';
		if ( $ret['custom'] ) $echo_str .= '<label style="cursor:default; color: purple;"> <em>'.esc_html__('(Please note that your version is custom)', 'simple-file-upload').'</em></label>';
		$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	}
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	//server environment
	$php_env = sfu_get_server_environment();
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('Server Environment', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td style="width:100px;">';
	if ( $php_env == '64bit' ) $echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">64bit</label></td><td><label style="font-weight:normal; font-style:italic; cursor:default;">'.esc_html__('(Your server supports files up to 1 Exabyte, practically unlimited)', 'simple-file-upload').'</label>';
	if ( $php_env == '32bit' ) $echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">32bit</label></td><td><label style="font-weight:normal; font-style:italic; cursor:default;">'.esc_html__('(Your server does not support files larger than 2GB)', 'simple-file-upload').'</label>';
	if ( $php_env == '' ) $echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">'.esc_html__('Unknown', 'simple-file-upload').'</label></td><td><label style="font-weight:normal; font-style:italic; cursor:default;">'.esc_html__('(The maximum file size supported by the server cannot be determined)', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('PHP Version', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td style="width:100px;">';
	$cur_version = sfu_get_plugin_version();
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">'.$php_version.'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t\t".'<td>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('Home Domain', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td colspan="2" style="width:100px;">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="font-weight:bold; cursor:default;">'.sfu_home_domain().'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="row">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label style="cursor:default;">'.esc_html__('Release Notes', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<td class="sfu-td-align-top" colspan="2" style="width:100px;">';
	$rel_path = ABSSFUPLUGIN_DIR.'release_notes.txt';
	$rel_notes = '';
	if ( sfu_file_exists($rel_path, "sfu_manage_mainmenu") ) $rel_notes = file_get_contents($rel_path);
	$echo_str .= "\n\t\t\t\t\t\t".'<div style="text-align:justify;">'.$rel_notes.'</div>';
	$echo_str .= "\n\t\t\t\t\t".'</td>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';

	$echo_str .= sfu_manage_instances();

	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n".'</div>';
	
	return $echo_str;
}

/**
 * Default Dashboard Page for Non-Admin Users.
 *
 * This function displays the plugin's default Dashboard page for non-admin
 * users who can edit pages or posts.
 *
 * @since 4.11.0
 *
 * @param string $message Optional. A message to display on top when showing
 *        the default Dashboard page of the plugin for non-admin users.
 *
 * @return string The HTML output of the plugin's default Dashboard page.
 */
function sfu_manage_mainmenu_editor($message = '') {
	if ( !current_user_can( 'edit_pages' ) && !current_user_can( 'edit_posts' ) ) return;
	
	$echo_str = '<div class="wrap sfumain">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t", false);
	if ( $message != '' ) {
		$echo_str .= "\n\t".'<div class="updated">';
		$echo_str .= "\n\t\t".'<p>'.$message.'</p>';
		$echo_str .= "\n\t".'</div>';
	}
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<h3 style="margin-bottom: 10px;">'.esc_html__('This menu item exists to show the plugin\'s shortcode composer when editing pages or posts.', 'simple-file-upload').'</h3>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n".'</div>';
	
	return $echo_str;
}

/**
 * Main Dashboard Page Tabs.
 *
 * This function generates the tabs of the plugin's main area in Dashboard.
 *
 * @since 3.6.0
 *
 * @redeclarable
 *
 * @param string $dlp Identation string before the beginning of each HTML line.
 * @param string $active The name of the tab that it is active.
 *
 * @return string The HTML output of the tabs.
 */
function sfu_generate_dashboard_menu($dlp, $active) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$siteurl = site_url();
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	
	/**
	 * Generate a Tab.
	 *
	 * This function generates a tab of the plugin's main area in Dashboard.
	 *
	 * @param string $id The unique identifier of the tab.
	 * @param string $tab The tab text.
	 * @param string $action Optional. The tab action.
	 * @param string $title Optional. The tab hint.
	 * @param string $html Optional. The tab HTML code taht will replace the tab
	 *        text.
	 * @param string $custom_class Optional. The tab class.
	 *
	 * @return string The HTML code of the tab.
	 */
	$tabline = function($id, $tab, $action = null, $title = null, $html = null, $custom_class = null) use($dlp, $active, $siteurl, $admin_nonce) {
		return $dlp."\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload'.( $action === null ? '' : '&amp;action='.$action )).'&amp;c='.$admin_nonce.'" class="nav-tab'.( $active == $id ? ' nav-tab-active' : '' ).( $custom_class === null ? '' : ' '.$custom_class ).'" title="'.( $title === null ? esc_html($tab) : esc_html($title) ).'">'.( $html === null ? esc_html($tab) : $html ).'</a>';
	};
	
	$tabs = array();
	$echo_str = $dlp.'<h2 class="nav-tab-wrapper sfu-nav-tab-wrapper" style="margin-bottom:40px;">';
	$tabs["Main"] = $tabline('Main', __('Main', 'simple-file-upload'));
	$tabs["Settings"] = $tabline("Settings", __('Settings', 'simple-file-upload'), "plugin_settings");
	
	$unread_admin_notification_stats = sfu_get_unread_admin_notification_stats();
	$notf_count = $unread_admin_notification_stats['all'];
	$mark = 'info';
	if ( $unread_admin_notification_stats['error'] > 0 ) $mark = 'error';
	elseif ( $unread_admin_notification_stats['warning'] > 0 ) $mark = 'warning';
	if ( $unread_admin_notification_stats['all'] > 99 ) $notf_count = "99+";
	$hint = sprintf(_n('You have %s unread notification', 'You have %s unread notifications', $unread_admin_notification_stats['all'], 'simple-file-upload'), $unread_admin_notification_stats['all']);
	$notf_title = esc_html__('Notifications', 'simple-file-upload').' <span class="with-count with-count-'.$mark.' count-'.$unread_admin_notification_stats['all'].'" title="'.esc_html($hint).'"><span class="item-count">'.$notf_count.'</span></span>';
	
	$tabs["Notifications"] = $tabline("Notifications", __('Notifications', 'simple-file-upload'), "plugin_notifications", null, $notf_title);
	$tabs["File Browser"] = $tabline("File Browser", __('File Browser', 'simple-file-upload'), "file_browser", __('File browser', 'simple-file-upload'));
	$tabs["View Log"] = $tabline("View Log", __('View Log', 'simple-file-upload'), "view_log", __('View log', 'simple-file-upload'));
	if ( $plugin_options["personaldata"] == "1" )
		$tabs["Personal Data"] = $tabline("Personal Data", __('Personal Data', 'simple-file-upload'), "personal_data", __('Personal data', 'simple-file-upload'));
	
	$tabs["Maintenance Actions"] = $tabline("Maintenance Actions", __('Maintenance Actions', 'simple-file-upload'), "maintenance_actions", __('Maintenance actions', 'simple-file-upload'));

	$echo_str .= implode("", $tabs);
	$echo_str .= $dlp.'</h2>';
	
	return $echo_str;
}

/**
 * Main Dashboard Page Title.
 *
 * This function generates the title of the plugin's main area in Dashboard.
 *
 * @since 4.20.0
 *
 * @redeclarable
 *
 * @param string $dlp Identation string before the beginning of each HTML line.
 *
 * @return string The HTML output of the title.
 */
function sfu_generate_dashboard_menu_title($dlp, $include_info = true) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$siteurl = site_url();
	
	$debugmode_html = '';
	$mark_html = '';
	
	if ( $include_info ) {
		// check if debug mode is on; in this case we show an icon in menu title
		$maintenance_options = get_option( "sfu_maintenance_options", array() );
		$debug_logging = ( isset($maintenance_options["debug_logging"]) ? $maintenance_options["debug_logging"] === true : false );
		if ( $debug_logging ) {
			$debugmode_html = '
				<div class="sfu-debuglog-mark" title="'.esc_html__('Debug Logging is ON', 'simple-file-upload').'">
					<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24">
						<path d="M5 16c0 3.87 3.13 7 7 7s7-3.13 7-7v-4H5v4zM16.12 4.37l2.1-2.1-.82-.83-2.3 2.31C14.16 3.28 13.12 3 12 3s-2.16.28-3.09.75L6.6 1.44l-.82.83 2.1 2.1C6.14 5.64 5 7.68 5 10v1h14v-1c0-2.32-1.14-4.36-2.88-5.63zM9 9c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm6 0c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1z"></path>
					</svg>
				</div>
			';
		}
		
		// check if there are unread notifications
		$mark = '';
		$title = '';
		$unread_admin_notification_stats = sfu_get_unread_admin_notification_stats();
		if ( $unread_admin_notification_stats['single'] != null ) {
			$mark = $unread_admin_notification_stats['single']['category'];
			$description = $unread_admin_notification_stats['single']['brief'];
			if ( $description == '' ) $description = $unread_admin_notification_stats['single']['content'];
			$title = $description . ' '.__('Click to review it.', 'simple-file-upload');
		}
		else {
			if ( $unread_admin_notification_stats['error'] > 0 ) $mark = __('error', 'simple-file-upload');
			elseif ( $unread_admin_notification_stats['warning'] > 0 ) $mark = __('warning', 'simple-file-upload');
			$title = sprintf(__('You have unread %s notifications. Click to review them.', 'simple-file-upload'), $mark);
		}
		if ( $mark != '' ) {
			$notfs_page = $siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=plugin_notifications&c='.wp_create_nonce('sfu_admin_nonce');
			$mark_html = '
				<a class="sfu-mark-link" href="'.esc_url($notfs_page).'">
					<span class="sfu-mark sfu-mark-'.$mark.' dashicons dashicons-warning" title="'.esc_html($title).'"></span>
				</a>
			';
		}
	}
	
	return $dlp.'
		<h2 class="sfu-dashmenu-title-container">
			<div class="sfu-inner">
				<span class="sfu-title">'.esc_html__('Simple Upload Control Panel', 'simple-file-upload').'</span>
				'.$debugmode_html.$mark_html.'
			</div>
		</h2>
	';
}

/**
 * Generate List of Posts in Tree Order.
 *
 * This function converts a flat array of posts into a tree structure, where an
 * individual item of the returned array may contain a nested array of children.
 * Items of the same parent and level are sorted by post status (publish,
 * private, draft) and then by title.
 *
 * @since 2.7.6
 *
 * @param array $posts The initial flat array of posts.
 *
 * @return array The returned list of posts in tree order.
 */
function sfu_construct_post_list($posts) {
	$ids = array();
	$list = array();
	$id_keys = array();
	//construct item indices
	foreach ( $posts as $key => $post ) {
		if ( !array_key_exists($post->post_type, $ids) ) {
			$ids[$post->post_type] = array();
			$list[$post->post_type] = array();
		}
		array_push($ids[$post->post_type], $post->ID);
		$id_keys[$post->ID] = $key;
	}
	//create post list in tree order; items are sorted by post status (publish,
	//private, draft) and then by title
	$i = 0;
	while ( $i < count($posts) ) {
		$post = $posts[$i];
		//find topmost element in family tree
		$tree = array( $post->ID );
		$topmost = $post;
		$par_id = $topmost->post_parent;
		while ( in_array($par_id, $ids[$post->post_type]) ) {
			$topmost = $posts[$id_keys[$par_id]];
			array_splice($tree, 0, 0, $par_id);
			$par_id = $topmost->post_parent;
		}
		//find which needs to be processed
		$level = 0;
		$host = &$list[$post->post_type];
		foreach ( $tree as $process_id ) {
			$found_key = -1;
			foreach ( $host as $key => $item )
				if ( $item['id'] == $process_id ) {
					$found_key = $key;
					break;
				}
			if ( $found_key == -1 ) break;
			$level++;
			$host = &$host[$found_key]['children'];
		}
		if ( $found_key == -1 ) {
			$processed = $posts[$id_keys[$process_id]];
			//add the processed item in the right position in children's list
			$pos = 0;
			$status = ( $processed->post_status == 'publish' ? 0 : ( $processed->post_status == 'private' ? 1 : 2 ) );
			foreach ($host as $item) {
				if ( $status < $item['status'] ) break;
				if ( $status == $item['status'] && strcmp($processed->post_title, $item['title']) < 0 ) break;
				$pos++;
			}
			$new_item = array(
				'id'		=> $process_id,
				'title' 	=> $processed->post_title,
				'status' 	=> $status,
				'level' 	=> $level,
				'children' 	=> array()
			);
			array_splice($host, $pos, 0, array($new_item));
		}
		//advance index if we have finished processing all the tree
		if ( $process_id == $post->ID ) $i++;
	}
	return $list;
}

/**
 * Flatten Tree List of Posts.
 *
 * This function converts a list that contains posts in tree order into a flat
 * list (array) of posts.
 *
 * @since 2.7.6
 *
 * @param array $list The initial tree list of posts.
 *
 * @return array The returned flat list of posts.
 */
function sfu_flatten_post_list($list) {
	$flat = array();
	if ( !is_array($list) ) return $flat;
	foreach( $list as $item ) {
		$flat_item = array(
			'id'		=> $item['id'],
			'title'		=> $item['title'],
			'status'	=> $item['status'],
			'level'		=> $item['level']
		);
		array_push($flat, $flat_item);
		$flat = array_merge($flat, sfu_flatten_post_list($item['children']));
	}
	return $flat;
}

/**
 * Generate List of Instances of All Plugin' Shortcodes.
 *
 * This function generates a tabular list of all instances of all plugin's
 * shortcodes.
 *
 * @since 2.5.2
 *
 * @return string The HTML code of the list of instances of all the shortcodes.
 */
function sfu_manage_instances() {
	$echo_str = sfu_manage_instances_of_shortcode('simple_file_upload', __('Uploader Instances', 'simple-file-upload'), 'uploader', 1);
	
	return $echo_str;
}

/**
 * Generate List of Instances of A Plugin' Shortcode.
 *
 * This function generates a tabular list of all instances of a plugin's
 * shortcode.
 *
 * @since 3.1.0
 *
 * @param string $tag The shortcode tag.
 * @param string $title The title of the list
 * @param string $slug A slug of the shortcode.
 * @param integer $inc The increment number of this list of instances.
 *
 * @return string The HTML code of the list of instances of the shortcode.
 */
function sfu_manage_instances_of_shortcode($tag, $title, $slug, $inc) {
	global $wp_registered_widgets, $wp_registered_sidebars;
	
	$siteurl = site_url();
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	$args = array( 'post_type' => array( "post", "page" ), 'post_status' => "publish,private,draft", 'posts_per_page' => -1 );
	/**
	 * Filter Arguments for Getting List of Posts.
	 *
	 * This filter allows to customize the arguments passed to get_posts()
	 * function to get a list of posts. By default the plugin will get a list of
	 * all posts and pages. If the website contains too many posts this
	 * operation may take time and delay loading of the page. So this filter can
	 * be used to optimize this operation.
	 *
	 * @since 4.0.0
	 *
	 * @param array $args Arguments to retrieve posts.
	 * @param string $operation A parameter designating in which operation this
	 *        filter is used.
	 */
	$args = apply_filters("_sfu_get_posts", $args, "manage_instances");
	$posts = get_posts($args);
	// sanitize posts (post titles) to avoid XSS attacks through the title
	sfu_sanitize_posts($posts);
	$sfu_shortcodes = array();
	//get shortcode instances from page/posts 
	foreach ( $posts as $post ) {
		$ret = sfu_get_content_shortcodes($post, $tag);
		if ( $ret !== false ) $sfu_shortcodes = array_merge($sfu_shortcodes, $ret);
	}
	//get shortcode instances from sidebars
	$data = array();
	$widget_base = $tag.'_widget';
	if ( is_array($wp_registered_widgets) ) {
		foreach ( $wp_registered_widgets as $id => $widget ) {
			if ( substr($id, 0, strlen($widget_base)) == $widget_base ) {
				$widget_obj = ( isset($widget['callback']) ? ( isset($widget['callback'][0]) ? ( $widget['callback'][0] instanceof WP_Widget ? $widget['callback'][0] : false ) : false ) : false );
				$widget_sidebar = is_active_widget(false, $id, $widget_base);
				if ( $widget_obj !== false && $widget_sidebar !== false ) {
					if ( isset($wp_registered_sidebars[$widget_sidebar]) && isset($wp_registered_sidebars[$widget_sidebar]['name']) ) $widget_sidebar = $wp_registered_sidebars[$widget_sidebar]['name'];
					$data['post_id'] = "";
					$data['post_hash'] = "";
					$data['shortcode'] = $widget_obj->shortcode();
					$data['position'] = 0;
					$data['widgetid'] = $id;
					$data['sidebar'] = $widget_sidebar;
					array_push($sfu_shortcodes, $data);
				}
			}
		}
	}

	$list = sfu_construct_post_list($posts);
	$pagelist = ( isset($list["page"]) ? sfu_flatten_post_list($list["page"]) : array() );
	$postlist = ( isset($list["post"]) ? sfu_flatten_post_list($list["post"]) : array() );

	$echo_str = "\n\t\t".'<h3 style="margin-bottom: 10px; margin-top: 40px;">'.esc_html($title).'</h3>';
	$onchange_js = 'document.getElementById(\'sfu_add_plugin_ok_'.$inc.'\').disabled = !((document.getElementById(\'sfu_page_type_'.$inc.'\').value == \'page\' && document.getElementById(\'sfu_page_list_'.$inc.'\').value != \'\') || (document.getElementById(\'sfu_page_type_'.$inc.'\').value == \'post\' && document.getElementById(\'sfu_post_list_'.$inc.'\').value != \'\'));';
	$no_shortcodes = ( count($sfu_shortcodes) == 0 );
	$echo_str .= "\n\t\t".'<div id="sfu_add_plugin_button_'.$inc.'" style="'. ( !$no_shortcodes ? '' : 'color:blue; font-weight:bold; font-size:larger;' ).'margin-bottom: 20px; margin-top: 10px;">';
	$addbutton_pre = ( !$no_shortcodes ? '' : '<label>'.esc_html__('Press', 'simple-file-upload').' </label>');
	$addbutton_post = ( !$no_shortcodes ? '' : '<label> '.esc_html(sprintf(__('to get started and add the %s in a page', 'simple-file-upload'), $slug)).'</label>');
	$echo_str .= "\n\t\t\t".$addbutton_pre.'<button onclick="document.getElementById(\'sfu_add_plugin_button_'.$inc.'\').style.display = \'none\'; document.getElementById(\'sfu_add_plugin_'.$inc.'\').style.display = \'inline-block\'; '.$onchange_js.'">'.( !$no_shortcodes ? esc_html__('Add Plugin Instance', 'simple-file-upload') : esc_html__('here', 'simple-file-upload') ).'</button>'.$addbutton_post;
	$echo_str .= "\n\t\t".'</div>';
	$echo_str .= "\n\t\t".'<div id="sfu_add_plugin_'.$inc.'" style="margin-bottom: 20px; margin-top: 10px; position:relative; display:none;">';
	$echo_str .= "\n\t\t\t".'<div id="sfu_add_plugin_'.$inc.'_overlay" style="position:absolute; top:0; left:0; width:100%; height:100%; background-color:rgba(255,255,255,0.8); border:none; display:none;">';
	$echo_str .= "\n\t\t\t\t".'<table style="background:none; border:none; margin:0; padding:0; line-height:1; border-spacing:0; width:100%; height:100%; table-layout:fixed;"><tbody><tr><td style="text-align:center; vertical-align:middle;"><div style="display:inline-block;"><span class="spinner" style="opacity:1; float:left; margin:0; display:inline;"></span><label style="margin-left:4px;">'.esc_html__('please wait...', 'simple-file-upload').'</label></div></td></tr></tbody></table>';
	$echo_str .= "\n\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t".'<label>'.esc_html(sprintf(__('Add %s to', 'simple-file-upload'), $slug)).' </label><select id="sfu_page_type_'.$inc.'" onchange="document.getElementById(\'sfu_page_list_'.$inc.'\').style.display = (this.value == \'page\' ? \'inline-block\' : \'none\'); document.getElementById(\'sfu_post_list_'.$inc.'\').style.display = (this.value == \'post\' ? \'inline-block\' : \'none\'); '.$onchange_js.'"><option value="page" selected="selected">'.esc_html__('Page', 'simple-file-upload').'</option><option value="post">'.esc_html__('Post', 'simple-file-upload').'</option></select>';
	$echo_str .= "\n\t\t\t".'<select id="sfu_page_list_'.$inc.'" style="margin-bottom:6px;" onchange="'.$onchange_js.'">';
	$echo_str .= "\n\t\t\t\t".'<option value=""></option>';
	foreach ( $pagelist as $item )
		$echo_str .= "\n\t\t\t\t".'<option value="'.$item['id'].'">'.str_repeat('&nbsp;', 4 * $item['level']).( $item['status'] == 1 ? '[Private]' : ( $item['status'] == 2 ? '[Draft]' : '' ) ).esc_html($item['title']).'</option>';
	$echo_str .= "\n\t\t\t".'</select>';
	$echo_str .= "\n\t\t\t".'<select id="sfu_post_list_'.$inc.'" style="display:none; margin-bottom:6px;" onchange="'.$onchange_js.'">';
	$echo_str .= "\n\t\t\t\t".'<option value=""></option>';
	foreach ( $postlist as $item )
		$echo_str .= "\n\t\t\t\t".'<option value="'.$item['id'].'">'.str_repeat('&nbsp;', 4 * $item['level']).( $item['status'] == 1 ? '[Private]' : ( $item['status'] == 2 ? '[Draft]' : '' ) ).esc_html($item['title']).'</option>';
	$echo_str .= "\n\t\t\t".'</select><br />';
	$add_shortcode_ticket = sfu_create_random_string(16);
	SFU_USVAR_store('sfu_add_shortcode_ticket_for_'.$tag, $add_shortcode_ticket);
	$echo_str .= "\n\t\t".'<button id="sfu_add_plugin_ok_'.$inc.'" style="float:right; margin: 0 2px 0 4px;" disabled="disabled" onclick="document.getElementById(\'sfu_add_plugin_'.$inc.'_overlay\').style.display = \'block\'; window.location = \''.$siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=add_shortcode&amp;tag='.$tag.'&amp;postid=\' + (document.getElementById(\'sfu_page_type_'.$inc.'\').value == \'page\' ? document.getElementById(\'sfu_page_list_'.$inc.'\').value : document.getElementById(\'sfu_post_list_'.$inc.'\').value) + \'&amp;nonce='.$add_shortcode_ticket.'&amp;c='.$admin_nonce.'\';">'.esc_html__('Ok', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t".'<button style="float:right;" onclick="document.getElementById(\'sfu_page_type_'.$inc.'\').value = \'page\'; document.getElementById(\'sfu_page_list_'.$inc.'\').value = \'\'; document.getElementById(\'sfu_post_list_'.$inc.'\').value = \'\'; document.getElementById(\'sfu_add_plugin_'.$inc.'\').style.display = \'none\'; document.getElementById(\'sfu_add_plugin_button_'.$inc.'\').style.display = \'inline-block\';">'.esc_html__('Cancel', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t".'</div>';
	$echo_str .= "\n\t\t".'<table class="wp-list-table widefat fixed striped">';
	$echo_str .= "\n\t\t\t".'<thead>';
	$echo_str .= "\n\t\t\t\t".'<tr>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="5%" class="manage-column column-primary">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('ID', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
//	$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" style="text-align:center;">';
//	$echo_str .= "\n\t\t\t\t\t\t".'<label>ID</label>';
//	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="10%" class="manage-column">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Contained In', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="30%" class="manage-column">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Page/Post Title', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t\t".'<th scope="col" width="45%" class="manage-column">';
	$echo_str .= "\n\t\t\t\t\t\t".'<label>'.esc_html__('Shortcode', 'simple-file-upload').'</label>';
	$echo_str .= "\n\t\t\t\t\t".'</th>';
	$echo_str .= "\n\t\t\t\t".'</tr>';
	$echo_str .= "\n\t\t\t".'</thead>';
	$echo_str .= "\n\t\t\t".'<tbody>';
	$i = 1;
	foreach ( $sfu_shortcodes as $key => $data ) {
		$widget_id = ( isset($data['widgetid']) ? $data['widgetid'] : '' );
		if ( $widget_id == "" ) {
			$id = $data['post_id'];
			$posttype_obj = get_post_type_object(get_post_type($id));
			$type = ( $posttype_obj ? $posttype_obj->labels->singular_name : "" );
			$title = get_the_title($id);
			if ( trim($title) == "" ) $title = sprintf(__('ID: %s', 'simple-file-upload'), $id);
		}
		else {
			$type = __('Sidebar', 'simple-file-upload');
			$title = $data['sidebar'];
		}
		// sanitize title
		$title = sanitize_text_field($title);
		$data_enc = sfu_safe_store_shortcode_data(sfu_encode_array_to_string($data));
		$echo_str .= "\n\t\t\t\t".'<tr onmouseover="var actions=document.getElementsByName(\'sfu_shortcode_actions_'.$inc.'\'); for (var i=0; i<actions.length; i++) {actions[i].style.visibility=\'hidden\';} document.getElementById(\'sfu_shortcode_actions_'.$inc.'_'.$i.'\').style.visibility=\'visible\'" onmouseout="var actions=document.getElementsByName(\'sfu_shortcode_actions_'.$inc.'\'); for (var i=0; i<actions.length; i++) {actions[i].style.visibility=\'hidden\';}">';
		$echo_str .= "\n\t\t\t\t\t".'<td class="column-primary" data-colname="ID">';
		$echo_str .= "\n\t\t\t\t\t\t".'<a class="row-title" href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=edit_shortcode&tag='.$tag.'&data='.$data_enc.'&referer=dashboard&c='.$admin_nonce).'" title="'.esc_html(sprintf(__('Instance #%s', 'simple-file-upload'), $i)).'">'.esc_html(sprintf(__('Instance #%s', 'simple-file-upload'), $i)).'</a>';
		$echo_str .= "\n\t\t\t\t\t\t".'<div id="sfu_shortcode_actions_'.$inc.'_'.$i.'" name="sfu_shortcode_actions_'.$inc.'" style="visibility:hidden;">';
		$echo_str .= "\n\t\t\t\t\t\t\t".'<span>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=edit_shortcode&tag='.$tag.'&data='.$data_enc.'&referer=dashboard&c='.$admin_nonce).'" title="'.esc_html__('Edit this shortcode', 'simple-file-upload').'">'.esc_html__('Edit', 'simple-file-upload').'</a>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t".' | ';
		$echo_str .= "\n\t\t\t\t\t\t\t".'</span>';
		$echo_str .= "\n\t\t\t\t\t\t\t".'<span>';
		$echo_str .= "\n\t\t\t\t\t\t\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&action=delete_shortcode&data='.$data_enc.'&c='.$admin_nonce).'" title="'.esc_html__('Delete this shortcode', 'simple-file-upload').'">'.esc_html__('Delete', 'simple-file-upload').'</a>';
		$echo_str .= "\n\t\t\t\t\t\t\t".'</span>';
		$echo_str .= "\n\t\t\t\t\t\t".'</div>';
		$echo_str .= "\n\t\t\t\t\t\t".'<button type="button" class="toggle-row"><span class="screen-reader-text">'.esc_html__('Show more details', 'simple-file-upload').'</span></button>';
		$echo_str .= "\n\t\t\t\t\t".'</td>';
//		$echo_str .= "\n\t\t\t\t\t".'<td style="padding: 5px 5px 5px 10px; text-align:center;">'.$id.'</td>';
		$echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Contained In', 'simple-file-upload').'">'.esc_html($type).'</td>';
		$echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Page/Post Title', 'simple-file-upload').'">'.esc_html($title).'</td>';
		$echo_str .= "\n\t\t\t\t\t".'<td data-colname="'.esc_html__('Shortcode', 'simple-file-upload').'">';
		$echo_str .= "\n\t\t\t\t\t\t".'<textarea rows="3" disabled="disabled" style="width:100%;">'.esc_textarea(trim($data['shortcode'])).'</textarea>';
		$echo_str .= "\n\t\t\t\t\t".'</td>';
		$echo_str .= "\n\t\t\t\t".'</tr>';
		$i++;
	}
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';
	
	return $echo_str;
}

/**
 * Get Shortcodes Contained In A Post.
 *
 * This function returns an array of shortcodes contained inside a post.
 *
 * @since 2.5.4
 *
 * @param object $post The post to check for shortcodes.
 * @param string $tag The shortcode tag to look for.
 *
 * @return array An array of shortcodes contained inside the post.
 */
function sfu_get_content_shortcodes($post, $tag) {
	global $shortcode_tags;
	$found_shortcodes = array();
	$content = $post->post_content;
	if ( false !== strpos( $content, '[' ) ) {
		$hash = hash('md5', $content);
		if ( array_key_exists( $tag, $shortcode_tags ) ) sfu_match_shortcode_nested($tag, $post, $hash, $content, 0, $found_shortcodes);
	}
	/**
	 * Let Custom Scripts Modify the Found Shortcodes.
	 *
	 * This filter allows to execute custom scripts in order to modify the
	 * found shortcodes. It allows to make the plugin compatible with page
	 * builders, like Elementor, that do not handle posts / pages the way
	 * Wordpress does.
	 *
	 * @since 4.12.2
	 *
	 * @param array $found_shortcodes The list of found shortcodes.
	 * @param object $post The post to check for shortcodes.
	 * @param string $tag The shortcode tag to look for.
	 */
	$found_shortcodes = apply_filters("_sfu_get_content_shortcodes", $found_shortcodes, $post, $tag);

	if ( count($found_shortcodes) == 0 ) $found_shortcodes = false;
		
	return $found_shortcodes;
}

/**
 * Match Shortcodes.
 *
 * This function matches all shortcodes inside post contents. It performs
 * matching recursively in order to identify shortcodes contained in other
 * shortcodes.
 *
 * @since 2.7.6
 *
 * @param string $tag The shortcode tag to look for.
 * @param object $post The post to check for shortcodes.
 * @param string $hash A unique hash representing the current contents of the
 *        post.
 * @param string $content The content where to look for shortcodes.
 * @param integer $position The starting position of content.
 * @param array $found_shortcodes An array of already found shortcodes that must
 *        be filled by additional shortcodes found from this function.
 */
function sfu_match_shortcode_nested($tag, $post, $hash, $content, $position, &$found_shortcodes) {
	if ( false === strpos( $content, '[' ) ) return false;
	preg_match_all( '/' . get_shortcode_regex() . '/s', $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	if ( empty( $matches ) ) return false;
	foreach ( $matches as $shortcode ) {
		if ( $tag === $shortcode[2][0] ) {
			$data['post_id'] = $post->ID;
			$data['post_hash'] = $hash;
			$data['shortcode'] = $shortcode[0][0];
			$data['position'] = (int)$shortcode[0][1] + (int)$position;
			array_push($found_shortcodes, $data);
		}
		sfu_match_shortcode_nested($tag, $post, $hash, $shortcode[5][0], $shortcode[5][1] + (int)$position, $found_shortcodes);
	}
	return false;
}

/**
 * Check Whether Shortcode Can Be Edited.
 *
 * This function checks whether the shortcode submitted for editing can actually
 * be edited. It checks whether the hash of the post, where the shortcode is
 * contained, is the same with the one stored in the shortcode data. If it is
 * not, then this means that the page contents have changed, so the shortcode
 * cannot be edited and the user will have to reload the page before editing the
 * shortcode.
 *
 * @since 2.6.0
 *
 * @param array $data The shortcode data to check.
 *
 * @return bool True if the shortcode can be edited, false otherwise.
 */
function sfu_check_edit_shortcode($data) {
	$post = get_post($data['post_id']);
	/** This filter is described in sfu_loader.php */
	$content = apply_filters("_sfu_get_post_content", $post->post_content, $post);
	$hash = hash('md5', $content);
	
	return ( $hash == $data['post_hash'] );
}

/**
 * Add Shortcode Inside Post.
 *
 * This function adds a shortcode at the beginning of post's contents.
 *
 * @since 2.7.6
 *
 * @param integer $postid The post ID where to add the shortcode.
 * $param string $tag The shortcode tag to add in post.
 *
 * @return bool True if the shortcode was added successfully inside the post,
 *         false otherwise.
 */
function sfu_add_shortcode($postid, $tag) {
	$postid = sfu_sanitize_int($postid);
	$tag = sfu_sanitize_tag($tag);
	/**
	 * Let Custom Scripts Add a Shortcode to Post.
	 *
	 * This filter allows to customize the way that a shortcode is added in a
	 * post / page. It allows to make the plugin compatible with page builders,
	 * like Elementor, that do not handle posts / pages the way Wordpress does.
	 *
	 * @since 4.12.2
	 *
	 * @param integer $postid The post ID where to add the shortcode.
	 * @param string $tag The shortcode tag to add in post.
	 */
	$result = apply_filters("_sfu_add_shortcode", null, $postid, $tag);
	if ( $result == null ) {
		$post = get_post($postid);
		$new_content = '['.$tag.']'.$post->post_content;
		$new_post = array( 'ID' => $postid, 'post_content' => $new_content );
		$result = ( wp_update_post( sfu_slash($new_post) ) === 0 ? false : true );
	}
	return $result;
}

/**
 * Replace Shortcode Inside Post.
 *
 * This function replaces a shortcode inside post's contents.
 * 
 * @since 2.6.0
 *
 * @param array $data {
 *     Contains information about the shortcode.
 *
 *     $type integer $post_id The ID of the post that contains the shortcode.
 *     $type string $post_hash A hash that represents the current post contents.
 *     $type string $shortcode The shortcode string to be replaced.
 *     $type integer $position The position of the shortcode inside post's
 *           contents.
 * }
 * $param string $new_shortcode The new shortcode.
 *
 * @return bool True if the shortcode was replaced successfully, false
 *         otherwise.
 */
function sfu_replace_shortcode($data, $new_shortcode) {
	/**
	 * Let Custom Scripts Modify Shortcode Replacement.
	 *
	 * This filter allows to customize the way that a shortcode is replaced. It
	 * allows to make the plugin compatible with page builders, like Elementor,
	 * that do not handle posts / pages the way Wordpress does.
	 *
	 * @since 4.12.2
	 *
	 * @param bool|null $result The result of shortcode replacement. It must be
	 *        true if the replacement succeeded, false if it failed or null if
	 *        no replacement operation occurred.
	 * @param array $data Contains information about the shortcode.
	 * $param string $new_shortcode The new shortcode.
	 */
	$result = apply_filters("_sfu_replace_shortcode", null, $data, $new_shortcode);
	if ( $result == null ) {
		$post = get_post($data['post_id']);
		$new_content = substr($post->post_content, 0, $data['position']).$new_shortcode.substr($post->post_content, (int)$data['position'] + strlen($data['shortcode']));
		$new_post = array( 'ID' => $data['post_id'], 'post_content' => $new_content );
		$result = ( wp_update_post( sfu_slash($new_post) ) === 0 ? false : true );
	}
	return $result;
}

/**
 * Generate Page for Confirmation of Deletion of Shortcode.
 *
 * This function generates the HTML code of the page to ask from the user to
 * confirm deletion of the selected shortcode.
 *
 * @since 2.7.0
 *
 * $param string $data_enc Code that represents the shortcode data stored in
 *        safe.
 *
 * @return string The HTML code of the deletion confirmation page.
 */
function sfu_delete_shortcode_prompt($data_enc) {
	$siteurl = site_url();
	$admin_nonce = wp_create_nonce('sfu_admin_nonce');
	$data = sfu_decode_array_from_string(sfu_get_shortcode_data_from_safe($data_enc));
	$postid = $data['post_id'];
	$echo_str = "\n".'<div class="wrap">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t");
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=manage_mainmenu&amp;c='.$admin_nonce).'" class="button" title="'.esc_html__('go back', 'simple-file-upload').'">'.esc_html__('Go to Main Menu', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<h2 style="margin-bottom: 10px; margin-top: 20px;">'.esc_html__('Delete Shortcode', 'simple-file-upload').'</h2>';
	$echo_str .= "\n\t".'<form enctype="multipart/form-data" name="deletefile" id="deleteshortcode" method="post" action="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload').'" class="validate">';
	$echo_str .= "\n\t\t".'<input type="hidden" name="action" value="deleteshortcode">';
	$echo_str .= "\n\t\t".'<input type="hidden" name="c" value="'.$admin_nonce.'" />';
	$echo_str .= "\n\t\t".'<input type="hidden" name="data" value="'.esc_attr($data_enc).'">';
	$echo_str .= "\n\t\t".'<label>'.sprintf(esc_html__('Are you sure that you want to delete shortcode for %s ?"', 'simple-file-upload'), '<strong>'.esc_html(get_post_type($postid)).' "'.esc_html(get_the_title($postid)).'" ('.$postid.') '.esc_html__('Position', 'simple-file-upload').' '.$data['position'].'</strong>').'</label><br/>';
	$echo_str .= "\n\t\t".'<p class="submit">';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Delete">'.esc_html__('Delete', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t\t".'<button class="button-primary" name="submit" value="Cancel">'.esc_html__('Cancel', 'simple-file-upload').'</button>';
	$echo_str .= "\n\t\t".'</p>';
	$echo_str .= "\n\t".'</form>';
	$echo_str .= "\n".'</div>';
	return $echo_str;
}

/**
 * Deletion Shortcode.
 *
 * This function deletes a shortcode from page contents.
 *
 * @since 2.7.0
 *
 * $param array $data Code that represents the shortcode data stored in
 *        safe. See {@see sfu_replace_shortcode()} for a list of supported
 *        arguments.
 *
 * @return bool True if deletion succeeded, false otherwise.
 */
function sfu_delete_shortcode($data) {
	if ( !wp_verify_nonce(( isset($_POST['c']) ? sanitize_text_field( wp_unslash ( $_POST["c"] ) ) : "" ), "sfu_admin_nonce") ) return;
	
	//check if user is allowed to perform this action
	if ( !current_user_can( 'manage_options' ) ) return false;

	$res = true;
	if ( isset($_POST['submit']) ) {
		if ( $_POST['submit'] == "Delete" ) {
			$res = sfu_replace_shortcode($data, '');
		}
	}
	return $res;
}

/**
 * Add Custom Properties to Media Editor.
 *
 * When "Show Custom Fields in Media Library" option in plugin's Settings is
 * true then Media Library attachments created by uploaded files will contain
 * custom fields corresponding to the uploaded files' userdata (if any). This
 * function shows these custom fields when editing the Media Library attachment.
 *
 * @since 3.7.2
 *
 * @redeclarable
 */
function sfu_media_editor_properties() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	if ( $plugin_options["mediacustom"] != "1" ) return;
	
	$post = get_post();
	$meta = wp_get_attachment_metadata( $post->ID );
	
	$echo_str = "";
	if ( isset($meta["SFU User Data"]) && is_array($meta["SFU User Data"]) ) {
		foreach ( $meta["SFU User Data"] as $label => $value )
			$echo_str .= '<div class="misc-pub-section misc-pub-userdata">'.esc_html($label).': <strong>'.esc_html($value).'</strong></div>';
	}
	echo $echo_str;
}

/**
 * Hide Admin Notifications From Comments.
 *
 * This function hides the plugin's admin notifications (which are comments of
 * custom type) from Comments Dashboard page and any other place, except the
 * plugin's Notifications page.
 *
 * @since 4.21.6
 *
 * $param WP_Comment_Query $query The comment query object.
 */
function sfu_exclude_notifications_from_comments( &$query ) {
	// if "sfunotification" is in "type" or in "type__in" then we do not exclude
	// it from the query
	if ( $query->query_vars["type"] != null && ( ( !is_array($query->query_vars["type"]) && $query->query_vars["type"] == "sfunotification" ) || ( is_array($query->query_vars["type"]) && in_array("sfunotification", $query->query_vars["type"]) ) ) ) return;
	if ( is_array($query->query_vars["type__in"]) && in_array("sfunotification", $query->query_vars["type__in"]) ) return;
	if ( $query->query_vars["type__not_in"] == null )
		$query->query_vars["type__not_in"] = array();
	// fix for when 'type__not_in' is a string
	elseif ( is_string($query->query_vars["type__not_in"]) )
		$query->query_vars["type__not_in"] = array( $query->query_vars["type__not_in"] );
	// exclude "sfunotification" from the comment query
	if ( !in_array("sfunotification", $query->query_vars["type__not_in"]) )
		array_push($query->query_vars["type__not_in"], "sfunotification");
}