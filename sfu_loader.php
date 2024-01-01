<?php

/**
 * Initialize plugin
 *
 * This file initializes the plugin; defines constants, loads plugin's files,
 * defines shortcodes and text domain, registers filters and actions and
 * processes website requests.
 *
 * @link /sfu_loader.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 4.9.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;
 
if ( !defined("SFUPLUGIN_PLUGINFILE") ) return;

//set global db variables
//sfu_tb_log_version v2.0 changes:
//  sessionid field added
//sfu_tb_log_version v3.0 changes:
//  uploadtime field added
//  blogid field added
//sfu_tb_log_version v4.0 changes:
//  filedata field added
$sfu_tb_log_version = "4.0";
$sfu_tb_userdata_version = "1.0";
$sfu_tb_dbxqueue_version = "1.0";

DEFINE("SFUPLUGIN_DIR", plugin_dir_url( SFUPLUGIN_PLUGINFILE ));
if ( !defined("ABSSFUPLUGIN_DIR") ) DEFINE("ABSSFUPLUGIN_DIR", plugin_dir_path( SFUPLUGIN_PLUGINFILE ));
if ( !defined("SFUPLUGIN_COOKIE") ) {
	if ( defined("COOKIEHASH") ) DEFINE("SFUPLUGIN_COOKIE", "wp_sfuplugin_".COOKIEHASH);
	else DEFINE("SFUPLUGIN_COOKIE", "wp_sfuplugin_0");
}

add_shortcode("simple_file_upload", "simple_file_upload_handler");
//additional shortcode that outputs the inline Javascript on block themes
add_shortcode("sfu_block_inline_js", "simple_file_upload_block_inline_js_handler");
//activation-deactivation hooks
register_activation_hook(SFUPLUGIN_PLUGINFILE,'simple_file_upload_install');
register_deactivation_hook(SFUPLUGIN_PLUGINFILE,'simple_file_upload_uninstall');
//add_action('plugins_loaded', 'simple_file_upload_initialize');
add_action('plugins_loaded', 'simple_file_upload_update_db_check');
// initialize text domain; we use a priority of 0 so that init hook runs before
// widgets_init hook
add_action('init', 'simple_file_upload_textdomain', 0);
//widget
add_action( 'widgets_init', 'register_sfu_widget' );
//admin hooks
add_action('admin_init', 'simple_file_upload_admin_init');
add_action('admin_menu', 'simple_file_upload_add_admin_pages');
//load styles and scripts for front pages
if ( !is_admin() ) {
	add_action( 'wp_enqueue_scripts', 'sfu_enqueue_frontpage_scripts' );
	add_action( 'wp_enqueue_scripts', 'sfu_enqueue_materialui_frontpage_scripts', 9999999999 );
}
//add admin bar menu item of new uploaded files
add_action( 'wp_before_admin_bar_render', 'sfu_admin_toolbar_new_uploads', 999 );
//add admin bar menu item of admin notifications
add_action( 'wp_before_admin_bar_render', 'sfu_admin_toolbar_admin_notifications', 999 );
//filter comments so that SFU admin notifications are not shown
add_action( 'parse_comment_query', 'sfu_exclude_notifications_from_comments', 10, 1 );
//general ajax actions
add_action('wp_ajax_sfu_ajax_action', 'sfu_ajax_action_callback');
add_action('wp_ajax_nopriv_sfu_ajax_action', 'sfu_ajax_action_callback');
add_action('wp_ajax_sfu_ajax_action_ask_server', 'sfu_ajax_action_ask_server');
add_action('wp_ajax_nopriv_sfu_ajax_action_ask_server', 'sfu_ajax_action_ask_server');
add_action('wp_ajax_sfu_ajax_action_cancel_upload', 'sfu_ajax_action_cancel_upload');
add_action('wp_ajax_nopriv_sfu_ajax_action_cancel_upload', 'sfu_ajax_action_cancel_upload');
add_action('wp_ajax_sfu_ajax_action_send_email_notification', 'sfu_ajax_action_send_email_notification');
add_action('wp_ajax_nopriv_sfu_ajax_action_send_email_notification', 'sfu_ajax_action_send_email_notification');
add_action('wp_ajax_sfu_ajax_action_notify_wpfilebase', 'sfu_ajax_action_notify_wpfilebase');
add_action('wp_ajax_nopriv_sfu_ajax_action_notify_wpfilebase', 'sfu_ajax_action_notify_wpfilebase');
add_action('wp_ajax_sfu_ajax_action_save_shortcode', 'sfu_ajax_action_save_shortcode');
add_action('wp_ajax_sfu_ajax_action_check_page_contents', 'sfu_ajax_action_check_page_contents');
add_action('wp_ajax_sfu_ajax_action_read_subfolders', 'sfu_ajax_action_read_subfolders');
add_action('wp_ajax_sfu_ajax_action_download_file_invoker', 'sfu_ajax_action_download_file_invoker');
add_action('wp_ajax_nopriv_sfu_ajax_action_download_file_invoker', 'sfu_ajax_action_download_file_invoker');
add_action('wp_ajax_sfu_ajax_action_download_file_monitor', 'sfu_ajax_action_download_file_monitor');
add_action('wp_ajax_nopriv_sfu_ajax_action_download_file_monitor', 'sfu_ajax_action_download_file_monitor');
add_action('wp_ajax_sfu_ajax_action_edit_shortcode', 'sfu_ajax_action_edit_shortcode');
add_action('wp_ajax_sfu_ajax_action_gutedit_shortcode', 'sfu_ajax_action_gutedit_shortcode');
add_action('wp_ajax_sfu_ajax_action_get_historylog_page', 'sfu_ajax_action_get_historylog_page');
add_action('wp_ajax_sfu_ajax_action_get_uploadedfiles_page', 'sfu_ajax_action_get_uploadedfiles_page');
add_action('wp_ajax_sfu_ajax_action_get_adminbrowser_page', 'sfu_ajax_action_get_adminbrowser_page');
add_action('wp_ajax_sfu_ajax_action_get_remotefiles_page', 'sfu_ajax_action_get_remotefiles_page');
add_action('wp_ajax_sfu_ajax_action_include_file', 'sfu_ajax_action_include_file');
add_action('wp_ajax_sfu_ajax_action_update_envar', 'sfu_ajax_action_update_envar');
add_action('wp_ajax_sfu_ajax_action_transfer_command', 'sfu_ajax_action_transfer_command');
add_action('wp_ajax_sfu_ajax_action_pdusers_get_users', 'sfu_ajax_action_pdusers_get_users');
//personal data related actions
add_action( 'show_user_profile', 'sfu_show_consent_profile_fields' );
add_action( 'edit_user_profile', 'sfu_show_consent_profile_fields' );
add_action( 'personal_options_update', 'sfu_update_consent_profile_fields' );
add_action( 'edit_user_profile_update', 'sfu_update_consent_profile_fields' );
add_action( 'sfu_daily_scheduled_events', 'sfu_execute_daily_tasks' );
//Media editor custom properties
if ( is_admin() ) add_action( 'attachment_submitbox_misc_actions', 'sfu_media_editor_properties', 11 );
//register admin filter to check consent status before upload
add_filter("sfu_before_upload", "sfu_consent_ask_server_handler", 10, 2);
//register internal filter that is executed before upload for classic uploader
add_filter("_sfu_before_upload", "sfu_classic_before_upload_handler", 10, 2);
sfu_include_lib();

/**
 * Initialize plugin.
 *
 * Runs after plugins are loaded in order to correctly load the plugin's text
 * domain and then load all translatable strings. Then it loads the User State
 * Handler (session or db). Then it executes all active plugin hooks.
 *
 * @since 4.7.0
 *
 * @redeclarable
 */
