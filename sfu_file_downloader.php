<?php
$downloader_data = sfu_read_downloader_data();
$GLOBALS["sfu_downloader_data"] = $downloader_data;
if ( !defined("ABSSFUPLUGIN_DIR") ) DEFINE("ABSSFUPLUGIN_DIR", dirname(__FILE__).'/');
if ( !defined("SFU_AUTOLOADER_PHP50600") ) DEFINE("SFU_AUTOLOADER_PHP50600", 'vendor/modules/php5.6/autoload.php');

include_once( ABSSFUPLUGIN_DIR.'lib/sfu_functions.php' );
include_once( ABSSFUPLUGIN_DIR.'lib/sfu_security.php' );
sfu_download_file();

/**
 * Read Downloader Data.
 *
 * This function reads the data that need to be passed to the downloader from a
 * temporary file. Previously these data were read using user state (either
 * session or cookies), however it had security issues. Reading from a file has
 * many benefits: a) the data cannot be altered by an external vector, b) the
 * temporary file location can be calculated only with core PHP function without
 * the need to initialize Wordpress.
 *
 * @since 4.24.14
 */
function sfu_read_downloader_data() {
	// read the temp file name from URL param
	$source = (isset($_POST['source']) ? sfu_sanitize_code_downloader($_POST['source']) : (isset($_GET['source']) ? sfu_sanitize_code_downloader($_GET['source']) : ''));
	if ( $source === '' ) die();
	$filepath = sys_get_temp_dir();
	if ( substr($filepath, -1) != '/' ) $filepath .= '/';
	$filepath .= $source;
	if ( !file_exists($filepath) ) die();
	// read and decode the data from the file
	$dataenc = @file_get_contents($filepath);
	// remove the file immediately so that it cannot be reused
	@unlink($filepath);
	if ( $dataenc === false ) die();
	$data = json_decode($dataenc, true);
	if ( $data === null ) die();
	// validate type
	$type = ( array_key_exists('type', $data) ? $data['type'] : '' );
	if ( !in_array( $type, array( 'normal', 'exportdata', 'debuglog' ) ) ) die();
	// validate ticket
	$ticket = ( array_key_exists('ticket', $data) ? sfu_sanitize_code_downloader($data['ticket']) : '' );
	if ( empty($ticket) || $ticket !== $data['ticket'] ) die();
	// validate file
	$filepath = ( array_key_exists('filepath', $data) ? sfu_sanitize_url_downloader($data['filepath']) : '' );
	if ( empty($filepath) || $filepath !== $data['filepath'] ) die();
	// validate user state handler
	$handler = ( array_key_exists('handler', $data) ? $data['handler'] : null );
	if ( $handler === null || !in_array( $handler, array( 'session', 'dboption', '' ) ) ) die();
	// validate expire
	$expire = ( array_key_exists('expire', $data) ? intval($data['expire']) : 0 );
	if ( $expire <= 0 ) die();
	// validate sfu_ABSPATH
	$sfu_ABSPATH = ( array_key_exists('sfu_ABSPATH', $data) ? sfu_sanitize_url_downloader($data['sfu_ABSPATH']) : '' );
	if ( empty($sfu_ABSPATH) || $sfu_ABSPATH !== $data['sfu_ABSPATH'] ) die();
	// validate error messages
	$notexist = ( array_key_exists('sfu_browser_downloadfile_notexist', $data) ? strip_tags($data['sfu_browser_downloadfile_notexist']) : '' );
	$failed = ( array_key_exists('sfu_browser_downloadfile_failed', $data) ? strip_tags($data['sfu_browser_downloadfile_failed']) : '' );
	if ( empty($notexist) || empty($failed) || $notexist !== $data['sfu_browser_downloadfile_notexist'] || $failed !== $data['sfu_browser_downloadfile_failed'] ) die();
	// validate sftp properties
	$sftp_settings = ( array_key_exists('sftp_settings', $data) ? sfu_sanitize_setting_downloader($data['sftp_settings']) : '' );
	$sftp_settings = sfu_decode_settings_downloader($sftp_settings);
	if ( $sftp_settings === null ) die();
	// validate ftps properties
	$ftps_settings = ( array_key_exists('ftps_settings', $data) ? sfu_sanitize_setting_downloader($data['ftps_settings']) : '' );
	$ftps_settings = sfu_decode_settings_downloader($ftps_settings);
	if ( $ftps_settings === null ) die();
	if ( !isset($ftps_settings['use_pasv']) || !in_array( $ftps_settings['use_pasv'], array( '0', '1' ) ) ) die();
	if ( !isset($ftps_settings['use_pasvaddr']) || !in_array( $ftps_settings['use_pasvaddr'], array( '0', '1' ) ) ) die();
	
	// checks have passed, we can safely set ABSPATH
	if ( !defined('ABSPATH') ) DEFINE('ABSPATH', $sfu_ABSPATH);
	
	return $data;
}

