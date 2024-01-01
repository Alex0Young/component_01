<?php

/**
 * Definition of Various Attributes of the Plugin
 *
 * This file contains definition of shortcode and formfield attributes of the
 * plugin.
 *
 * @link /lib/sfu_attributes.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 2.1.2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Definition of Uploader Form Elements
 *
 * This function defines the elements of the plugin upload form.
 *
 * @since 2.1.2
 *
 * @return array The list of uploader form elements (components).
 */
function sfu_component_definitions() {
	$components = array(
		array(
			"id"				=> "title",
			"name"				=> __('Title', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> array("plugin/".__('Plugin', 'simple-file-upload'), "title/".__('Title', 'simple-file-upload')),
			"multiplacements"	=> false,
			"help"				=> __('A title text for the plugin', 'simple-file-upload')
		),
		array(
			"id"				=> "filename",
			"name"				=> __('Filename', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> null,
			"multiplacements"	=> false,
			"help"				=> __('It shows the name of the selected file (useful only for single file uploads).', 'simple-file-upload')
		),
		array(
			"id"				=> "selectbutton",
			"name"				=> __('Select Button', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> null,
			"multiplacements"	=> false,
			"help"				=> __('Represents the button to select the files for upload.', 'simple-file-upload')
		),
		array(
			"id"				=> "uploadbutton",
			"name"				=> __('Upload Button', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> null,
			"multiplacements"	=> false,
			"help"				=> __('Represents the button to execute the upload after some files have been selected.', 'simple-file-upload')
		),
		array(
			"id"				=> "subfolders",
			"name"				=> __('Subfolders', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> array("uploadfolder_label/".__('Upload Folder Label', 'simple-file-upload'), "subfolders/".__('Subfolders', 'simple-file-upload'), "subfolders_label/".__('Subfolders Label', 'simple-file-upload'), "subfolders_select/".__('Subfolders List', 'simple-file-upload')),
			"multiplacements"	=> false,
			"help"				=> __('Allows the user to select the upload folder from a dropdown list.', 'simple-file-upload')
		),
		array(
			"id"				=> "webcam",
			"name"				=> __('Webcam', 'simple-file-upload'),
			"mode"				=> "commercial",
			"dimensions"		=> array("webcam/".__('Webcam Box', 'simple-file-upload')),
			"multiplacements"	=> false,
			"help"				=> __('Displays video from the device\'s webcam. The user can capture and upload screenshots or video streams.', 'simple-file-upload')
		),
		array(
			"id"				=> "progressbar",
			"name"				=> __('Progressbar', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> null,
			"multiplacements"	=> false,
			"help"				=> __('Displays a simple progress bar, showing total progress of upload.', 'simple-file-upload')
		),
		array(
			"id"				=> "userdata",
			"name"				=> __('User Fields', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> array("userdata/".__('User Fields', 'simple-file-upload'), "userdata_label/".__('User Fields Label', 'simple-file-upload'), "userdata_value/".__('User Fields Value', 'simple-file-upload')),
			"multiplacements"	=> true,
			"help"				=> __('Displays additional fields that the user must fill-in together with the uploaded files.', 'simple-file-upload')
		),
		array(
			"id"				=> "consent",
			"name"				=> __('Consent', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> array("consent/".__('Consent Block', 'simple-file-upload')),
			"multiplacements"	=> false,
			"help"				=> __('Displays a checkbox asking user\'s consent for storing personal data.', 'simple-file-upload')
		),
		array(
			"id"				=> "message",
			"name"				=> __('Message', 'simple-file-upload'),
			"mode"				=> "free",
			"dimensions"		=> null,
			"multiplacements"	=> false,
			"help"				=> __('Displays a message block with information about the upload, together with any warnings or errors.', 'simple-file-upload')
		)
	);
	
	sfu_array_remove_nulls($components);
	$components = array_values($components);

	return $components;
}

/**
 * Definition of Uploader Form Attribute Categories
 *
 * This function defines the categories of the plugin uploader shortcode 
 * attributes. These categories show up as different tabs of the shortcode
 * composer.
 *
 * @since 2.1.2
 *
 * @return array The list of uploader form attribute categories.
 */
function sfu_category_definitions() {
	$cats = array(
		"general"			=> array(
			"title"				=> __('General', 'simple-file-upload'),
			"subcategories"		=> array(
				"basic_functionalities"		=> __('Basic Functionalities', 'simple-file-upload')
			) +
			array(
				"filters"					=> __('Filters', 'simple-file-upload'),
				"upload_path_files"			=> __('Upload Path and Files', 'simple-file-upload'),
				"redirection"				=> __('Redirection', 'simple-file-upload'),
				"other_admin_options"		=> __('Other Administrator Options', 'simple-file-upload')
			)
		),
		"placements"		=> array(
			"title"				=> __('Placements', 'simple-file-upload'),
			"subcategories"		=> array(
				"component_positions"		=> __('Plugin Component Positions', 'simple-file-upload')
			)
		),
		"labels"			=> array(
			"title"				=> __('Labels', 'simple-file-upload'),
			"subcategories"		=> array(
				"plugin_title"				=> __('Title', 'simple-file-upload'),
				"button_labels"				=> __('Buttons', 'simple-file-upload'),
				"upload_folder_labels"		=> __('Upload Folder', 'simple-file-upload')
			) +
			array(
				"upload_messages"			=> __('Upload Messages', 'simple-file-upload'),
				"webcam_labels"				=> __('Webcam Labels', 'simple-file-upload'),
				"other_labels"				=> __('Other Labels', 'simple-file-upload')
			)
		),
		"notifications"		=> array(
			"title"				=> __('Notifications', 'simple-file-upload'),
			"subcategories"		=> array(
				"email_notifications"		=> __('Email Notifications', 'simple-file-upload')
			)
		),
		"personaldata"		=> array(
			"title"				=> __('Personal Data', 'simple-file-upload'),
			"subcategories"		=> array(
				"general_pd_options"		=> __('General Personal Data Options', 'simple-file-upload'),
				"consent_behaviour"			=> __('Consent Behaviour', 'simple-file-upload'),
				"consent_appearance"		=> __('Consent Appearance', 'simple-file-upload')
			)
		),
		"themes" 			=> array(
			"title"				=> __('Themes', 'simple-file-upload'),
			"subcategories"		=> array(
				"mui_settings"				=> __('Material UI Settings', 'simple-file-upload')
			)
		),
		"colors"			=> array(
			"title"				=> __('Colors', 'simple-file-upload'),
			"subcategories"		=> array(
				"upload_message_colors"		=> __('Upload Message Colors', 'simple-file-upload')
			)
		),
		"dimensions"		=> array(
			"title"				=> __('Dimensions', 'simple-file-upload'),
			"subcategories"		=> array(
				"component_widths"			=> __('Plugin Component Widths', 'simple-file-upload'),
				"component_heights"			=> __('Plugin Component Heights', 'simple-file-upload')
			)
		),
		"userdata"			=> array(
			"title"				=> __('Additional Fields', 'simple-file-upload'),
			"subcategories"		=> array(
				"additional_data_fields"	=> __('Additional Data Fields', 'simple-file-upload')
			)
		),
		"interoperability"	=> array(
			"title"				=> __('Interoperability', 'simple-file-upload'),
			"subcategories"		=> array(
				"with_other_plugins"		=> __('Connection With Other Plugins', 'simple-file-upload'),
				"with_other_wp_features"	=> __('Connection With Other Wordpress Features', 'simple-file-upload'),
				"with_cloud_services"		=> __('Connection With Cloud Services', 'simple-file-upload')
			)
		),
		"webcam"			=> array(
			"title"				=> __('Webcam', 'simple-file-upload'),
			"subcategories"		=> array(
				"capture_from_webcam"		=> __('Capture from Webcam', 'simple-file-upload')
			)
		)
	);

	return $cats;
}

/**
 * Definition of Uploader Form Custom Fields
 *
 * This function defines the plugin upload form custom fields and their
 * attributes.
 *
 * @since 3.3.0
 *
 * @return array The list of upload form custom fields.
 */
function sfu_formfield_definitions() {
	//field properties have 2 parts separated by "/"; the first part determines if the property will be shown to the user (show or hide); the second part determines default value)
	//when making changes in the structure of formfield definitions, the following are affected:
	//  - sfu_admin_composer.php function sfu_shortcode_composer
	//      variable $fieldprops_basic
	//      variable $fieldprops_default
	//      variable $template
	//      variable sfu_attribute_..._typeprops
	//      variable $from_template
	//  - sfu_functions.php function sfu_parse_userdata_attribute
	//      variable $default
	//      variable $fieldprops
	//  - sfu_blocks.php function sfu_userdata_apply_template
	//      return variable
	//  - simple_file_upload_adminfuctions.js function sfu_formdata_type_changed
	//      variable field
	//  - simple_file_upload_adminfuctions.js function sfu_formdata_add_field
	//      variable field
	//  - simple_file_upload_adminfuctions.js function sfu_formdata_prepare_template
	//      variable fieldprops_basic
	//      variable template
	//  - simple_file_upload_adminfuctions.js function sfu_update_formfield_value
	//      variable part
	//  - simple_file_upload_adminfuctions.js function sfu_apply_value
	//      variable def
	//      variable fieldprops
	$formfields = array(
		array(
			"type"						=> "text",
			"type_description"			=> __('Simple Text', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "show/false",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('if a value is set, then all fields having the same value will belong to the same group', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "multitext",
			"type_description"			=> __('Multiple Lines Text', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "hide/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "hide/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('if a value is set, then all fields having the same value will belong to the same group', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "number",
			"type_description"			=> __('Number', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "show/true",
			"validate_hint"				=> __('if checked, then the number entered by the user will be checked if it is a valid number, based on the format defined, before file upload', 'simple-file-upload'),
			"typehook"					=> "show/false",
			"typehook_hint"				=> __('if checked, then only valid characters will be allowed during typing', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('if a non-empty group value is set, then another email confirmation field belonging to the same group must have the same email value', 'simple-file-upload'),
			"format"					=> "show/d",
			"format_hint"				=> __('enter a format for the number:&#10;  d for integers&#10;  f for floating point numbers&#10;the dot (.) symbol is used as a decimal separator', 'simple-file-upload')
		),
		array(
			"type"						=> "email",
			"type_description"			=> __('Email', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "show/true",
			"validate_hint"				=> __('if checked, then the email entered by the user will be checked if it is valid before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "show/0",
			"group_hint"				=> __('if a non-empty group value is set, then another email confirmation field belonging to the same group must have the same email value', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "confirmemail",
			"type_description"			=> __('Confirmation Email', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/true",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/true",
			"validate_hint"				=> __('if checked, then the confirmation email entered by the user will be checked if it is the same with the email belonging to the same group', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "hide/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "show/0",
			"group_hint"				=> __('enter a non-empty value to match this email confirmation field with another email field', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "password",
			"type_description"			=> __('Password', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/true",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "false/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the value entered by the user will be validated', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "hide/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "show/0",
			"group_hint"				=> __('if a non-empty group value is set, then another password confirmation field belonging to the same group must have the same password', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "confirmpassword",
			"type_description"			=> __('Confirmation Password', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/true",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "false/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/true",
			"validate_hint"				=> __('if checked, then the value entered by the user will be validated', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "hide/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "show/0",
			"group_hint"				=> __('if a non-empty group value is set, then another password confirmation field belonging to the same group must have the same password', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		),
		array(
			"type"						=> "checkbox",
			"type_description"			=> __('Checkbox', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then this checkbox field must be checked before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/none",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/false",
			"default_hint"				=> __('enter a default value (true or false) for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "show/",
			"data_label"				=> __('Description', 'simple-file-upload'),
			"data_hint"					=> __('enter a description for the checkbox', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('if a value is set, then all fields having the same value will belong to the same group', 'simple-file-upload'),
			"format"					=> "show/right",
			"format_hint"				=> __('define the location of the description in relation to the check box&#10;possible values are: top, right, bottom, left', 'simple-file-upload')
		),
		array(
			"type"						=> "radiobutton",
			"type_description"			=> __('Radio button', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then a radio button must be selected before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "show/",
			"data_label"				=> __('Items', 'simple-file-upload'),
			"data_hint"					=> __('enter a comma delimited list of radio button items', 'simple-file-upload'),
			"group"						=> "show/0",
			"group_hint"				=> __('all radio buttons having the same group id belong to the same group', 'simple-file-upload'),
			"format"					=> "show/",
			"format_hint"				=> __('define the location of the radio labels in relation to their radio buttons (top, right, bottom, left)&#10;and the placement of the radio buttons (horizontal, vertical)', 'simple-file-upload')
		),
		array(
			"type"						=> "date",
			"type_description"			=> __('Date', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then a date must be entered before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default date for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('enter data items', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('enter a group value', 'simple-file-upload'),
			"format"					=> "show/",
			"format_hint"				=> __('define the format of the date field as follows:&#10;  d - day of month (no leading zero)&#10;  dd - day of month (two digit)&#10;  o - day of the year (no leading zeros)&#10;  oo - day of the year (three digit)&#10;  D - day name short&#10;  DD - day name long&#10;  m - month of year (no leading zero)&#10;  mm - month of year (two digit)&#10;  M - month name short&#10;  MM - month name long&#10;  y - year (two digit)&#10;  yy - year (four digit)&#10;  @ - Unix timestamp (ms since 01/01/1970)&#10;  ! - Windows ticks (100ns since 01/01/0001)&#10;  &#39;...&#39; - literal text&#10;  &#39;&#39; - single quote&#10;  anything else - literal text&#10;the format must be in parenthesis ()', 'simple-file-upload')
		),
		array(
			"type"						=> "time",
			"type_description"			=> __('Time', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then a time must be entered before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default time for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('enter data items', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('enter a group value', 'simple-file-upload'),
			"format"					=> "show/",
			"format_hint"				=> __('define the format of the time field as follows:&#10;  H - hour with no leading 0 (24 hour)&#10;  HH - hour with leading 0 (24 hour)&#10;  h - hour with no leading 0 (12 hour)&#10;  hh - hour with leading 0 (12 hour)&#10;  m - minute with no leading 0&#10;  mm - minute with leading 0&#10;  s - second with no leading 0&#10;  ss - second with leading 0&#10;  l - milliseconds always with leading 0&#10;  c - microseconds always with leading 0&#10;  t - a or p for AM/PM&#10;  T - A or P for AM/PM&#10;  tt - am or pm for AM/PM&#10;  TT - AM or PM for AM/PM&#10;  z - timezone as defined by timezoneList&#10;  Z - timezone in Iso 8601 format (+04:45)&#10;  &#39;...&#39; - literal text&#10;the format must be in parenthesis ()', 'simple-file-upload')
		),
		array(
			"type"						=> "datetime",
			"type_description"			=> __('DateTime', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then a date and time must be entered before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default date and time for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('enter data items', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('enter a group value', 'simple-file-upload'),
			"format"					=> "show/",
			"format_hint"				=> __('define the format of the datetime field as follows:&#10;  date(dateformat) where dateformat is:&#10;    d - day of month (no leading zero)&#10;    dd - day of month (two digit)&#10;    o - day of the year (no leading zeros)&#10;    oo - day of the year (three digit)&#10;    D - day name short&#10;    DD - day name long&#10;    m - month of year (no leading zero)&#10;    mm - month of year (two digit)&#10;    M - month name short&#10;    MM - month name long&#10;    y - year (two digit)&#10;    yy - year (four digit)&#10;    @ - Unix timestamp (ms since 01/01/1970)&#10;    ! - Windows ticks (100ns since 01/01/0001)&#10;    &#39;...&#39; - literal text&#10;    &#39;&#39; - single quote&#10;    anything else - literal text&#10;  time(timeformat) where timeformat is:&#10;    H - hour with no leading 0 (24 hour)&#10;    HH - hour with leading 0 (24 hour)&#10;    h - hour with no leading 0 (12 hour)&#10;    hh - hour with leading 0 (12 hour)&#10;    m - minute with no leading 0&#10;    mm - minute with leading 0&#10;    s - second with no leading 0&#10;    ss - second with leading 0&#10;    l - milliseconds always with leading 0&#10;    c - microseconds always with leading 0&#10;    t - a or p for AM/PM&#10;    T - A or P for AM/PM&#10;    tt - am or pm for AM/PM&#10;    TT - AM or PM for AM/PM&#10;    z - timezone as defined by timezoneList&#10;    Z - timezone in Iso 8601 format (+04:45)&#10;    &#39;...&#39; - literal text', 'simple-file-upload')
		),
		array(
			"type"						=> "list",
			"type_description"			=> __('Listbox', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then a list item must be selected before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "show/",
			"data_label"				=> __('List Items', 'simple-file-upload'),
			"data_hint"					=> __('enter a comma delimited list of items', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('all items having the same group id belong to the same group', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter the format of the list', 'simple-file-upload')
		),
		array(
			"type"						=> "dropdown",
			"type_description"			=> __('Dropdown', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then an item from the dropdown list must be selected before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "show/",
			"data_label"				=> __('List Items', 'simple-file-upload'),
			"data_hint"					=> __('enter a comma delimited list of items', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('all items having the same group id belong to the same group', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter the format of the list', 'simple-file-upload')
		),
		array(
			"type"						=> "countrylist",
			"type_description"			=> __('Country List', 'simple-file-upload'),
			//label properties
			"label"						=> "",
			"label_label"				=> __('Label', 'simple-file-upload'),
			"label_hint"				=> __('enter the label that will be shown next to the field', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "show/false",
			"required_hint"				=> __('if checked, then an item from the dropdown list must be selected before file upload', 'simple-file-upload'),
			"donotautocomplete"			=> "show/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will not be autocompleted by browsers', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "show/left",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "show/right",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "show/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "show/",
			"data_label"				=> __('Suggested Items', 'simple-file-upload'),
			"data_hint"					=> __('enter a comma delimited list of suggested countries that will be shown on top', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('all items having the same group id belong to the same group', 'simple-file-upload'),
			"format"					=> "show/",
			"format_hint"				=> __('format how each country will be shown in the list&#10;the attributes &#39;code&#39;, &#39;label&#39; and &#39;phone&#39; can be used&#10;if format starts with &#39;flag&#39; then the flag of the country will also be shown when Material UI theme is active', 'simple-file-upload')
		),
		array(
			"type"						=> "honeypot",
			"type_description"			=> __('Hidden Honeypot', 'simple-file-upload'),
			//label properties
			"label"						=> "website",
			"label_label"				=> __('Name', 'simple-file-upload'),
			"label_hint"				=> __('enter the name of the honeypot field; it must be a value that bots can easily recognize, like \'website\' or \'URL\'', 'simple-file-upload'),
			//checkbox properties
			"required"					=> "hide/false",
			"required_hint"				=> __('if checked, then this field must have a non-empty value for the file to be uploaded', 'simple-file-upload'),
			"donotautocomplete"			=> "hide/true",
			"donotautocomplete_hint"	=> __('if checked, then the field will notify the browsers not to fill it with autocomplete data when the plugin is reloaded', 'simple-file-upload'),
			"validate"					=> "hide/false",
			"validate_hint"				=> __('if checked, then the field value entered by the user will be validated before file upload', 'simple-file-upload'),
			"typehook"					=> "hide/false",
			"typehook_hint"				=> __('if checked, then text suggestions will be shown below the field as the user types more text inside', 'simple-file-upload'),
			//dropdown properties
			"labelposition"				=> "hide/none",
			"labelposition_hint"		=> __('select the position of the field&#39;s label; the position is relative to the field', 'simple-file-upload'),
			"hintposition"				=> "hide/none",
			"hintposition_hint"			=> __('select the position of the hint that will be shown to notify the user that something is wrong&#10;the position is relative to the field', 'simple-file-upload'),
			//text properties
			"default"					=> "hide/",
			"default_hint"				=> __('enter a default value for the field or leave it empty if you do not want a default value', 'simple-file-upload'),
			"data"						=> "hide/",
			"data_label"				=> __('Data', 'simple-file-upload'),
			"data_hint"					=> __('complete a list of values to be shown to the user', 'simple-file-upload'),
			"group"						=> "hide/",
			"group_hint"				=> __('if a value is set, then all fields having the same value will belong to the same group', 'simple-file-upload'),
			"format"					=> "hide/",
			"format_hint"				=> __('enter a format to format user selection', 'simple-file-upload')
		)
	);
	
	return $formfields;
}

/**
 * Definition of Uploader Form Attributes
 *
 * This function defines the plugin uploader shortcode attributes.
 *
 * @since 2.1.2
 *
 * @return array The list of uploader form attributes.
 */
function sfu_attribute_definitions() {
	$defs = array(
		array(
			"name"		=> __('Widget ID', 'simple-file-upload'),
			"attribute"	=> "widgetid",
			"type"		=> "hidden",
			"validator"	=> "widgetid",
			"listitems"	=> null,
			"value"		=> "",
			"mode"		=> "free",
			"category"	=> "",
			"subcategory"	=> "basic",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> ""
		),
		array(
			"name"		=> __('Plugin ID', 'simple-file-upload'),
			"attribute"	=> "uploadid",
			"type"		=> "integer",
			"validator"	=> "integer+",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_UPLOADID"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The unique id of each shortcode. When you have many shortcodes of this plugin in the same page, then you must use different id for each one.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Single Button Operation', 'simple-file-upload'),
			"attribute"	=> "singlebutton",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_SINGLEBUTTON"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> array("!uploadbutton"),
			"variables"	=> null,
			"help"		=> __('When it is activated, no Upload button will be shown, but upload will start automatically as soon as files are selected.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Upload Path', 'simple-file-upload'),
			"attribute"	=> "uploadpath",
			"type"		=> "ltext",
			"validator"	=> "path",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_UPLOADPATH"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%userid%", "%username%", "%blogid%", "%pageid%", "%pagetitle%", "%userdataXXX%"),
			"help"		=> __('This is the folder where the files will be uploaded. The path is relative to wp-contents folder of your Wordpress website. The path can be dynamic by including variables such as %%username%% or %%blogid%%. Please check Documentation on how to use variables inside uploadpath.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Plugin Fit Mode', 'simple-file-upload'),
			"attribute"	=> "fitmode",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("fixed/".__('Fixed', 'simple-file-upload'), "responsive/".__('Responsive', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_FITMODE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('This defines how the plugin\'s elements will fit inside the page/post. If it is set to fixed, then the plugin\'s element positions will remain fixed no matter the width of the container page/post. If it is set to responsive, then the plugin\'s elements will wrap to fit the width of the container page/post.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Allow No File', 'simple-file-upload'),
			"attribute"	=> "allownofile",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_ALLOWNOFILE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('When it is activated a user can submit the upload form even if a file is not selected.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Reset Form Mode', 'simple-file-upload'),
			"attribute"	=> "resetmode",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("always/".__('Always', 'simple-file-upload'), "onsuccess/".__('On Success', 'simple-file-upload'), "never/".__('Never', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_RESETMODE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "basic_functionalities",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines whether the form will be reset after upload; \'always\' means that it will be reset in any case, \'onsuccess\' means that it will be reset only if upload was successful, \'never\' means that it will never be reset.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Upload Roles', 'simple-file-upload'),
			"attribute"	=> "uploadrole",
			"type"		=> "rolelist",
			"validator"	=> "text",
			"listitems"	=> array("default_administrator"),
			"value"		=> SFU_VAR("SFU_UPLOADROLE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "filters",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Defines the categories (roles) of users allowed to upload files. Multiple selections can be made. If \'Select All\' is checked, then all logged users can upload files. If \'Include Guests\' is checked, then guests (not logged users) can also upload files. Default value is \'all,guests\'.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Allowed File Extensions', 'simple-file-upload'),
			"attribute"	=> "uploadpatterns",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_UPLOADPATTERNS"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "filters",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Defines the allowed file extensions. Multiple extentions can be defined, separated with comma (,).', 'simple-file-upload')
		),
		array(
			"name"		=> __('Allowed File Size', 'simple-file-upload'),
			"attribute"	=> "maxsize",
			"type"		=> "float",
			"validator"	=> "float",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MAXSIZE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "filters",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Defines the allowed file size in MBytes. Files larger than maxsize will not be uploaded. Floating point numbers can be used (e.g. \'2.5\').', 'simple-file-upload')
		),
		array(
			"name"		=> __('Create Upload Path', 'simple-file-upload'),
			"attribute"	=> "createpath",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_CREATEPATH"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If activated then the plugin will attempt to create the upload path, if it does not exist.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Do Not Change Filename', 'simple-file-upload'),
			"attribute"	=> "forcefilename",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FORCEFILENAME"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The plugin by default will modify the filename if it contains invalid or non-english characters. By enabling this attribute the plugin will not change the filename.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Folder Access Method', 'simple-file-upload'),
			"attribute"	=> "accessmethod",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("normal/".__('Normal', 'simple-file-upload'), "*ftp/".__('FTP', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_ACCESSMETHOD"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> array("ftpinfo", "userftpdomain", "ftppassivemode", "ftpfilepermissions"),
			"variables"	=> null,
			"help"		=> __('Some times files cannot be uploaded to the upload folder because of read/write permissions. A workaround is to use ftp to transfer the files, however ftp credentials must be declared, so use carefully and only if necessary.', 'simple-file-upload')
		),
		array(
			"name"		=> __('FTP Access Credentials', 'simple-file-upload'),
			"attribute"	=> "ftpinfo",
			"type"		=> "ftpinfo",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FTPINFO"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "accessmethod",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If FTP access method is selected, then FTP credentials must be declared here, in the form username:password@ftpdomain:port, e.g. myusername:mypass@ftpdomain.com:80. Port can be ommitted. The user can select Secure FTP (SFTP) by putting the prefix \'s\' before the port number, e.g. myusername:mypass@ftpdomain.com:s22, or FTP over TLS (FTPS) by putting the suffix \'s\' after the port number, e.g. myusername:mypass@ftpdomain.com:21s (in this case a port number must be defined).', 'simple-file-upload')
		),
		array(
			"name"		=> __('Use FTP Domain', 'simple-file-upload'),
			"attribute"	=> "useftpdomain",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_USEFTPDOMAIN"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "accessmethod",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If FTP access method is selected, then sometimes the FTP domain is different than the domain of your Wordpress installation. In this case, enable this attribute if upload of files is not successful.', 'simple-file-upload')
		),
		array(
			"name"		=> __('FTP Passive Mode', 'simple-file-upload'),
			"attribute"	=> "ftppassivemode",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FTPPASSIVEMODE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "accessmethod",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If files fail to upload to the ftp domain then switching to passive FTP mode may solve the problem.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Permissions of Uploaded File', 'simple-file-upload'),
			"attribute"	=> "ftpfilepermissions",
			"type"		=> "text",
			"validator"	=> "integer",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FTPFILEPERMISSIONS"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "accessmethod",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Force the uploaded files to have specific permissions. This is a 4-digit octal number, e.g. 0777. If left empty, then the ftp server will define the permissions.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Show Upload Folder Path', 'simple-file-upload'),
			"attribute"	=> "showtargetfolder",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_SHOWTARGETFOLDER"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> array("targetfolderlabel"),
			"variables"	=> null,
			"help"		=> __('It defines if a label with the upload directory will be shown.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Select Subfolder', 'simple-file-upload'),
			"attribute"	=> "askforsubfolders",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_ASKFORSUBFOLDERS"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> array("subfoldertree", "subfolderlabel"),
			"variables"	=> null,
			"help"		=> __('If enabled then user can select the upload folder from a drop down list. The list is defined in subfoldertree attribute. The folder paths are relative to the path defined in uploadpath.', 'simple-file-upload')
		),
		array(
			"name"		=> __('List of Subfolders', 'simple-file-upload'),
			"attribute"	=> "subfoldertree",
			"type"		=> "folderlist",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_SUBFOLDERTREE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "askforsubfolders",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The list of folders a user can select. Please see documentation on how to create the list of folders. If \'Auto-populate list\' is selected, then the list will be filled automatically with the first-level subfolders inside the directory defined by uploadpath. If \'List is editable\' is selected, then the user will have the capability to type the subfolder and filter the subfolder list and/or define a new subfolder.', 'simple-file-upload')
		),
		array(
			"name"		=> __('File Duplicates Policy', 'simple-file-upload'),
			"attribute"	=> "duplicatespolicy",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("overwrite/".__('Overwrite', 'simple-file-upload'), "reject/".__('Reject', 'simple-file-upload'), "*maintain both/".__('Maintain Both', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_DUBLICATESPOLICY"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "",
			"dependencies"	=> array("uniquepattern"),
			"variables"	=> null,
			"help"		=> __('It determines what happens when an uploaded file has the same name with an existing file. The uploaded file can overwrite the existing one, be rejected or both can be kept by renaming the uploaded file according to a rule defined in uniquepattern attribute.', 'simple-file-upload')
		),
		array(
			"name"		=> __('File Rename Rule', 'simple-file-upload'),
			"attribute"	=> "uniquepattern",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("index/".__('Index', 'simple-file-upload'), "datetimestamp/".__('Datetime Stamp', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_UNIQUEPATTERN"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "upload_path_files",
			"parent"	=> "duplicatespolicy",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If duplicatespolicy is set to \'maintain both\', then this rule defines how the uploaded file will be renamed, in order not to match an existing file. An incremental index number or a datetime stamp can be included in the uploaded file name to make it unique.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Redirect after Upload', 'simple-file-upload'),
			"attribute"	=> "redirect",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_REDIRECT"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "redirection",
			"parent"	=> "",
			"dependencies"	=> array("redirectlink"),
			"variables"	=> null,
			"help"		=> __('If enabled, the user will be redirected to a url defined in redirectlink attribute upon successful upload of all the files.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Redirection URL', 'simple-file-upload'),
			"attribute"	=> "redirectlink",
			"type"		=> "ltext",
			"validator"	=> "link",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_REDIRECTLINK"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "redirection",
			"parent"	=> "redirect",
			"dependencies"	=> null,
			"variables"	=> array("%filename%", "%username%"),
			"help"		=> __('This is the redirect URL. The URL can be dynamic by using variables. Please see Documentation on how to use variables inside attributes.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Show Detailed Admin Messages', 'simple-file-upload'),
			"attribute"	=> "adminmessages",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_ADMINMESSAGES"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "other_admin_options",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then more detailed messages about upload operations will be shown to administrators for debugging or error detection.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Block Themes Compatibility Mode', 'simple-file-upload'),
			"attribute"	=> "blockcompatibility",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("auto/".__('Auto', 'simple-file-upload'), "on/".__('ON', 'simple-file-upload'), "off/".__('OFF', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_BLOCKCOMPATIBILITY"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "other_admin_options",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It determines the compatibility mode for block themes. If \'auto\' is selected the plugin will auto-detect if the theme is block based and will adapt its output accordingly. If \'on\' is selected the plugin will always consider that the theme is block based. If \'off\' is selected there will be no adaptation for block based themes.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Disable AJAX', 'simple-file-upload'),
			"attribute"	=> "forceclassic",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FORCECLASSIC"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "other_admin_options",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If AJAX is disabled, then upload of files will be performed using HTML forms, meaning that page will refresh to complete the upload. Use it in case that AJAX is causing problems with your page (although the plugin has an auto-detection feature for checking if user\'s browser supports AJAX or not).', 'simple-file-upload')
		),
		array(
			"name"		=> __('Test Mode', 'simple-file-upload'),
			"attribute"	=> "testmode",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_TESTMODE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "other_admin_options",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then the plugin will be shown in test mode, meaning that all selected features will be shown but no upload will be possible. Use it to review how the plugin looks like and style it according to your needs.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Debug Mode', 'simple-file-upload'),
			"attribute"	=> "debugmode",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_DEBUGMODE"),
			"mode"		=> "free",
			"category"	=> "general",
			"subcategory"	=> "other_admin_options",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then the plugin will show to administrators any internal PHP warnings and errors generated during the upload process inside the message box.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Plugin Component Positions', 'simple-file-upload'),
			"attribute"	=> "placements",
			"type"		=> "placements",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_PLACEMENTS"),
			"mode"		=> "free",
			"category"	=> "placements",
			"subcategory"	=> "component_positions",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the positions of the selected plugin components. Drag the components from the right pane and drop them to the left one to define your own component positions.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Plugin Title', 'simple-file-upload'),
			"attribute"	=> "uploadtitle",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_UPLOADTITLE,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "plugin_title",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('A text representing the title of the plugin.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Select Button Caption', 'simple-file-upload'),
			"attribute"	=> "selectbutton",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_SELECTBUTTON,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "button_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The caption of the button that selects the files for upload.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Upload Button Caption', 'simple-file-upload'),
			"attribute"	=> "uploadbutton",
			"type"		=> "text",
			"validator"	=> "htmltext",
			"listitems"	=> null,
			"value"		=> SFU_UPLOADBUTTON,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "button_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The caption of the button that starts the upload.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Upload Folder Label', 'simple-file-upload'),
			"attribute"	=> "targetfolderlabel",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_TARGETFOLDERLABEL"),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_folder_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('This is the label before the upload folder path, if the path is selected to be shown using the showtargetfolder attribute.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Select Subfolder Label', 'simple-file-upload'),
			"attribute"	=> "subfolderlabel",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_SUBFOLDERLABEL"),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_folder_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('This is the label of the subfolder dropdown list. It is active when askforsubfolders attribute is on.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Success Upload Message', 'simple-file-upload'),
			"attribute"	=> "successmessage",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> sfu_unesc_percent(SFU_SUCCESSMESSAGE),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_messages",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%filename%", "%filepath%"),
			"help"		=> __('This is the message that will be shown for every file that has been uploaded successfully.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Warning Upload Message', 'simple-file-upload'),
			"attribute"	=> "warningmessage",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> sfu_unesc_percent(SFU_WARNINGMESSAGE),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_messages",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%filename%", "%filepath%"),
			"help"		=> __('This is the message that will be shown for every file that has been uploaded with warnings.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Error Upload Message', 'simple-file-upload'),
			"attribute"	=> "errormessage",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> sfu_unesc_percent(SFU_ERRORMESSAGE),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_messages",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%filename%", "%filepath%"),
			"help"		=> __('This is the message that will be shown for every file that has failed to upload.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Wait Upload Message', 'simple-file-upload'),
			"attribute"	=> "waitmessage",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> sfu_unesc_percent(SFU_WAITMESSAGE),
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "upload_messages",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%filename%", "%filepath%"),
			"help"		=> __('This is the message that will be shown while file is uploading.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Upload Media Button Caption', 'simple-file-upload'),
			"attribute"	=> "uploadmediabutton",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_UPLOADMEDIABUTTON,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "webcam_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The caption of the button that starts the upload when media capture from the webcam has been activated.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Video Filename', 'simple-file-upload'),
			"attribute"	=> "videoname",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VIDEONAME,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "webcam_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%userid%", "%username%", "%blogid%", "%pageid%", "%pagetitle%", "%userdataXXX%"),
			"help"		=> __('This is the file name of the captured video file.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Image Filename', 'simple-file-upload'),
			"attribute"	=> "imagename",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_IMAGENAME,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "webcam_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> array("%userid%", "%username%", "%blogid%", "%pageid%", "%pagetitle%", "%userdataXXX%"),
			"help"		=> __('This is the file name of the captured image file.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Required Fields Suffix', 'simple-file-upload'),
			"attribute"	=> "requiredlabel",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_USERDATA_REQUIREDLABEL,
			"mode"		=> "free",
			"category"	=> "labels",
			"subcategory"	=> "other_labels",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('This is the keyword that shows up next to user field labels in order to denote that they are required.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Notify by Email', 'simple-file-upload'),
			"attribute"	=> "notify",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_NOTIFY"),
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "",
			"dependencies"	=> array("notifyrecipients", "notifysubject", "notifymessage", "notifyheaders", "attachfile"),
			"variables"	=> null,
			"help"		=> __('If activated then email will be sent to inform about successful file uploads.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Email Recipients', 'simple-file-upload'),
			"attribute"	=> "notifyrecipients",
			"type"		=> "mtext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_NOTIFYRECIPIENTS"),
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "notify",
			"dependencies"	=> null,
			"variables"	=> array("%useremail%", "%userdataXXX%", "%n%", "%dq%"),
			"help"		=> __('Defines the recipients of the email notification. Can be dynamic by using variables. Please check Documentation on how to use variables in atributes.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Email Headers', 'simple-file-upload'),
			"attribute"	=> "notifyheaders",
			"type"		=> "mtext",
			"validator"	=> "emailheaders",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_NOTIFYHEADERS"),
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "notify",
			"dependencies"	=> null,
			"variables"	=> array("%n%", "%dq%"),
			"help"		=> __('Defines additional email headers, in case you want to sent an HTML message, or use Bcc list, or use a different From address and name or other more advanced email options.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Email Subject', 'simple-file-upload'),
			"attribute"	=> "notifysubject",
			"type"		=> "ltext",
			"validator"	=> "emailsubject",
			"listitems"	=> null,
			"value"		=> SFU_NOTIFYSUBJECT,
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "notify",
			"dependencies"	=> null,
			"variables"	=> array("%username%", "%useremail%", "%filename%", "%filepath%", "%blogid%", "%pageid%", "%pagetitle%", "%userdataXXX%", "%dq%"),
			"help"		=> __('Defines the email subject. Can be dynamic by using variables. Please check Documentation on how to use variables in atributes.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Email Body', 'simple-file-upload'),
			"attribute"	=> "notifymessage",
			"type"		=> "mtext",
			"validator"	=> "emailbody",
			"listitems"	=> null,
			"value"		=> sfu_unesc_percent(SFU_NOTIFYMESSAGE),
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "notify",
			"dependencies"	=> null,
			"variables"	=> array("%username%", "%useremail%", "%filename%", "%filepath%", "%blogid%", "%pageid%", "%pagetitle%", "%userdataXXX%", "%n%", "%dq%"),
			"help"		=> __('Defines the email body. Can be dynamic by using variables. Please check Documentation on how to use variables in atributes.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Attach Uploaded Files', 'simple-file-upload'),
			"attribute"	=> "attachfile",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_ATTACHFILE"),
			"mode"		=> "free",
			"category"	=> "notifications",
			"subcategory"	=> "email_notifications",
			"parent"	=> "notify",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If activated, then uploaded files will be included in the notification email as attachments. Please use carefully.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Ask for Consent', 'simple-file-upload'),
			"attribute"	=> "askconsent",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_ASKCONSENT"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "general_pd_options",
			"parent"	=> "",
			"dependencies"	=> array("personaldatatypes"),
			"variables"	=> null,
			"help"		=> __('If activated, then consent from users will be asked for storing their personal data. If users do not give consent, then their data will not be stored in the database, they will only be included in the notification email, if email notifications are active.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Personal Data Types', 'simple-file-upload'),
			"attribute"	=> "personaldatatypes",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("userdata/".__('Userdata', 'simple-file-upload'), "userdata and files/".__('Userdata and files', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_PERSONALDATATYPES"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "general_pd_options",
			"parent"	=> "askconsent",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Determines which data are considered as personal data. By default only userdata are considered as personal data. If the 2nd option is selected, then files will also be considered as personal data. This means that if the users do not give their consent, then the files will not be uploaded on the website, they will only be inluded in the notification email as attachments, if email notifications are active.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Do Not Remember Consent Answer', 'simple-file-upload'),
			"attribute"	=> "notrememberconsent",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_NOTREMEMBERCONSENT"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_behaviour",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If activated the plugin will not remember the consent answer provided by the user and the consent question will always show.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Consent Denial Rejects Upload', 'simple-file-upload'),
			"attribute"	=> "consentrejectupload",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_CONSENTREJECTUPLOAD"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_behaviour",
			"parent"	=> "",
			"dependencies"	=> array("consentrejectmessage"),
			"variables"	=> null,
			"help"		=> __('If activated and user has denied consent then the upload will be rejected. If deactivated, then the upload will continue regardless of consent answer.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Reject Message', 'simple-file-upload'),
			"attribute"	=> "consentrejectmessage",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_CONSENTREJECTMESSAGE,
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_behaviour",
			"parent"	=> "consentrejectupload",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the message that will appear to the user if upload cannot continue due to consent denial.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Consent Format', 'simple-file-upload'),
			"attribute"	=> "consentformat",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("checkbox/".__('Checkbox', 'simple-file-upload'), "radio/".__('Radio', 'simple-file-upload'), "prompt/".__('Prompt', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_CONSENTFORMAT"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_appearance",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Determines how consent question will appear to the user. If \'checkbox\' is selected then a checkbox will appear inside the upload form which the user needs to tick. If \'radio\' is selected then a radio button with \'Yes\' and \'No\' answers will appear inside the form (this makes sure that the user will select something after all. If \'prompt\' is selected then a dialog will appear on the user when pressing the upload button asking for consent.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Preselected Answer', 'simple-file-upload'),
			"attribute"	=> "consentpreselect",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("none/".__('None', 'simple-file-upload'), "yes/".__('Yes', 'simple-file-upload'), "no/".__('No', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_CONSENTPRESELECT"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_appearance",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Determines whether a default answer will be selected.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Consent Question for Checkbox', 'simple-file-upload'),
			"attribute"	=> "consentquestion",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_CONSENTQUESTION,
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_appearance",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Defines the question that will appear to the user next to the checkbox, or radio buttons or inside the prompt dialog. If a word starting and ending with semicolon (:) is added in the question, e.g. :link:, then it will be replaced by a link defined in \'Consent Disclaimer Link\' attribute. This way a link to a disclaimer can be added.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Consent Disclaimer Link', 'simple-file-upload'),
			"attribute"	=> "consentdisclaimer",
			"type"		=> "ltext",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_CONSENTDISCLAIMER"),
			"mode"		=> "free",
			"category"	=> "personaldata",
			"subcategory"	=> "consent_appearance",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('Defines a link that displays a disclaimer to the user if the user presses the relevant link that is included inside the consent question.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Enable Material UI', 'simple-file-upload'),
			"attribute"	=> "materialui",
			"type"		=> "onoff",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MATERIALUI"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "",
			"dependencies"	=> array( "muiprimarycolor", "muisecondarycolor", "muierrorcolor", "muioverridecssmethod" ),
			"variables"	=> null,
			"help"		=> __('If enabled the upload form will use Material UI components. Default is false.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Material UI Primary Color', 'simple-file-upload'),
			"attribute"	=> "muiprimarycolor",
			"type"		=> "coloralpha",
			"validator"	=> "rgbacolors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MUIPRIMARYCOLOR"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "materialui",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The Material UI theme primary color.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Material UI Text Color', 'simple-file-upload'),
			"attribute"	=> "muitextcolor",
			"type"		=> "coloralpha",
			"validator"	=> "rgbacolors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MUITEXTCOLOR"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "materialui",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The Material UI theme text primary color.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Material UI Error Color', 'simple-file-upload'),
			"attribute"	=> "muierrorcolor",
			"type"		=> "coloralpha",
			"validator"	=> "rgbacolors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MUIERRORCOLOR"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "materialui",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The Material UI theme error color.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Material UI Dark Mode', 'simple-file-upload'),
			"attribute"	=> "muidarkmode",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MUIDARKMODE"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "materialui",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled Material UI will turn to dark theme.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Override CSS Method', 'simple-file-upload'),
			"attribute"	=> "muioverridecssmethod",
			"type"		=> "hidden",
			"validator"	=> "listitem",
			"listitems"	=> array("strongstyles-selected/".__('Strong Styles To Selected', 'simple-file-upload'), "strongstyles-all/".__('Strong Styles To All', 'simple-file-upload'), "layers/".__('Layers', 'simple-file-upload'), "shadow-dom/".__('Shadow DOM', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_MUIOVERRIDECSSMETHOD"),
			"mode"		=> "free",
			"category"	=> "themes",
			"subcategory"	=> "mui_settings",
			"parent"	=> "materialui",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('The Material UI components require specific CSS. However the theme\'s and other loaded styles may override them, causing the components not to show correctly. The plugin uses some methods to override the loaded styles. The first method, \'strongstyles-selected\', makes the CSS selectors of some Material UI styles more specific. The second method, \'strongstyles-all\', makes the CSS selectors of all Material UI styles more specific. The third method, \'layers\' uses CSS cascading layers to increase the precendence of Material UI styles. The fourth method puts all Material UI components and their styles in Shadow DOM.', 'simple-file-upload')
		),
		array(
			"name"		=> "Success Upload Message Color",
			"attribute"	=> "successmessagecolor",
			"type"		=> "hidden",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_SUCCESSMESSAGECOLOR,
			"mode"		=> "free",
			"category"	=> "colors",
			"subcategory"	=> "upload_message_colors",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> "It defines the color of the success message. This attribute has been replaced by successmessagecolors, however it is kept here for backward compatibility."
		),
		array(
			"name"		=> __('Success Message Colors', 'simple-file-upload'),
			"attribute"	=> "successmessagecolors",
			"type"		=> "color-triplet",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_SUCCESSMESSAGECOLORS"),
			"mode"		=> "free",
			"category"	=> "colors",
			"subcategory"	=> "upload_message_colors",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the text, background and border color of the success message.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Warning Message Colors', 'simple-file-upload'),
			"attribute"	=> "warningmessagecolors",
			"type"		=> "color-triplet",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WARNINGMESSAGECOLORS"),
			"mode"		=> "free",
			"category"	=> "colors",
			"subcategory"	=> "upload_message_colors",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the text, background and border color of the warning message.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Fail Message Colors', 'simple-file-upload'),
			"attribute"	=> "failmessagecolors",
			"type"		=> "color-triplet",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FAILMESSAGECOLORS"),
			"mode"		=> "free",
			"category"	=> "colors",
			"subcategory"	=> "upload_message_colors",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the text, background and border color of the fail (error) message.', 'simple-file-upload')
		),
		array(
			"name"		=> "Wait Message Colors",
			"attribute"	=> "waitmessagecolors",
			"type"		=> "hidden",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WAITMESSAGECOLORS"),
			"mode"		=> "free",
			"category"	=> "colors",
			"subcategory"	=> "upload_message_colors",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> "It defines the text, background and border color of the wait message."
		),
		array(
			"name"		=> __('Plugin Component Widths', 'simple-file-upload'),
			"attribute"	=> "widths",
			"type"		=> "dimensions",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WIDTHS"),
			"mode"		=> "free",
			"category"	=> "dimensions",
			"subcategory"	=> "component_widths",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the widths of the selected plugin components.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Plugin Component Heights', 'simple-file-upload'),
			"attribute"	=> "heights",
			"type"		=> "dimensions",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_HEIGHTS"),
			"mode"		=> "free",
			"category"	=> "dimensions",
			"subcategory"	=> "component_heights",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the heights of the selected plugin components.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Include Additional Data Fields', 'simple-file-upload'),
			"attribute"	=> "userdata",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_USERDATA"),
			"mode"		=> "free",
			"category"	=> "userdata",
			"subcategory"	=> "additional_data_fields",
			"parent"	=> "",
			"dependencies"	=> array("userdatalabel"),
			"variables"	=> null,
			"help"		=> __('If enabled, then user can send additional information together with uploaded files (e.g. name, email etc), defined in userdatalabel attribute.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Additional Data Fields', 'simple-file-upload'),
			"attribute"	=> "userdatalabel",
			"type"		=> "formfields",
			"validator"	=> "text",
			"listitems"	=> sfu_formfield_definitions(),
			"value"		=> SFU_USERDATALABEL,
			"mode"		=> "free",
			"category"	=> "userdata",
			"subcategory"	=> "additional_data_fields",
			"parent"	=> "userdata",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the labels of the additional data fields and whether they are required or not.', 'simple-file-upload')
		),
		array(
			"name"		=> __('WP Filebase Plugin Connection', 'simple-file-upload'),
			"attribute"	=> "filebaselink",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_FILEBASELINK"),
			"mode"		=> "free",
			"category"	=> "interoperability",
			"subcategory"	=> "with_other_plugins",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then the WP Filebase Plugin will be informed about new file uploads.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Add Uploaded Files To Media', 'simple-file-upload'),
			"attribute"	=> "medialink",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MEDIALINK"),
			"mode"		=> "free",
			"category"	=> "interoperability",
			"subcategory"	=> "with_other_wp_features",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then the uploaded files will be added to the Media library of your Wordpress website. Please note that the upload path must be inside the wp-content/uploads directory (which is the default upload path).', 'simple-file-upload')
		),
		array(
			"name"		=> __('Attach Uploaded Files To Post', 'simple-file-upload'),
			"attribute"	=> "postlink",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_POSTLINK"),
			"mode"		=> "free",
			"category"	=> "interoperability",
			"subcategory"	=> "with_other_wp_features",
			"parent"	=> "",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled then the uploaded files will be added to the current post as attachments. Please note that the upload path must be inside the wp-content/uploads directory (which is the default upload path).', 'simple-file-upload')
		),
		array(
			"name"		=> __('Enable Webcam', 'simple-file-upload'),
			"attribute"	=> "webcam",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WEBCAM"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "",
			"dependencies"	=> array("webcamselfile", "webcammode", "audiocapture", "videowidth", "videoheight", "videoaspectratio", "videoframerate", "camerafacing", "webcamstartoff", "webcamswitch", "maxrecordtime", "uploadmediabutton", "videoname", "imagename", "webcambg"),
			"variables"	=> null,
			"help"		=> __('This enables capturing of video or still pictures from the computer\'s webcam. It is not supported by all browsers yet.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Allow File Selection', 'simple-file-upload'),
			"attribute"	=> "webcamselfile",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WEBCAMSELFILE"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('When webcam mode is enabled, the user can only capture video or images from the webcam. If this attribute is enabled, the user can also select an image file using the Select File button. The selected file will be previewed in the capture box.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Capture Mode', 'simple-file-upload'),
			"attribute"	=> "webcammode",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("capture video/".__('Capture Video', 'simple-file-upload'), "take photos/".__('Take Photos', 'simple-file-upload'), "both/".__('Both', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_WEBCAMMODE"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the webcam capture mode. The webcam can either capture video, still photos or both.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Capture Audio', 'simple-file-upload'),
			"attribute"	=> "audiocapture",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_AUDIOCAPTURE"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines whether audio will be captured together with video from the webcam.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Video Width', 'simple-file-upload'),
			"attribute"	=> "videowidth",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_VIDEOWIDTH"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It requests a preferable video width for the webcam. The plugin will try to match this setting as close as possible depending on webcam capabilities.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Video Height', 'simple-file-upload'),
			"attribute"	=> "videoheight",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_VIDEOHEIGHT"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It requests a preferable video height for the webcam. The plugin will try to match this setting as close as possible depending on webcam capabilities.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Video Aspect Ratio', 'simple-file-upload'),
			"attribute"	=> "videoaspectratio",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_VIDEOASPECTRATIO"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It requests a preferable video aspect ratio for the webcam. The plugin will try to match this setting as close as possible depending on webcam capabilities.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Video Frame Rate', 'simple-file-upload'),
			"attribute"	=> "videoframerate",
			"type"		=> "text",
			"validator"	=> "text",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_VIDEOFRAMERATE"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It requests a preferable video frame rate for video recording. The plugin will try to match this setting as close as possible depending on webcam capabilities.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Camera Facing Mode', 'simple-file-upload'),
			"attribute"	=> "camerafacing",
			"type"		=> "radio",
			"validator"	=> "listitem",
			"listitems"	=> array("any/".__('Any', 'simple-file-upload'), "front/".__('Front', 'simple-file-upload'), "back/".__('Back', 'simple-file-upload')),
			"value"		=> SFU_VAR("SFU_CAMERAFACING"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines if the front or back camera will be preferred (for mobile devices with 2 cameras). The plugin will try to match this setting depending on webcam capabilities.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Start Camera Off', 'simple-file-upload'),
			"attribute"	=> "webcamstartoff",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WEBCAMSTARTOFF"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled the camera will initially be off.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Switch Camera Button', 'simple-file-upload'),
			"attribute"	=> "webcamswitch",
			"type"		=> "onoff",
			"validator"	=> "onoff",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WEBCAMSWITCH"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('If enabled a button will show up at the top-left corner of the capture box, for switching between front and back camera.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Max Record Time', 'simple-file-upload'),
			"attribute"	=> "maxrecordtime",
			"type"		=> "integer",
			"validator"	=> "integer",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_MAXRECORDTIME"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the maximum time of video recording (in seconds). If it is set to -1, then there is no time limit.', 'simple-file-upload')
		),
		array(
			"name"		=> __('Background Color', 'simple-file-upload'),
			"attribute"	=> "webcambg",
			"type"		=> "color",
			"validator"	=> "colors",
			"listitems"	=> null,
			"value"		=> SFU_VAR("SFU_WEBCAMBG"),
			"mode"		=> "free",
			"category"	=> "webcam",
			"subcategory"	=> "capture_from_webcam",
			"parent"	=> "webcam",
			"dependencies"	=> null,
			"variables"	=> null,
			"help"		=> __('It defines the background color of the webcam capture box.', 'simple-file-upload')
		),
		null
	);
	
	sfu_array_remove_nulls($defs);
	$defs = array_values($defs);
	

	return $defs;
}