function simple_file_upload_initialize() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	/**
	 * Execute Load Pre Actions.
	 *
	 * Allow extensions to execute custom actions before plugin initialization.
	 *
	 * @since 4.24.0
	 */
	do_action("_sfu_load_pre_actions");
	// store the User State handler in a global variable for easy access by the
	// plugin's routines
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$GLOBALS["sfu_user_state_handler"] = $plugin_options['userstatehandler'];
	sfu_initialize_user_state();
	// check and activate debug logging
	$maintenance_options = get_option( "sfu_maintenance_options", array() );
	$debug_logging = ( isset($maintenance_options["debug_logging"]) ? $maintenance_options["debug_logging"] === true : false );
	if ( $debug_logging ) sfu_activate_debug_log();

}

/**
 * Initialize plugin textdomain.
 *
 * Runs during init to load the plugin text domain and the translatable strings.
 *
 * @since 4.24.15
 *
 * @redeclarable
 */
function simple_file_upload_textdomain() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	// load text domain and initialize plugin strings
	$loaded = load_plugin_textdomain('simple-file-upload', false, dirname(plugin_basename (SFUPLUGIN_PLUGINFILE)).'/languages');
	sfu_initialize_i18n_strings();
	simple_file_upload_initialize();
	simple_file_upload_update_db_check();
}

/**
 * Register Upload Form Widget.
 *
 * Runs on widget initialization to register the upload form widget of the
 * plugin.
 *
 * @since 3.4.0
 */
function register_sfu_widget() {
	/**
	 * Allow Custom Scripts to Register SFU Widget.
	 *
	 * This filter allows custom scripts to register the SFU widget in their own
	 * was.
	 *
	 * @since 4.12.2
	 *
	 * @param bool $processed True if the filter has completed registration or
	 *        false otherwise.
	*/
	$processed = apply_filters("_register_sfu_widget", false);
	if ( !$processed ) register_widget( 'SFU_Widget' );
}

/**
 * Enqueue frontpage styles and scripts.
 *
 * It enqueues all necessary frontpage styles and scripts of the plugin.
 *
 * @since 2.4.6
 *
 * @redeclarable
 */
function sfu_enqueue_frontpage_scripts() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$relaxcss = false;
	if ( isset($plugin_options['relaxcss']) ) $relaxcss = ( $plugin_options['relaxcss'] == '1' );
	//apply sfu_before_frontpage_scripts to get additional settings 
	$changable_data = array();
	/**
	 * Execute Custom Actions Before Loading Frontpage Scripts.
	 *
	 * This filter allows to execute custom actions before frontpage scripts are
	 * loaded. Loading of plugin's scripts can be completely customised.
	 *
	 * @since 3.5.0
	 *
	 * @param array $changable_data {
	 *     Controls loading of frontpage scripts.
	 *
	 *     @type mixed $return_value Optional. If it is set then no frontpage
	 *           scripts will be loaded.
	 *     @type string $correct_NextGenGallery_incompatibility Optional. If it
	 *           is set to "true" then JQuery UI styles will not be loaded in
	 *           order to avoid incompatibility with NextGEN Gallery plugin.
	 *     @type string $correct_JQueryUI_incompatibility Optional. If it is set
	 *           to "true" then JQuery UI styles will not be loaded (same as
	 *           previous parameter).
	 *     @type string $exclude_timepicker Optional. If it is set to "true"
	 *           then jQuery timepicker styles and scripts will not be loaded.
	 * }
	*/
	$ret_data = apply_filters('sfu_before_frontpage_scripts', $changable_data);
	//if $ret_data contains 'return_value' key then no scripts will be enqueued
	if ( isset($ret_data['return_value']) ) return $ret_data['return_value'];

	if ( $relaxcss ) {
		wp_enqueue_style('simple-file-upload-style', SFUPLUGIN_DIR.'css/simple_file_upload_style_relaxed.css');
		wp_enqueue_style('simple-file-upload-style-safe', SFUPLUGIN_DIR.'css/simple_file_upload_style_safe_relaxed.css');
	}
	else {
		wp_enqueue_style('simple-file-upload-style', SFUPLUGIN_DIR.'css/simple_file_upload_style.css');
		wp_enqueue_style('simple-file-upload-style-safe', SFUPLUGIN_DIR.'css/simple_file_upload_style_safe.css');
	}
	wp_enqueue_style('simple-file-upload-adminbar-style', SFUPLUGIN_DIR.'css/simple_file_upload_adminbarstyle.css');
	//do not load JQuery UI css if $ret_data denotes incompatibility issues
	if ( ( !isset($ret_data["correct_NextGenGallery_incompatibility"]) || $ret_data["correct_NextGenGallery_incompatibility"] != "true" ) &&
		( !isset($ret_data["correct_JQueryUI_incompatibility"]) || $ret_data["correct_JQueryUI_incompatibility"] != "true" ) )
		wp_enqueue_style('jquery-ui-css', SFUPLUGIN_DIR.'vendor/jquery/jquery-ui.min.css');
	//do not load timepicker css if $ret_data exclude_timepicker flag is true
	if ( !isset($ret_data["exclude_timepicker"]) || $ret_data["exclude_timepicker"] != "true" )
		wp_enqueue_style('jquery-ui-timepicker-addon-css', SFUPLUGIN_DIR.'vendor/jquery/jquery-ui-timepicker-addon.min.css');
	wp_enqueue_script('json2');
	wp_enqueue_script('simple_file_upload_script', SFUPLUGIN_DIR.'js/simple_file_upload_functions.js');
	//do not load timepicker js if $ret_data exclude_timepicker flag is true
	if ( !isset($ret_data["exclude_timepicker"]) || $ret_data["exclude_timepicker"] != "true" ) {
		wp_enqueue_script('jquery-ui-slider');
		wp_enqueue_script('jquery-ui-timepicker-addon-js', SFUPLUGIN_DIR.'vendor/jquery/jquery-ui-timepicker-addon.min.js', array("jquery-ui-datepicker"));
	}
	/**
	 * Execute Custom Actions After Loading Frontpage Scripts.
	 *
	 * This filter allows to execute custom actions after the plugin's frontpage
	 * styles and scripts have been loaded.
	 *
	 * @since 4.19.2
	*/
	do_action('sfu_after_frontpage_scripts');
}

/**
 * Enqueue Material UI Frontpage Styles and Scripts.
 *
 * It enqueues all necessary frontpage styles and scripts of the plugin, when
 * Material UI theme is activated. It loads only if this is a page or post that
 * contains the upload form of the plugin and Material UI theme is activated.
 *
 * @since 4.21.0
 *
 * @redeclarable
 */