/**
 * Download a File.
 *
 * This function causes a file to be downloaded.
 *
 * @global array $sfu_downloader_data The downloader data.
 */
function sfu_download_file() {
	global $sfu_downloader_data;

	extract($sfu_downloader_data);

	//if download ticket does not exist or is expired die
	if ( time() > $expire ) {
		sfu_update_download_status('failed');
		die();
	}
	
	//if file_code starts with exportdata, then this is a request for export of
	//uploaded file data, so disposition_name wont be the filename of the file
	//but sfu_export.csv; also set flag to delete file after download operation
	if ( $type == "exportdata" ) {
		$disposition_name = "sfu_export.csv";
		$delete_file = true;
	}
	//if file_code starts with debuglog, then this is a request for download of
	//debug_log.txt
	elseif ( $type == "debuglog" ) {
		$disposition_name = sfu_basename($filepath);
		$delete_file = false;
	}
	else {
		$filepath = sfu_flatten_path($filepath);
		if ( substr($filepath, 0, 1) == "/" ) $filepath = substr($filepath, 1);
		$filepath = ( substr($filepath, 0, 6) == 'ftp://' || substr($filepath, 0, 7) == 'ftps://' || substr($filepath, 0, 7) == 'sftp://' ? $filepath : $sfu_ABSPATH.$filepath );
		$disposition_name = sfu_basename($filepath);
		$delete_file = false;
	}
	//check that file exists
	if ( !sfu_file_exists_for_downloader($filepath) ) {
		sfu_update_download_status('failed');
		die('<script language="javascript">alert("'.$sfu_browser_downloadfile_notexist.'");</script>');
	}

	$open_session = false;
	@set_time_limit(0); // disable the time limit for this script
	$fsize = sfu_filesize_for_downloader($filepath);
	if ( $fd = sfu_fopen_for_downloader($filepath, "rb") ) {
		$open_session = ( ( $handler == "session" || $handler == "" ) && ( function_exists("session_status") ? ( PHP_SESSION_ACTIVE !== session_status() ) : ( empty(session_id()) ) ) );
		if ( $open_session ) session_start();
		header('Content-Type: application/octet-stream');
		header("Content-Disposition: attachment; filename=\"".$disposition_name."\"");
		header('Content-Transfer-Encoding: binary');
		header('Connection: Keep-Alive');
		header('Expires: 0');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Pragma: public');
		header("Content-length: $fsize");
		$failed = false;
		while( !feof($fd) ) {
			$buffer = @fread($fd, 1024*8);
			echo $buffer;
			ob_flush();
			flush();
			if ( connection_status() != 0 ) {
				$failed = true;
				break;
			}
		}
		fclose ($fd);
	}
	else $failed = true;
	
	if ( $delete_file ) sfu_unlink_for_downloader($filepath);
	
	if ( !$failed ) {
		sfu_update_download_status('downloaded');
		if ( $open_session ) session_write_close();
		die();
	}
	else {
		sfu_update_download_status('failed');
		if ( $open_session ) session_write_close();
		die('<script type="text/javascript">alert("'.$sfu_browser_downloadfile_failed.'");</script>');
	}
}

/**
 * Update Download Status.
 *
 * Stores in user state the new download status.
 *
 * @global array $sfu_downloader_data The downloader data.
 *
 * @param string $new_status The new download status.
 */