function sfu_enqueue_materialui_frontpage_scripts() {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $post;
	global $wp_styles;
	if ( is_object($post) ) {
		// check whether the post has a shortcode with materialui=true, in order
		// to determine if Material UI libraries need to be loaded
		$shortcodes = sfu_get_content_shortcodes($post, 'simple_file_upload');
		$hasMaterialUi = false;
		$shortcodeAtts = null;
		if ( is_array($shortcodes) && count($shortcodes) > 0 ) {
			foreach ( $shortcodes as $shortcode ) {
				$shortcode = trim(substr($shortcode['shortcode'], strlen('[simple_file_upload'), -1));
				$atts = sfu_shortcode_string_to_array($shortcode);
				if ( isset($atts['materialui']) && $atts['materialui'] == "true" ) {
					$hasMaterialUi = true;
					$shortcodeAtts = $atts;
					$atts_indexed = sfu_shortcode_attribute_definitions_adjusted($shortcodeAtts);
					$shortcodeAtts = shortcode_atts($atts_indexed, $shortcodeAtts);
					break;
				}
			}
		}
		if ( $hasMaterialUi ) {
			// If muioverridecssmethod is 'layers', then we need to load all
			// page's styles in 'normal-styles' layer. This way, the React's
			// styles, which are in a later layer, will have higher precendence
			// over any other 'normal-styles' layer styles.
			// We do this first by changing the src of each enqueued css file to
			// an empty one, so that no styles are loaded. Then we add an inline
			// style so that the original css file is loaded with an @import
			// rule, and this way we can assign the css file to a layer.
			if ( $shortcodeAtts['muioverridecssmethod'] == 'layers' ) {
				$styles = $wp_styles->registered;
				$layers = '@layer normal-styles, react-reset-styles, react-styles;';
				foreach ( $styles as $key => $style ) {
					$src_exists = is_string($styles[$key]->src);
					// notice that we do not close the layer block so that
					// any other styles added by the theme can be included
					$code = $layers.' ';
					if ( $src_exists ) $code .= '@import url("'.$style->src.'") layer(normal-styles); ';
					$code .= '@layer normal-styles { ';
					$after = $wp_styles->get_data( $style->handle, 'after' );
					if ( ! $after ) $after = array();
					array_unshift($after , $code);
					//array_push($after , ' } @layer normal-styles { ');
					$wp_styles->add_data( $style->handle, 'after', $after );
					if ( $src_exists ) $styles[$key]->src = "";
				}
			}
			// load React and Material UI libraries
			wp_enqueue_style('sfu_mui-fonts-style', '//fonts.googleapis.com/css?family=Roboto:300,400,500,700&display=swap');
			wp_enqueue_style('sfu-fileiconsjs-style', SFUPLUGIN_DIR.'vendor/file-icons-js/src/style.css');

			$muiJsFile = SFUPLUGIN_DIR.'js/react/materialui/index.js';
			wp_enqueue_script('sfu-reactapp-functions', $muiJsFile, ['wp-element'], rand(), true);
			wp_localize_script( 'sfu-reactapp-functions', 'SFUReactParams', array("htmlFontSize" => SFU_VAR("SFU_MUIHTMLFONTSIZE")) );
		}
	}
}

/**
 * Load plugin libraries.
 *
 * It loads all plugin libraries located in /lib folder of the plugin.
 *
 * @since 2.1.2
 */
function sfu_include_lib() {
	$dir = plugin_dir_path( SFUPLUGIN_PLUGINFILE )."lib/";
	if ( $handle = opendir($dir) ) {
		$blacklist = array('.', '..');
		while ( false !== ($file = readdir($handle)) )
			if ( !in_array($file, $blacklist) && substr($file, 0, 1) != "_" && strtolower(substr($file, -4)) == ".php" )
				include_once $dir.$file;
		closedir($handle);
	}
	if ( $handle = opendir(plugin_dir_path( SFUPLUGIN_PLUGINFILE )) ) {
		closedir($handle);
	}
}


/* exit if we are in admin pages (in case of ajax call) */
if ( is_admin() ) return;

/**
 * Render uploader form shortcode.
 *
 * It receives the attributes of an uploader form shortcode and returns the HTML
 * code of the generated upload form.
 *
 * @since 2.1.2
 *
 * @param array $incomingfrompost An associative array of shortcode attributes
 *        (array keys) and their values (array values).
 * @return string The HTML code of the generated upload form
 */
function simple_file_upload_handler($incomingfrompost) {
	//replace old attribute definitions with new ones
	$incomingfrompost = sfu_old_to_new_attributes($incomingfrompost);
	//preprocess attributes
	$incomingfrompost = sfu_preprocess_attributes($incomingfrompost);
	//process incoming attributes assigning defaults if required
	$defs_indexed = sfu_shortcode_attribute_definitions_adjusted($incomingfrompost);
	$incomingfrompost = shortcode_atts($defs_indexed, $incomingfrompost);
	//run function that actually does the work of the plugin
	$simple_file_upload_output = simple_file_upload_function($incomingfrompost);
	//send back text to replace shortcode in post
	return $simple_file_upload_output;
}

/**
 * Render front-end file viewer shortcode.
 *
 * It receives the attributes of a front-end file viewer shortcode and returns
 * the HTML code of the generated file viewer.
 *
 * @since 3.1.0
 *
 * @param array $incomingfrompost An associative array of shortcode attributes
 *        (array keys) and their values (array values).
 * @return string The HTML code of the generated file viewer
 */
function simple_file_upload_browser_handler($incomingfrompost) {
	//process incoming attributes assigning defaults if required
	$defs = sfu_browser_attribute_definitions();
	$defs_indexed = array();
	foreach ( $defs as $def ) $defs_indexed[$def["attribute"]] = $def["value"];
	$incomingfrompost = shortcode_atts($defs_indexed, $incomingfrompost);
	//run function that actually does the work of the plugin
	$simple_file_upload_browser_output = simple_file_upload_browser_function($incomingfrompost);
	//send back text to replace shortcode in post
	return $simple_file_upload_browser_output;
}

/**
 * Generate the HTML code of uploader form.
 *
 * It receives the processed attributes of an uploader form shortcode and
 * returns the HTML code of the generated upload form.
 *
 * @since 2.1.2
 *
 * @redeclarable
 *
 * @global object $post The current post
 * @global int $blog_id The ID of the current blog
 * @global array $SFU_BLOCK_INLINE_JS Keeps blocks of inline Javascript code.
 *
 * @param array $incomingfromhandler An associative array of shortcode
 *        attributes (array keys) and their values (array values).
 *
 * @return string The HTML code of the generated upload form
 */
function simple_file_upload_function($incomingfromhandler) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $post;
	global $blog_id;
	global $SFU_BLOCK_INLINE_JS;

	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$shortcode_tag = 'simple_file_upload';
	$params = sfu_plugin_parse_array($incomingfromhandler);
	//sanitize params
	$params = sfu_sanitize_shortcode_array($params, $shortcode_tag);

	$is_admin = current_user_can( 'manage_options' );
	//check if a non-admin user can edit the shortcode 
	$can_open_composer = ( SFU_VAR("SFU_SHORTCODECOMPOSER_NOADMIN") == "true" && 
		$params["widgetid"] == "" && 
		$post != null && 
		isset($post->post_type) && 
		( $post->post_type == 'post' || $post->post_type == 'page' ) &&
		current_user_can( 'edit_'.$post->post_type, $post->ID ) );
	//take into account if the user is admin
	$can_open_composer = ( $is_admin || $can_open_composer );
	/**
	 * Filter To Customise Shortcode Composer Permission.
	 *
	 * This filter is used to customise the permissions of the user to open the
	 * shortcode composer.
	 *
	 * @since 4.12.2
	 *
	 * @param bool $can_open_composer Whether the composer can be opened or not.
	 * @param array $params An associative array with shortcode attributes.
	 */
	$can_open_composer = apply_filters("_sfu_can_open_composer", $can_open_composer, $params);

	$sid = $params["uploadid"];
	// store current page and blog id in params array
	$params["pageid"] = $post->ID;
	$params["blogid"] = $blog_id;
	
	$token_sid = 'sfu_token_'.$sid;
	if ( !SFU_USVAR_exists($token_sid) || SFU_USVAR($token_sid) == "" )
		SFU_USVAR_store($token_sid, uniqid(mt_rand(), TRUE));
	//store the server environment (32 or 64bit) for use when checking file size limits
	$params["php_env"] = sfu_get_server_environment();

	$user = wp_get_current_user();
	$widths = sfu_decode_dimensions($params["widths"]);
	$heights = sfu_decode_dimensions($params["heights"]);
	//additional parameters to pass to visualization routines
	$additional_params = array( );
	$additional_params['widths'] = $widths;
	$additional_params['heights'] = $heights;
	$additional_params["require_consent"] = ( $plugin_options["personaldata"] == "1" && ( $params["notrememberconsent"] == "true" || sfu_check_user_consent($user) == "" ) && $params["askconsent"] == "true" );

	$uploadedfile = 'uploadedfile_'.$sid;
	$hiddeninput = 'hiddeninput_'.$sid;
	$adminerrorcodes = 'adminerrorcodes_'.$sid;
	
	//set necessary parameters to be passed to client initialization function
	$init_params = array();
	$init_params["shortcode_id"] = $sid;
	$init_params["shortcode_tag"] = $shortcode_tag;
	$init_params["container_id"] = $shortcode_tag.'_block_'.$sid;
	$init_params["session"] = sfu_sanitize_base64dotted(SFU_USVAR($token_sid));
	$init_params["testmode"] = ( $params["testmode"] == "true" );
	$init_params["widgetid"] = $params["widgetid"];
	$init_params["require_consent"] = $additional_params["require_consent"];
	//if the following criteria is met, then maybe the server needs to be asked
	//if upload needs to be rejected or not due to consent denial
	$init_params["consent_maybe_ask_server"] = ( $plugin_options["personaldata"] == "1" && $params["askconsent"] == "true" && $params["consentrejectupload"] == "true" );
	$init_params["consent_rejection_message"] = $params["consentrejectmessage"];
	//add allow no file flag
	$init_params["allownofile"] = ( $params["allownofile"] == "true" );
	$init_params["not_store_files"] = ( $params["personaldatatypes"] == "userdata and files" );
	//add params related to visual editor button
	if ( $can_open_composer ) {
		$init_params["post_id"] = $post->ID;
		/**
		 * Let Custom Scripts Modify the Post Content.
		 *
		 * This filter allows to customize the way post content is read. It allows
		 * to make the plugin compatible with page builders, like Elementor, that do
		 * not handle posts / pages the way Wordpress does.
		 *
		 * @since 4.12.2
		 *
		 * @param string $content The post content.
		 * @param object $post The post to check for shortcodes.
		 */
		$content = apply_filters("_sfu_get_post_content", $post->post_content, $post);
		$init_params["post_hash"] = hash('md5', $content);
	}

	//check if user is allowed to view plugin, otherwise do not generate it
	$uploadroles = explode(",", $params["uploadrole"]);
	foreach ( $uploadroles as &$uploadrole ) {
		$uploadrole = trim($uploadrole);
	}
	$plugin_upload_user_role = sfu_get_user_role($user, $uploadroles);		
	/**
	 * Filter When the Upload Form Must Not be Shown.
	 *
	 * This filter is executed when the upload form must be shown on the page.
	 * It allows to return custom HTML output instead of empty content.
	 *
	 * @since 4.1.0
	 *
	 * @param string $ret The HTML output to return to the page. Default "".
	*/
	if ( $plugin_upload_user_role == 'nomatch' ) return apply_filters("_sfu_file_upload_hide_output", "");

	//activate debug mode only for admins
	if ( $plugin_upload_user_role != 'administrator' ) $params["debugmode"] = "false";

	$params["adminmessages"] = ( $params["adminmessages"] == "true" && $plugin_upload_user_role == 'administrator' );
	// define variable to hold any additional admin errors coming before processing of files (e.g. due to redirection)
	$params["adminerrors"] = "";

	/* Define dynamic upload path from variables */
	$search = array ('/%userid%/', '/%username%/', '/%blogid%/', '/%pageid%/', '/%pagetitle%/');	
	if ( is_user_logged_in() ) $username = $user->user_login;
	else $username = "guests";
	$replace = array ($user->ID, $username, $blog_id, $post->ID, sanitize_text_field(get_the_title($post->ID)));
	$params["uploadpath"] = preg_replace($search, $replace, $params["uploadpath"]);

	/* Determine if userdata fields have been defined */
	$userdata_fields = array(); 
	$userdata_occurrencies = substr_count($params["placements"], "userdata");
	if ( $userdata_occurrencies == 0 ) $userdata_occurrencies = 1;
	if ( $params["userdata"] == "true" ) {
		for ( $i = 1; $i <= $userdata_occurrencies; $i++ ) {
			$userdata_fields2 = sfu_parse_userdata_attribute($params["userdatalabel".( $i > 1 ? $i : "" )]);
			foreach ( $userdata_fields2 as $key => $item ) $userdata_fields2[$key]["occurrence"] = $i;
			$userdata_fields = array_merge($userdata_fields, $userdata_fields2);
		}
	}
	$params["userdata_fields"] = $userdata_fields;
	
	/* If medialink or postlink is activated, then subfolders are deactivated */
	if ( $params["medialink"] == "true" || $params["postlink"] == "true" ) $params["askforsubfolders"] = "false";

	/* Generate the array of subfolder paths */
	$params['subfoldersarray'] = sfu_get_subfolders_paths($params);
	

	/* in case of no-AJAX uploads webcam is not supported */
	if ( $params['forceclassic'] == "true" ) {
		$params["placements"] = sfu_placements_remove_item($params["placements"], "webcam");
	}
	/* in case that webcam is activated, then some elements related to file
	   selection need to be removed */
	if ( strpos($params["placements"], "webcam") !== false && $params["webcam"] == "true" && $params["webcamselfile"] == "false" ) {
		$params["placements"] = sfu_placements_remove_item($params["placements"], "filename");
		$params["placements"] = sfu_placements_remove_item($params["placements"], "selectbutton");
		$params["singlebutton"] = "false";
		$params["uploadbutton"] = $params["uploadmediabutton"];
	}
	elseif ( strpos($params["placements"], "webcam") !== false && $params["webcam"] == "true" && $params["webcamselfile"] == "true" ) {
		$params["singlebutton"] = "false";
		$params["uploadbutton"] = $params["uploadmediabutton"];
	}