function sfu_update_download_status($new_status) {
	global $sfu_downloader_data;
	require_once $sfu_downloader_data['sfu_ABSPATH'].'wp-load.php';
	SFU_USVAR_store('sfu_download_status_'.$sfu_downloader_data['ticket'], $new_status);
}

/**
 * Sanitize a Code.
 *
 * This function sanitizes a code. A code must only contain latin letters and
 * numbers.
 *
 * @since 4.24.14
 *
 * @param string $code The code to sanitize.
 *
 * @return string The sanitized code.
 */
function sfu_sanitize_code_downloader($code) {
	return preg_replace("/[^A-Za-z0-9]/", "", $code);
}

/**
 * Sanitize a Setting.
 *
 * This function sanitizes a setting. A setting must only contain latin letters,
 * numbers and the special characters (_-|=).
 *
 * @since 5.1.5
 *
 * @param string $setting The setting to sanitize.
 *
 * @return string The sanitized setting.
 */
function sfu_sanitize_setting_downloader($setting) {
	return preg_replace("/[^A-Za-z0-9_-|=]/", "", $setting);
}

/**
 * Sanitize a URL.
 *
 * This function sanitizes a URL. It leaves spaces and non-latin characters
 * unchanged.
 *
 * @since 4.24.14
 *
 * @param string $url The URL to sanitize.
 *
 * @return string The sanitized URL.
 */