//____________________________________________________________________________________________________________________________________________________________________________________

	if ( $params['forceclassic'] != "true" ) {	
//**************section to put additional options inside params array**************
		$params['subdir_selection_index'] = "-1";
//**************end of section of additional options inside params array**************


//	below this line no other changes to params array are allowed


//**************section to save params as Wordpress options**************
//		every params array is indexed (uniquely identified) by three fields:
//			- the page that contains the shortcode
//			- the id of the shortcode instance (because there may be more than one instances of the shortcode inside a page)
//			- the user that views the plugin (because some items of the params array are affected by the user name)
//		the wordpress option "sfu_params_index" holds an array of combinations of these three fields, together with a randomly generated string that corresponds to these fields.
//		the wordpress option "sfu_params_xxx", where xxx is the randomly generated string, holds the params array (encoded to string) that corresponds to this string.
//		the structure of the "sfu_params_index" option is as follows: "a1||b1||c1||d1&&a2||b2||c2||d2&&...", where
//			- a is the randomly generated string (16 characters)
//			- b is the page id
//			- c is the shortcode id
//			- d is the user name
		$params_index = sfu_generate_current_params_index($sid, $user->user_login);
		$params_str = sfu_encode_array_to_string($params);
		sfu_update_option('sfu_params_'.$params_index, $params_str, "string", true, "sfu_params");
		$init_params["params_index"] = $params_index;
		$init_params["debugmode"] = ( $params["debugmode"] == "true" );
		$init_params["is_admin"] = ( $plugin_upload_user_role == "administrator" );
		$init_params["has_filters"] = has_filter("sfu_before_upload");
		$init_params["error_header"] = $params["errormessage"];
		$init_params["fail_colors"] = $params["failmessagecolors"];
		$init_params["success_header"] = $params["successmessage"];
		$init_params["success_colors"] = $params["successmessagecolors"];
	}


	/* set the template that will be used, default is empty (the original) */
	$params["uploadertemplate"] = "";
	if ( $params["materialui"] == "true" ) {
		$params["uploadertemplate"] = "MaterialUI";
	}
	/**
	 * Filter To Define Custom Uploader Template.
	 *
	 * This filter is used to define a custom uploader template that will be
	 * used to generate the upload form.
	 *
	 * @since 4.0.0
	 *
	 * @param string $ret The uploader template to use. Default "".
	 * @param array $params An associative array with the shortcode attributes.
	 */
	$params["uploadertemplate"] = apply_filters("_sfu_uploader_template", $params["uploadertemplate"], $params);
	$uploadertemplate = sfu_get_uploader_template($params["uploadertemplate"]);
	/* Compose the html code for the plugin */
	$simple_file_upload_output = "";
	$simple_file_upload_output .= sfu_init_run_js_script();
	$plugin_style = "";
	if ( $widths["plugin"] != "" ) $plugin_style .= 'width: '.$widths["plugin"].'; ';
	if ( $heights["plugin"] != "" ) $plugin_style .= 'height: '.$heights["plugin"].'; ';
	if ( $plugin_style != "" ) $plugin_style = ' style="'.esc_html($plugin_style).'"';
	$simple_file_upload_output .= "\n".'<div id="'.$init_params["container_id"].'" class="file_div_clean'.( $params["fitmode"] == "responsive" ? '_responsive_container' : '' ).' sfu_container"'.$plugin_style.'>';
	$simple_file_upload_output .= "\n".'<!-- Using template '.call_user_func(array($uploadertemplate, 'get_name')).' -->';
	//read indexed component definitions
	$component_output = "";
	$css = "";
	$js = "";
	/* Add generic uploadform code to output from template */
	$simple_file_upload_output .= sfu_template_to_HTML("base", $params, array(), 0);
	/* Continue with uploadform elements */
	$components = sfu_component_definitions();
	$components_indexed = array();
	foreach ( $components as $component ) {
		$components_indexed[$component['id']] = $component;
		$components_indexed[$component['id']]['occurrencies'] = 0;
	}
	$itemplaces = explode("/", $params["placements"]);
	foreach ( $itemplaces as $section ) {
		$items_in_section = explode("+", trim($section));
		$section_array = array( $params );
		foreach ( $items_in_section as $item_in_section ) {
			$item_in_section = strtolower(trim($item_in_section));
			if ( isset($components_indexed[$item_in_section]) && ( $components_indexed[$item_in_section]['multiplacements'] || $components_indexed[$item_in_section]['occurrencies'] == 0 ) ) {
				$components_indexed[$item_in_section]['occurrencies'] ++;
				$occurrence_index = ( $components_indexed[$item_in_section]['multiplacements'] ? $components_indexed[$item_in_section]['occurrencies'] : 0 );
				if ( $item_in_section == "title" ) array_push($section_array, sfu_prepare_title_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "filename" ) array_push($section_array, sfu_prepare_textbox_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "selectbutton" ) array_push($section_array, sfu_prepare_uploadform_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "uploadbutton" && $params["singlebutton"] != "true" ) array_push($section_array, sfu_prepare_submit_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "subfolders" ) array_push($section_array, sfu_prepare_subfolders_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "progressbar" ) array_push($section_array, sfu_prepare_progressbar_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "message" ) array_push($section_array, sfu_prepare_message_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "userdata" && $params["userdata"] == "true" ) array_push($section_array, sfu_prepare_userdata_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "consent" && $additional_params["require_consent"] ) array_push($section_array, sfu_prepare_consent_block($params, $additional_params, $occurrence_index));
				elseif ( $item_in_section == "webcam" && $params["webcam"] == "true" ) array_push($section_array, sfu_prepare_webcam_block($params, $additional_params, $occurrence_index));
			}
		}
		sfu_extract_css_js_from_components($section_array, $css, $js);
		$component_output .= call_user_func_array("sfu_add_div", $section_array);
	}
	/* Append mandatory blocks, if have not been included in placements attribute */
	if ( $params["userdata"] == "true" && strpos($params["placements"], "userdata") === false ) {
		$section_array = array( $params );
		array_push($section_array, sfu_prepare_userdata_block($params, $additional_params, 0));
		sfu_extract_css_js_from_components($section_array, $css, $js);
		$component_output .= call_user_func_array("sfu_add_div", $section_array);
	}
	if ( $additional_params["require_consent"] && strpos($params["placements"], "consent") === false ) {
		$section_array = array( $params );
		array_push($section_array, sfu_prepare_consent_block($params, $additional_params, 0));
		sfu_extract_css_js_from_components($section_array, $css, $js);
		$component_output .= call_user_func_array("sfu_add_div", $section_array);
	}
	if ( strpos($params["placements"], "selectbutton") === false ) {
		$section_array = array( $params );
		array_push($section_array, sfu_prepare_uploadform_block($params, $additional_params, 0));
		sfu_extract_css_js_from_components($section_array, $css, $js);
		$component_output .= call_user_func_array("sfu_add_div", $section_array);
	}
	if ( strpos($params["placements"], "uploadbutton") === false ) $params["singlebutton"] = "true";

	//set some more parameters for the initialization script
	$init_params["is_formupload"] = ( $params['forceclassic'] == "true" );
	$init_params["singlebutton"] = ( $params["singlebutton"] == "true" );
	$init_params["resetmode"] = $params["resetmode"];
	$init_params["materialui"] = ( $params["materialui"] == "true" );

	$simple_file_upload_output_inner = '';
	//output css styling rules
	if ( $css != "" ) {
		//relax css rules if this option is enabled
		if ( $plugin_options['relaxcss'] == '1' ) $css = preg_replace('#.*?/\*relax\*/\s*#', '', $css);
		$simple_file_upload_output_inner .= sfu_css_to_HTML($css);
	}
	//output javascript code
	if ( $js != "" ) {
		//add initialization of the object of the upload form
		$sfu_js = 'var SFU_JS_'.$sid.' = function() {';
		$sfu_js .= "\n".'GlobalData.SFU['.$sid.'] = '.sfu_PHP_array_to_JS_object($init_params).'; GlobalData.SFU.n.push('.$sid.');';
		$sfu_js .= "\n".$js;
		$sfu_js .= "\n".'}';
		$sfu_js .= "\n".'sfu_run_js("window", "SFU_JS_'.$sid.'");';
		$sfu_js_html = sfu_js_to_HTML($sfu_js);
		$btc = $params["blockcompatibility"];
		if ( $btc == "on" || ( $btc == "auto" && sfu_theme_is_block_based() ) ) {
			$instanceid = ( $post == null ? "" : $post->ID )."__".$sid;
			if ( !is_array($SFU_BLOCK_INLINE_JS) ) $SFU_BLOCK_INLINE_JS = array();
			$SFU_BLOCK_INLINE_JS[$instanceid] = $sfu_js_html;
			$sfu_js_html = '[sfu_block_inline_js instanceid="'.$instanceid.'"]';
		}
		$simple_file_upload_output_inner .= "\n".$sfu_js_html;
	}
	//add visual editor overlay if the current user is administrator
	if ( $can_open_composer ) {
		$simple_file_upload_output_inner .= sfu_add_visual_editor_button($shortcode_tag, $params);
	}
	//add components' html output
	$simple_file_upload_output_inner .= $component_output;

	/* Pass constants to javascript and run plugin post-load actions */
	$consts = sfu_set_javascript_constants();
	$handler = 'function() { sfu_Initialize_Consts("'.$consts.'"); sfu_Load_Code_Connectors('.$sid.'); sfu_plugin_load_action('.$sid.'); }';
	$sfu_js = 'if (typeof sfu_addLoadHandler == "undefined") function sfu_addLoadHandler(handler) { if(window.addEventListener) { window.addEventListener("load", handler, false); } else if(window.attachEvent) { window.attachEvent("onload", handler); } else { window["onload"] = handler; } }';
	$sfu_js .= "\n".'sfu_addLoadHandler('.$handler.');';
	$simple_file_upload_output_inner .= "\n".sfu_js_to_HTML($sfu_js);
	//post process upload form inner HTML before sent to output
	/**
	 * Filter To Customise Uploader Inner Output.
	 *
	 * This filter is used to customise the inner HTML code generated by the
	 * plugin. The inner HTML is the HTML code of the plugin before it is
	 * processed by the templating system. It is useful when MaterialUI theme is
	 * active and it is required to send custom HTML code inside the shadow DOM.
	 *
	 * @since 4.23.0
	 *
	 * @param string $simple_file_upload_output_inner The HTML inner output.
	 * @param array $params An associative array with shortcode attributes.
	 */
	$simple_file_upload_output_inner = apply_filters("_sfu_file_upload_output_inner", $simple_file_upload_output_inner, $params);
	$simple_file_upload_output_inner = sfu_template_to_HTML("contents", $params, array( "contents" => $simple_file_upload_output_inner ), 0);
	$simple_file_upload_output .= $simple_file_upload_output_inner;
	$simple_file_upload_output .= '</div>';

	// The plugin uses sessions in order to detect if the page was loaded due to
	// file upload or because the user pressed the Refresh button (or F5) of the
	// page. In the second case we do not want to perform any file upload, so we
	// abort the rest of the script.
	$check_refresh_sid = 'sfu_check_refresh_'.$sid;
	if ( !SFU_USVAR_exists($check_refresh_sid) || SFU_USVAR($check_refresh_sid) != "form button pressed" ) {
		SFU_USVAR_store($check_refresh_sid, 'do not process');
		$simple_file_upload_output .= sfu_post_plugin_actions($params);
		/**
		 * Filter To Customise Uploader Output.
		 *
		 * This filter is used to customise the HTML code generated by the
		 * plugin for showing the upload form.
		 *
		 * @since 3.9.6
		 *
		 * @param string $simple_file_upload_output The HTML output.
		 * @param array $params An associative array with shortcode attributes.
		 */
		$simple_file_upload_output = apply_filters("_sfu_file_upload_output", $simple_file_upload_output, $params);
		return $simple_file_upload_output."\n";
	}
	SFU_USVAR_store($check_refresh_sid, 'do not process');
	$params["upload_start_time"] = sanitize_text_field(SFU_USVAR('sfu_start_time_'.$sid));

	// The plugin uses two ways to upload the file:
	//  - The first one uses classic functionality of an HTML form (highest
	//    compatibility with browsers but few capabilities).
	//  - The second uses ajax (HTML5) functionality (medium compatibility with
	//    browsers but many capabilities, like no page refresh and progress
	//    bar).
	// The plugin loads using ajax functionality by default, however if it
	// detects that ajax functionality is not supported, it will automatically
	// switch to classic functionality. 
	// The next line checks to see if the form was submitted using ajax or
	// classic functionality. If the uploaded file variable stored in $_FILES
	// ends with "_redirected", then it means that ajax functionality is not
	// supported and the plugin must switch to classic functionality. 
	if ( isset($_FILES[$uploadedfile.'_redirected']) ) $params['forceclassic'] = "true";

	if ( $params['forceclassic'] != "true" ) {
		$simple_file_upload_output .= sfu_post_plugin_actions($params);
		/** This filter is documented above */
		$simple_file_upload_output = apply_filters("_sfu_file_upload_output", $simple_file_upload_output, $params);
		return $simple_file_upload_output."\n";
	}

	// The following code is executed in case of non-ajax uploads to process
	// the files. Consecutive checks are performed in order to verify and
	// approve the upload of files
	$_REQUEST = stripslashes_deep($_REQUEST);
	$_POST = stripslashes_deep($_POST);
	$sfu_checkpass = true;
	
	// Test that $_POST and $_FILES are populated. If not, maybe the file was
	// too large the the server rejected the request.
	if ( $_SERVER['REQUEST_METHOD'] == 'POST' && 
		empty($_POST) && 
		empty($_FILES) && 
		$_SERVER['CONTENT_LENGTH'] > 0 ) {
		$sfu_checkpass = false;
	}
	
	// First we test that WP nonce passes the check
	$sfu_checkpass = ( $sfu_checkpass && isset($_REQUEST["sfu_uploader_nonce"]) && wp_verify_nonce( sanitize_text_field( wp_unslash ( $_REQUEST["sfu_uploader_nonce"] ) ), "sfu-uploader-nonce" ) !== false );

	$unique_id = ( isset($_POST['uniqueuploadid_'.$sid]) ? sanitize_text_field($_POST['uniqueuploadid_'.$sid]) : "" );
	//  Check that upload_id is valid
	$sfu_checkpass = ( $sfu_checkpass && strlen($unique_id) == 10 );

	// Check if honeypot userdata fields have been added to the form and if they
	// contain any data. If sfu_check_remove_honeypot_fields returns true this
	// means that at least one honeypot field has beed filled with a value and
	// the upload must be aborted because it was not done by a human. Files will
	// not be saved but a success result will be shown, pretending that they
	// have been saved.
	$abort_with_success = ( $params["userdata"] == "true" && sfu_check_remove_honeypot_fields($params["userdata_fields"], 'hiddeninput_'.$sid.'_userdata_') );
	

	if ( $sfu_checkpass ) {
		// process any error messages due to redirection to non-ajax upload
		if ( isset( $_POST[$adminerrorcodes] ) ) {
			$code = sanitize_text_field($_POST[$adminerrorcodes]);
			if ( $code == "" ) $params['adminerrors'] = "";
			elseif ( $code == "1" || $code == "2" || $code == "3" ) $params['adminerrors'] = constant('SFU_ERROR_REDIRECTION_ERRORCODE'.$code);
			else $params['adminerrors'] = SFU_ERROR_REDIRECTION_ERRORCODE0;
		}
	
		$params['subdir_selection_index'] = -1;
		if ( isset( $_POST[$hiddeninput] ) ) $params['subdir_selection_index'] = sanitize_text_field($_POST[$hiddeninput]);
		
		// in case that that the upload has been cancelled then proceed
		// accordingly to notify the user
		$uploadstatus_id = "sfu_uploadstatus_".$unique_id;
		if ( SFU_USVAR_exists($uploadstatus_id) && SFU_USVAR($uploadstatus_id) == 0 ) {
			$safe_output = "17;".SFU_VAR("SFU_DEFAULTMESSAGECOLORS").";0";
			$sfu_process_file_array_str = " ";
			$js_script_enc = "";
		}
		// in case that the upload was performed by a bot, then files are not
		// processed and not saved, however state 18 is returned pretending that
		// the upload was successful
		elseif ( $abort_with_success ) {
			$safe_output = "18;".SFU_VAR("SFU_DEFAULTMESSAGECOLORS").";0";
			$sfu_process_file_array_str = " ";
			$js_script_enc = "";
		}
		else {
			// update consent status of user
			$params["consent_result"] = sfu_check_user_consent($user);
			if ( $additional_params["require_consent"] ) {
				if ( !isset($_POST['consentresult_'.$sid]) ) die();
				$consent_result = ( $_POST['consentresult_'.$sid] == "yes" ? "yes" : ( $_POST['consentresult_'.$sid] == "no" ? "no" : "" ) );
				$params["consent_result"] = ( $_POST['consentresult_'.$sid] == "yes" ? "1" : ( $_POST['consentresult_'.$sid] == "no" ? "0" : "" ) );
				sfu_update_user_consent($user, $consent_result);
			}
			$sfu_process_file_array = sfu_process_files($params, 'no_ajax');
			$safe_output = $sfu_process_file_array["general"]['safe_output'];
			unset($sfu_process_file_array["general"]['safe_output']);
			// javascript code generated from individual
			// sfu_after_upload_filters is not executed in non-ajax uploads
			unset($sfu_process_file_array["general"]['js_script']);
			$js_script_enc = "";
			// execute after upload filters
			$ret = sfu_execute_after_upload_filters($sid, $unique_id, $params);
			if ( $ret["js_script"] != "" ) $js_script_enc = sfu_plugin_encode_string($ret["js_script"]);
			$sfu_process_file_array_str = sfu_encode_array_to_string($sfu_process_file_array);
		}

		$ProcessUploadComplete_functiondef = 'function(){sfu_ProcessUploadComplete('.$sid.', 1, "'.$sfu_process_file_array_str.'", "no-ajax", "'.$safe_output.'", [false, null, false], "fileupload", "'.$js_script_enc.'");}';
		$sfu_js = 'sfu_addLoadHandler('.$ProcessUploadComplete_functiondef.');';
		$simple_file_upload_output .= "\n".sfu_js_to_HTML($sfu_js);
	}
	
	$simple_file_upload_output .= sfu_post_plugin_actions($params);
	/** This filter is documented above */
	$simple_file_upload_output = apply_filters("_sfu_file_upload_output", $simple_file_upload_output, $params);
	return $simple_file_upload_output."\n";
}

/**
 * Generate the HTML code of Block Inline JS.
 *
 * It returns an HTML block containing Javascript code, which has been
 * previously stored in $SFU_BLOCK_INLINE_JS global variable. It is used when
 * the theme is block based. Block based themes do not render inline Javascript
 * code correctly, they escape ampersands. A workaround is to replace the inline
 * Javascript code with a shortcode, which outputs it at a later stage.
 *
 * @since 4.19.0
 *
 * @redeclarable
 *
 * @global object $post The current post
 * @global array $SFU_BLOCK_INLINE_JS Keeps blocks of inline Javascript code.
 *
 * @param array $incomingfromhandler An associative array of shortcode
 *        attributes (array keys) and their values (array values).
 *
 * @return string The HTML block containing Javascript code.
 */
function simple_file_upload_block_inline_js_handler($incomingfromhandler) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	global $post;
	global $SFU_BLOCK_INLINE_JS;

	$output = "";
	$params = sfu_plugin_parse_array($incomingfromhandler);
	$instanceid = ( isset($params["instanceid"]) ? $params["instanceid"] : "" );
	//validate instance ID; it is a combination of post ID and shortcode ID:
	//instanceID = postID||shortcodeID (postID can be empty)
	if ( !preg_match("/^[0-9]*__[0-9]+b?$/", $instanceid) ) $instanceid = "";
	//params is filled with the sanitized instanceid, so that it is safer to use
	//in filters
	$params["instanceid"] = $instanceid;
	if ( $instanceid != "" && is_array($SFU_BLOCK_INLINE_JS) && isset($SFU_BLOCK_INLINE_JS[$instanceid]) ) {
		$output = $SFU_BLOCK_INLINE_JS[$instanceid];
	}
	/**
	 * Filter To Customise Block Inline JS Output.
	 *
	 * This filter is used to customise the returned output.
	 *
	 * @since 4.19.0
	 *
	 * @param string $output The HTML output.
	 * @param array $params An associative array with shortcode attributes.
	 */
	$output = apply_filters("_sfu_block_inline_js_output", $output, $params);
	
	return $output;
}