function sfu_sanitize_url_downloader($url) {
	$sanitized = '';
	if ( mb_check_encoding($url, 'UTF-8') ) {
		$sanitized = filter_var($url, FILTER_UNSAFE_RAW);
		$sanitized = htmlspecialchars($sanitized, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
	return $sanitized;
}

/**
 * Decode a Settings String.
 *
 * It decodes a settings string and converts it into an associative array.
 *
 * @since 5.1.0
 *
 * @param string $settings The settings string.
 * @return array|null The array of setting options or null on error.
 */
function sfu_decode_settings_downloader($settings) {
	$ret = array();
	$options = explode('|', $settings);
	foreach ( $options as $option ) {
		$option = trim($option);
		if ( $option === '' ) continue;
		$parts = explode('=', $option, 2);
		$key = trim($parts[0]);
		if ( count($parts) !== 2 || $key === '' ) {
			$ret = null;
			break;
		}
		$ret[$key] = trim($parts[1]);
	}
	return $ret;
}

/**
 * Check User State Variable For Existence.
 *
 * Checks whether a user state variable exists.
 *
 * @global string $sfu_user_state_handler The user state handler.
 *
 * @param mixed $var The user state variable to check.
 * @return bool True if it exists, false otherwise.
 */
function SFU_USVAR_exists_downloader($var) {
	global $sfu_user_state_handler;
	if ( $sfu_user_state_handler == "dboption" && SFU_VAR("SFU_US_DBOPTION_BASE") == "cookies" ) return isset($_COOKIE[$var]);
	else return SFU_USVAR_exists_session($var);
}

/**
 * Get User State Variable.
 *
 * Returns the value of a user state variable. The variable needs to exist.
 *
 * @global string $sfu_user_state_handler The user state handler.
 *
 * @param mixed $var The user state variable to read.
 * @return mixed The variable value.
 */
function SFU_USVAR_downloader($var) {
	global $sfu_user_state_handler;
	if ( $sfu_user_state_handler == "dboption" && SFU_VAR("SFU_US_DBOPTION_BASE") == "cookies" ) return $_COOKIE[$var];
	else return SFU_USVAR_session($var);
}

/**
 * Unset User State Variable.
 *
 * Unsets a user state variable.
 *
 * @global string $sfu_user_state_handler The user state handler.
 *
 * @param mixed $var The user state variable to unset.
 */
function SFU_USVAR_unset_downloader($var) {
	global $sfu_user_state_handler;
	if ( $sfu_user_state_handler == "session" || $sfu_user_state_handler == "" ) SFU_USVAR_unset_session($var);
}

/**
 * Check for File Existence.
 *
 * Checks whether a file exists.
 *
 * @param string $filepath The full path of the file to check.
 * @return bool True if the file exists, false otherwise.
 */
function sfu_file_exists_for_downloader($filepath) {
	global $sfu_downloader_data;
	if ( substr($filepath, 0, 7) !== "sftp://" && substr($filepath, 0, 7) !== "ftps://" ) return file_exists($filepath);
	$ret = false;
	$ftpinfo = sfu_decode_ftpurl($filepath);
	if ( $ftpinfo["error"] ) return $ret;
	$data = $ftpinfo["data"];
	if ( substr($filepath, 0, 7) === "sftp://" ) {
		$sftp_settings = sfu_decode_settings_downloader($sfu_downloader_data['sftp_settings']);
		{
			$conn = @ssh2_connect($data["ftpdomain"], $data["port"]);
			if ( $conn && @ssh2_auth_password($conn, $data["username"], $data["password"]) ) {
				$sftp = @ssh2_sftp($conn);
				$ret = ( $sftp && @file_exists("ssh2.sftp://".intval($sftp).$data["filepath"]) );
			}
		}
	}
	else {
		$conn = @ftp_ssl_connect($data["ftpdomain"], $data["port"]);
		if ( $conn && ftp_login($conn, $data["username"], $data["password"]) ) {
			sfu_check_set_ftps_passive_downloader($conn);
			$filepath = $data["filepath"];
			$dirpath = sfu_basedir($filepath);
			$filename = sfu_basename($filepath);
			$filelist = @ftp_nlist($conn, $dirpath);
			$ret = ( $filelist !== false && in_array( $filepath, $filelist ) );
		}
		if ( $conn ) ftp_close($conn);
	}
	
	return $ret;
}

/**
 * Get File Size.
 *
 * Return the size of a file.
 *
 * @param string $filepath The full path of the file.
 * @return int|bool The size of the file on success, false on failure.
 */
function sfu_filesize_for_downloader($filepath) {
	global $sfu_downloader_data;
	if ( substr($filepath, 0, 7) !== "sftp://" && substr($filepath, 0, 7) !== "ftps://" ) return filesize($filepath);
	$ret = false;
	$ftpinfo = sfu_decode_ftpurl($filepath);
	if ( $ftpinfo["error"] ) return $ret;
	$data = $ftpinfo["data"];
	if ( substr($filepath, 0, 7) === "sftp://" ) {
		$sftp_settings = sfu_decode_settings_downloader($sfu_downloader_data['sftp_settings']);
		{
			$conn = @ssh2_connect($data["ftpdomain"], $data["port"]);
			if ( $conn && @ssh2_auth_password($conn, $data["username"], $data["password"]) ) {
				$sftp = @ssh2_sftp($conn);
				if ( $sftp ) $ret = @filesize("ssh2.sftp://".intval($sftp).$data["filepath"]);
			}
		}
	}
	else {
		$conn = @ftp_ssl_connect($data["ftpdomain"], $data["port"]);
		if ( $conn && ftp_login($conn, $data["username"], $data["password"]) ) {
			sfu_check_set_ftps_passive_downloader($conn);
			$ret = ftp_size($conn, $data['filepath']);
		}
		if ( $conn ) ftp_close($conn);
	}
	
	return $ret;
}

/**
 * Get File Handler.
 *
 * Returns a file handler for reading the contents of the file. If the file is
 * in an FTP location, then it is first copied in a memory stream and the
 * handler of the memory stream is returned.
 *
 * @param string $filepath The full path of the file.
 * @param string $mode The reading mode.
 * @return resource|bool The file handler on success, false on failure.
 */
function sfu_fopen_for_downloader($filepath, $mode) {
	global $sfu_downloader_data;
	if ( substr($filepath, 0, 7) !== "sftp://" && substr($filepath, 0, 7) !== "ftps://" ) return @fopen($filepath, $mode);
	$ret = false;
	$ftpinfo = sfu_decode_ftpurl($filepath);
	if ( $ftpinfo["error"] ) return $ret;
	$data = $ftpinfo["data"];
	if ( substr($filepath, 0, 7) === "sftp://" ) {
		$sftp_settings = sfu_decode_settings_downloader($sfu_downloader_data['sftp_settings']);
		{
			$conn = @ssh2_connect($data["ftpdomain"], $data["port"]);
			if ( $conn && @ssh2_auth_password($conn, $data["username"], $data["password"]) ) {
				$sftp = @ssh2_sftp($conn);
				if ( $sftp ) {
					//$ret = @fopen("ssh2.sftp://".intval($sftp).$data["filepath"], $mode);
					$contents = @file_get_contents("ssh2.sftp://".intval($sftp).$data["filepath"]);
					$stream = fopen('php://memory', 'r+');
					fwrite($stream, $contents);
					rewind($stream);
					$ret = $stream;
				}
			}
		}
	}
	else {
		$conn = @ftp_ssl_connect($data["ftpdomain"], $data["port"]);
		if ( $conn && ftp_login($conn, $data["username"], $data["password"]) ) {
			sfu_check_set_ftps_passive_downloader($conn);
			$stream = fopen('php://memory', 'r+');
			ftp_fget($conn, $stream, $data['filepath'], FTP_BINARY, 0);
			rewind($stream);
			$ret = $stream;
		}
		if ( $conn ) ftp_close($conn);
	}
	
	return $ret;
}

/**
 * Delete a File.
 *
 * Deletes a file. It also supports FTP locations.
 *
 * @param string $filepath The full file path of the file to delete.
 * @return bool True on success, false otherwise.
 */
function sfu_unlink_for_downloader($filepath) {
	global $sfu_downloader_data;
	if ( substr($filepath, 0, 7) !== "sftp://" && substr($filepath, 0, 7) !== "ftps://" ) return @unlink($filepath);
	$ret = false;
	$ftpinfo = sfu_decode_ftpurl($filepath);
	if ( $ftpinfo["error"] ) return $ret;
	$data = $ftpinfo["data"];
	if ( substr($filepath, 0, 7) === "sftp://" ) {
		$sftp_settings = sfu_decode_settings_downloader($sfu_downloader_data['sftp_settings']);
		{
			$conn = @ssh2_connect($data["ftpdomain"], $data["port"]);
			if ( $conn && @ssh2_auth_password($conn, $data["username"], $data["password"]) ) {
				$sftp = @ssh2_sftp($conn);
				if ( $sftp ) $ret = @unlink("ssh2.sftp://".intval($sftp).$data["filepath"]);
			}
		}
	}
	else {
		$conn = @ftp_ssl_connect($data["ftpdomain"], $data["port"]);
		if ( $conn && ftp_login($conn, $data["username"], $data["password"]) ) {
			sfu_check_set_ftps_passive($conn);
			$ret = @ftp_delete($conn, $data['filepath']);
		}
		if ( $conn ) ftp_close($conn);
	}
	
	return $ret;
}

/**
 * Check and Set FTPS Passive Mode.
 *
 * It checks the plugin advanced variables to determine whether passive mode
 * must be used for FTPS operations.
 *
 * @since 5.1.5
 *
 * @redeclarable
 *
 * @param resource $conn The connection resource.
 */
function sfu_check_set_ftps_passive_downloader($conn) {
	global $sfu_downloader_data;
	$ftps_settings = sfu_decode_settings_downloader($sfu_downloader_data['ftps_settings']);
	if ( $ftps_settings["use_pasv"] === "1" ) {
		if ( $ftps_settings["use_pasvaddr"] === "0" )
			ftp_set_option($conn, FTP_USEPASVADDRESS, false);
		ftp_pasv($conn, true);
	}
}

/**
 * Validate Storage Filepath.
 *
 * It validates the filepath that was retrieved from user state storage. For the
 * moment it works only when the downloaded file is an export of the plugin's
 * data. It validates that the retrieved filepath is the PHP temp path.
 *
 * @since 4.24.12
 *
 * @param string $code The download code.
 * @param string $filepath The retrieved full file path.
 * @return bool True if validation has passed, false otherwise.
 */
function sfu_validate_storage_filepath($code, $filepath) {
	$result = false;
	if ( $code === "exportdata" ) {
		$onlypath = sfu_basedir($filepath);
		if ( substr($onlypath, -1) !== '/' ) $onlypath .= '/';
		$exportpath = sys_get_temp_dir();
		if ( substr($exportpath, -1) !== '/' ) $exportpath .= '/';
		$result = ( $onlypath === $exportpath );
	}
	return $result;
}