/**
 * Generate HTML code of Shortcode Visual Editor button.
 *
 * It generates the HTML code of the button that invokes the visual editor of
 * the shortcode (shortcode composer).
 *
 * @since 3.1.0
 *
 * @param string $shortcode_tag The tag of the shortcode for which the button
 *        will be generated.
 * @param array $params The shortcode attributes
 * @return string The HTML code of the visual editor button
 */
function sfu_add_visual_editor_button($shortcode_tag, $params) {
	return sfu_template_to_HTML("visualeditorbutton", $params, array( "shortcode_tag" => $shortcode_tag ), 0);
}

/**
 * Additional content after upload form.
 *
 * It generates additional HTML code to be added after the upload form.
 *
 * @since 2.4.1
 *
 * @redeclarable
 *
 * @return string The additional HTML code
 */
function sfu_post_plugin_actions($params) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$echo_str = '';

	return $echo_str;
}

/**
 * Get the list of subfolders of the upload directory.
 *
 * It calculates the subfolders of the upload directory of an upload form in
 * case that subfolders feature is activated in the shortcode and it is
 * configured to calculate the subfolders automatically.
 *
 * @since 3.3.0
 *
 * @redeclarable
 *
 * @param array $params The shortcode attributes
 * @return array The calculated subfolders
 */
function sfu_get_subfolders_paths($params) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	$subfolder_paths = array ( );
	if ( $params["askforsubfolders"] == "true" && $params["testmode"] != "true" ) {
		array_push($subfolder_paths, "");
		if ( substr($params["subfoldertree"], 0, 4) == "auto" ) {
			$upload_directory = sfu_upload_plugin_full_path($params);
			$dirtree = sfu_getTree($upload_directory);
			foreach ( $dirtree as &$dir ) $dir = '*'.$dir;
			$params["subfoldertree"] = implode(',', $dirtree);
		}
		$subfolders = sfu_parse_folderlist($params["subfoldertree"]);
		if ( count($subfolders['path']) == 0 ) array_push($subfolders['path'], "");
		foreach ( $subfolders['path'] as $subfolder ) array_push($subfolder_paths, $subfolder);
	}

	return $subfolder_paths;
}

/**
 * Convert old attribute names to new.
 *
 * Some shortcode attributes have changed name. This function makes sure that
 * shortcode attributes with old names are converted to new names so that they
 * can be processed correctly.
 *
 * @since 3.8.4
 *
 * @param array $shortcode_attrs The shortcode attributes
 * @return array The processed shortcode attributes
 */
function sfu_old_to_new_attributes($shortcode_attrs) {
	//old to new attribute definitions
	$old_to_new = array(
		"dublicatespolicy" => "duplicatespolicy"
	);
	//implement changes
	foreach ( $old_to_new as $old => $new ) {
		if ( isset($shortcode_attrs[$old]) ) {
			$shortcode_attrs[$new] = $shortcode_attrs[$old];
			unset($shortcode_attrs[$old]);
		}
	}
	return $shortcode_attrs;
}

/**
 * Preprocess Attributes Before Handler.
 *
 * Preprocess attributes before they enter the handler. For instance, ftpinfo
 * attribute is not parsed correctly and needs to be adjusted.
 *
 * @since 4.12.0
 *
 * @redeclarable
 *
 * @param array $shortcode_attrs The shortcode attributes
 * @return array The processed shortcode attributes
 */
function sfu_preprocess_attributes($shortcode_attrs) {
	$a = func_get_args(); $a = SFU_FUNCTION_HOOK(__FUNCTION__, $a, $out); if (isset($out['vars'])) foreach($out['vars'] as $p => $v) $$p = $v; switch($a) { case 'R': return $out['output']; break; case 'D': die($out['output']); }
	//correct ftpinfo backslashes
	if ( isset($shortcode_attrs['ftpinfo']) )
		$shortcode_attrs['ftpinfo'] = str_replace(array( '\\:', '\\@' ), array( '\\\\:', '\\\\@' ), $shortcode_attrs['ftpinfo']);
	return $shortcode_attrs;
}

/**
 * Execute custom actions before upload for non-AJAX uploads.
 *
 * This function is executed right after an upload has started for a classic
 * (non-AJAX) upload. It ensures that when the page reloads the plugin will
 * show the result of the upload (and will not render the upload form from the
 * beginning).
 *
 * @since 3.7.0
 *
 * @see _sfu_before_upload filter For more information on parameters and
 *      response array format.
 *
 * @param array $ret An array with information how this function must respond.
 * @param array $attr Information about the upload.
 * @return array The processed $ret array
 */
function sfu_classic_before_upload_handler($ret, $attr) {
	// check referrer using Wordpress nonces and server sessions to avoid CSRF
	// attacks
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );
	//run only if start_time exists in $_REQUEST parameters
	if ( !isset($_REQUEST['start_time']) ) return $ret;
	if ( $ret["status"] == "die" ) return $ret;
	$start_time = sanitize_text_field( $_REQUEST["start_time"] );
	$sid = $attr["sid"];
	if ( $sid == "" ) {
		$ret["status"] = "die";
		return $ret;
	}
	if ( $ret["status"] != "error" ) {
		$ret["status"] = "success";
		SFU_USVAR_store('sfu_check_refresh_'.$sid, 'form button pressed');
		SFU_USVAR_store('sfu_start_time_'.$sid, $start_time);
	}
	return $ret;
}

/**
 * Check Consent Status of User.
 *
 * This function is executed before an upload starts in order to check the
 * current user's consent status, when consent is activated in the shortcode.
 *
 * @since 4.10.1
 *
 * @see sfu_before_upload filter For more information on parameters and
 *      response array format.
 *
 * @param array $changable_data An array with information that can be changed
 *        by the function
 * @param array $attr Information about the upload.
 * @return array The processed $changable_data array
 */
function sfu_consent_ask_server_handler($changable_data, $attr) {
	// check referrer using Wordpress nonces and server sessions to avoid CSRF
	// attacks
	check_ajax_referer( 'sfu-uploader-nonce', 'sfu_uploader_nonce' );
	//run only if consent_check and consent rejection message exist in
	//$_REQUEST parameters
	if ( !isset($_REQUEST['consent_check']) || !isset($_REQUEST['consent_rejection_message']) ) return $changable_data;
	if ( $changable_data["error_message"] != "" ) return $changable_data;
	$user = wp_get_current_user();
	if ( sfu_check_user_consent($user) != "1" ) {
		$changable_data["error_message"] = wp_strip_all_tags($_REQUEST['consent_rejection_message']);
	}
	return $changable_data;
}

/**
 * Execute After Upload Filters.
 *
 * This function executes internal and custom after upload filters.
 *
 * @since 3.7.0
 *
 * @param int $sid The shortcode ID
 * @param string $unique_id The unique identifier the upload.
 * @param array $params The shortcode attributes.
 * @param array $files Optional. An array of uploaded files.
 * @return array An array holding data after the upload filters
 */
function sfu_execute_after_upload_filters($sid, $unique_id, $params, $files = null) {
	//apply internal filters from extensions
	$ret = array( "echo" => "" );
	if ( $files === null ) {
		$files = array();
		$filedata_id = "filedata_".$unique_id;
		if ( SFU_USVAR_exists($filedata_id) ) $files = SFU_USVAR($filedata_id);
	}
	$attr = array( "sid" => $sid, "unique_id" => $unique_id, "files" => $files );
	/**
	 * Execute Internal Post Upload Actions.
	 *
	 * This is an internal filter which allows to execute custom actions after
	 * an upload has completely finished.
	 *
	 * @since 3.7.0
	 *
	 * @param array $ret {
	 *     Parameters to return to the plugin.
	 *
	 *     @type string $echo Custom output to return (not used).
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
	 *             @type string $file_unique_id A unique ID identifying every
	 *                   individual file.
	 *             @type string $original_filename The original filename of the
	 *                   file before any filters might have changed it.
	 *             @type string $filepath The final path of the file, including
	 *                   the filename.
	 *             @type int $filesize The size of the file.
	 *             @type array|null $user_data {
	 *                 An array of user data values if userdata are activated.
	 *
	 *                 @type array $item {
	 *                     Contains information about each user data field.
	 *
	 *                     @type string $label The label of the user data field.
	 *                     @type string $value The value of the user data field.
	 *                 }
	 *             }
	 *             @type string $upload_result The result of the upload process.
	 *                   It can take the following values:
	 *                       success: the upload was successful.
	 *                       warning: the upload was successful but it contains
	 *                                warning messages.
	 *                       error:   the upload failed
	 *             @type string $error_message Warning or error messages
	 *                   generated during the upload process.
	 *             @type string $admin_messages Detailed error messages for
	 *                   administrators generated during the upload process.
	 *         }
	 *     }
	 * }
	 * @param array $params The shortcode attributes of the upload form.
	 */
	$ret = apply_filters("_sfu_after_upload", $ret, $attr, $params);
	//then apply any custom filters created by admin
	$echo_str = "";
	$ret = array( "js_script" => "" );
	/**
	 * Execute Post Upload Actions.
	 *
	 * This filter allows to execute custom actions after an upload has
	 * completely finished. Custom Javascript code can be defined that will be
	 * executed on user's browser after the filter finishes.
	 *
	 * @since 3.7.0
	 *
	 * @param array $ret {
	 *     Parameters to return to the plugin.
	 *
	 *     @type string $js_script Custom Javascript code to execute on user's
	 *           browser.
	 * }
	 * @param array $attr Various attributes of the upload. See previous hook
	 *           for details.
	 */
	$ret = apply_filters("sfu_after_upload", $ret, $attr);
	return $ret;
}