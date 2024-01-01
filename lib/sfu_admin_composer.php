<?php

/**
 * Shortcode Composer Page
 *
 * This file contains functions related to the shortcode composer page of the
 * plugin. The shortcode composer is a visual editor of the plugin's shortcodes
 * so that they can be configured easily by administrators.
 *
 * @link /lib/sfu_admin_composer.php
 *
 * @package Simple Upload Plugin
 * @subpackage Core Components
 * @since 2.4.1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Display the Shortcode Composer.
 *
 * This function displays the shortcode composer for a specific shortcode.
 *
 * @since 2.1.2
 *
 * @param string|array $data Optional. If this function was called for an
 *        existing shortcode, this param holds data of the shortcode. If it was
 *        called for a new shortcode, it contains an empty string.
 * @param string $shortcode_tag Optional. The shortcode tag.
 * @param string $referer Optional. The page that called this function.
 *
 * @return string The HTML output of the shortcode composer.
 */
function sfu_shortcode_composer($data = '', $shortcode_tag = 'simple_file_upload', $referer = 'page') {
	global $wp_roles;
	$siteurl = site_url();
	
	$is_admin = current_user_can( 'manage_options' );
	
	$plugin_options = sfu_decode_plugin_options(get_option( "simple_file_upload_options" ));
	$components = sfu_component_definitions();
	if ( $shortcode_tag == 'simple_file_upload' ) {
		$plugin_title = "Uploader";
		$cats = sfu_category_definitions();
		$defs = sfu_attribute_definitions();
		//remove personaldata category if Personal Data are not activated in
		//plugin's Settings
		if ($plugin_options["personaldata"] != "1" && isset($cats["personaldata"])) unset($cats["personaldata"]);
	}
	else {
		$plugin_title = "Browser";
		$cats = sfu_browser_category_definitions();
		$defs = sfu_browser_attribute_definitions();
	}
	
	if ( $data == "" ) {
		$shortcode = $plugin_options['shortcode'];
		$shortcode_full = '['.$shortcode_tag.' '.$shortcode.']';
		$postid = "";
		$postname = "";
		$posttype = "";
		$posthash = "";
		$shortcode_position = -1;
		$widgetid = "";
		$sidebar = "";
		$autosave = true;
	}
	else {
		$shortcode = trim(substr($data['shortcode'], strlen('['.$shortcode_tag), -1));
		$shortcode_full = $data['shortcode'];
		$postid = $data['post_id'];
		$postname = sanitize_text_field(get_the_title($postid));
		$posttype_obj = get_post_type_object(get_post_type($postid));
		$posttype = ( $posttype_obj ? $posttype_obj->labels->singular_name : "" );
		$posthash = $data['post_hash'];
		$shortcode_position = $data['position'];
		$widgetid = ( isset($data['widgetid']) ? $data['widgetid'] : "" );
		$sidebar = ( isset($data['sidebar']) ? $data['sidebar'] : "" );
		$autosave = false;
	}
	
	// index $components
	$components_indexed = array();
	foreach ( $components as $component ) $components_indexed[$component['id']] = $component;
	// complete defs array and index dependencies
	$governors = array();
	$shortcode_attrs = sfu_shortcode_string_to_array($shortcode);
	//replace old attribute definitions with new ones
	$shortcode_attrs = sfu_old_to_new_attributes($shortcode_attrs);
	$shortcode_id = '';
	foreach ( $defs as $key => $def ) {
		$attr = $def['attribute'];
		$defs[$key]['default'] = $def['value'];
		//'flat' property keeps the original attribute, because 'attribute'
		//property will change for defs that their occurrence is higher than 1 
		$defs[$key]['flat'] = $attr;
		if ( array_key_exists($attr, $shortcode_attrs) ) $defs[$key]['value'] = $shortcode_attrs[$attr];
		$subblock_active = false;
		//detect if the dependencies of this attribute will be disabled or not
		if ( ( $def['type'] == "onoff" && $defs[$key]['value'] == "true" ) ||
			( $def['type'] == "radio" && in_array("*".$defs[$key]['value'], $def['listitems']) ) )
			$subblock_active = true;
		// assign dependencies if exist
		if ( $def['dependencies'] != null )
			foreach ( $def['dependencies'] as $dependency ) {
				if ( substr($dependency, 0, 1) == "!" ) //invert state for this dependency if an exclamation mark is defined
					$governors[substr($dependency, 1)] = array( 'attribute' => $attr, 'active' => !$subblock_active, 'inv' => '_inv' );
				else
					$governors[$dependency] = array( 'attribute' => $attr, 'active' => $subblock_active, 'inv' => '' );
			}
		if ( $attr == 'uploadid' || $attr == 'browserid' ) $shortcode_id = $defs[$key]['value'];
	}

	//check if attributes need to be generated more than once because their governor is a component field that appears more than once in placements attribute
	$key = 0;
	while ( $key < count($defs) ) {
		$defs[$key]['additional_values'] = array();
		$def = $defs[$key];
		$attr = $def['attribute'];
		//check if this attribute needs to be generated more than once
		if ( array_key_exists($attr, $governors) ) $governor = $governors[$attr]['attribute'];
		else $governor = "";
		if ( $governor != "" && isset($components_indexed[$governor]) && $components_indexed[$governor]['multiplacements'] && isset($shortcode_attrs['placements']) ) {
			//count how many occurrences of the governor attribute appear inside placements attribute
			$occurrences = 0;
			$sections = explode("/", $shortcode_attrs['placements']);
			foreach ( $sections as $section ) {
				$items_in_section = explode("+", trim($section));
				foreach ( $items_in_section as $item )
					if ( trim($item) == $governor ) $occurrences++;
			}
			//add indexed attributes if there is more than one occurrence
			for ( $ii = 2; $ii <= $occurrences; $ii++ ) {
				$def2 = $def;
				$def2['attribute'] .= $ii;
				$def2['name'] .= ' ('.$ii.')';
				if ( array_key_exists($def2['attribute'], $shortcode_attrs) )
					$def2['value'] = $shortcode_attrs[$def2['attribute']];
				else $def2['value'] = $def2['default'];
				array_splice($defs, $key + 1, 0, array($def2));
				$key++;
			}
			//check if the shortcode contains additional indexed definitions and store them in 'additional_values'
			$ii = max(1, $occurrences) + 1;
			while ( array_key_exists($attr.$ii, $shortcode_attrs) ) {
				$defs[$key]['additional_values'][$ii] = $shortcode_attrs[$attr.$ii];
				$ii++;
			}
		}
		$key++;
	}

	$echo_str = '<div id="sfu_wrapper" class="wrap">';
	$echo_str .= sfu_generate_dashboard_menu_title("\n\t", $is_admin);
	$echo_str .= "\n\t".'<div id="sfu_page_obsolete_message" class="error" style="display:none;">';
	$echo_str .= "\n\t\t".'<p>'.esc_html(SFU_DASHBOARD_PAGE_OBSOLETE).'</p>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<div id="sfu_update_rejected_message" class="error" style="display:none;">';
	$echo_str .= "\n\t\t".'<p>'.esc_html(SFU_DASHBOARD_UPDATE_SHORTCODE_REJECTED).'</p>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<div id="sfu_update_failed_message" class="error" style="display:none;">';
	$echo_str .= "\n\t\t".'<p>'.esc_html(SFU_DASHBOARD_UPDATE_SHORTCODE_FAILED).'</p>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	if ( $referer == "dashboard" ) $echo_str .= "\n\t".'<a href="'.esc_url($siteurl.'/wp-admin/options-general.php?page=simple_file_upload&amp;action=manage_mainmenu&amp;c='.wp_create_nonce('sfu_admin_nonce')).'" class="button" title="'.esc_html__('go back', 'simple-file-upload').'">'.esc_html__('Go to Main Menu', 'simple-file-upload').'</a>';
	$echo_str .= "\n\t".'</div>';
	if ( $widgetid == "" ) $echo_str .= "\n\t".'<h2 style="margin-bottom: 10px; margin-top: 20px;">'.( $data == "" ? esc_html__('Test', 'simple-file-upload') : esc_html($posttype).' <strong>'.esc_html($postname).'</strong>' ).': '.sprintf(sfu_sanitize_simple_html(__('Shortcode Composer for %s <b>ID %s</b>', 'simple-file-upload'), 'b'), esc_html($plugin_title), esc_html($shortcode_id)).'</h2>';
	else $echo_str .= "\n\t".'<h2 style="margin-bottom: 10px; margin-top: 20px;">'.sprintf(sfu_sanitize_simple_html(__('Sidebar <b>%s</b>: Shortcode Composer for Uploader <b>ID %s</b>', 'simple-file-upload'), 'b'), esc_html($sidebar), esc_html($shortcode_id)).'</h2>';
	$echo_str .= "\n\t".'<div style="margin-top:10px; display:inline-block;">';
	if ( $data != "") $echo_str .= "\n\t\t".'<button id="sfu_update_shortcode" value="Update" class="button-primary" disabled="disabled" onclick="sfu_save_shortcode()">'.esc_html__('Update', 'simple-file-upload').'</button><span id="sfu_update_shortcode_wait" class="spinner" style="float:right; display:none;"></span>';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_original_enc" type="hidden" value="'.sfu_plugin_encode_string($shortcode_full).'" />';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_tag" type="hidden" value="'.esc_attr($shortcode_tag).'" />';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_postid" type="hidden" value="'.esc_attr($postid).'" />';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_posthash" type="hidden" value="'.esc_attr($posthash).'" />';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_position" type="hidden" value="'.esc_attr($shortcode_position).'" />';
	$echo_str .= "\n\t\t".'<input id="sfu_shortcode_widgetid" type="hidden" value="'.esc_attr($widgetid).'" />';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<div style="margin-top:20px;">';
	$echo_str .= "\n\t\t".'<div class="sfu_shortcode_container">';
	$nonce = wp_nonce_field('sfu-admin-composer', 'sfu_wpnonce', false, false);
	$echo_str .= "\n\t\t\t".$nonce;
	$echo_str .= "\n\t\t\t".'<span><strong>'.esc_html__('Generated Shortcode', 'simple-file-upload').'</strong></span>';
	$echo_str .= "\n\t\t\t".'<span id="sfu_save_label" class="sfu_save_label">'.esc_html__('saved', 'simple-file-upload').'</span>';
	$echo_str .= "\n\t\t\t".'<textarea id="sfu_shortcode" class="sfu_shortcode" rows="5">['.esc_textarea($shortcode_tag).']</textarea>';
	$echo_str .= "\n\t\t\t".'<div id="sfu_attribute_defaults" style="display:none;">';
	// remove hidden attributes from defs array
	foreach ( $defs as $key => $def ) if ( $def['type'] == "hidden" ) unset($defs[$key]);
	foreach ( $defs as $def )
		$echo_str .= "\n\t\t\t\t".'<input id="sfu_attribute_default_'.esc_attr($def['attribute']).'" type="hidden" value="'.esc_attr($def['default']).'" />';
	$echo_str .= "\n\t\t\t".'</div>';
	$echo_str .= "\n\t\t\t".'<div id="sfu_attribute_values" style="display:none;">';
	foreach ( $defs as $def ) {
		$echo_str .= "\n\t\t\t\t".'<input id="sfu_attribute_value_'.esc_attr($def['attribute']).'" type="hidden" value="'.esc_attr($def['value']).'" />';
		//add additional values, if exist
		foreach( $def['additional_values'] as $key => $val )
			$echo_str .= "\n\t\t\t\t".'<input id="sfu_attribute_value_'.esc_attr($def['attribute'].$key).'" type="hidden" value="'.esc_attr($val).'" />';
	}
	$echo_str .= "\n\t\t\t".'</div>';
	$echo_str .= "\n\t\t".'</div>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<h3 id="sfu_tab_container" class="nav-tab-wrapper">';
	$is_first = true;
	foreach ( $cats as $key => $cat ) {
		$echo_str .= "\n\t\t".'<a id="sfu_tab_'.esc_attr($key).'" class="nav-tab'.( $is_first ? ' nav-tab-active' : '' ).'" href="javascript: sfu_admin_activate_tab(\''.esc_attr($key).'\');">'.esc_html($cat["title"]).'</a>';
		$is_first = false;
	}
	$echo_str .= "\n\t".'</h3>';

	$prevcat = "";
	$prevcatsubs = array();
	$prevsubcat = "";
	$is_first = true;
	$block_open = false;
	$subblock_open = false;
	foreach ( $defs as $def ) {
		if ( !isset($cats[$def['category']]) ) continue;
		$attr = $def['attribute'];
		//check if this attribute depends on other
		if ( !array_key_exists($attr, $governors) ) $governors[$attr] = "";
		if ( $governors[$attr] != "" ) $governor = $governors[$attr];
		else $governor = array( 'attribute' => "independent", 'active' => true, 'inv' => '' );

		//close previous blocks
		if ( $def['parent'] == "" ) {
			if ( $subblock_open ) {
				$echo_str .= "\n\t\t\t\t\t\t\t".'</tbody>';
				$echo_str .= "\n\t\t\t\t\t\t".'</table>';
				$subblock_open = false;
			}
			if ( $block_open ) {
				$echo_str .= "\n\t\t\t\t\t".'</div></td>';
				$echo_str .= "\n\t\t\t\t".'</tr>';
				$block_open = false;
			}
		}
		//check if new category must be generated
		if ( $def['category'] != $prevcat ) {
			if ( $prevcat != "" ) {
				$echo_str .= "\n\t\t\t".'</tbody>';
				$echo_str .= "\n\t\t".'</table>';
				$echo_str .= "\n\t".'</div>';
			}
			$prevcat = $def['category'];
			$prevcatsubs = $cats[$prevcat]["subcategories"];
			$prevsubcat = "";
			$echo_str .= "\n\t".'<div id="sfu_container_'.esc_attr($prevcat).'" class="sfu_container"'.( $is_first ? '' : ' style="display:none;"' ).'">';
			$echo_str .= "\n\t\t".'<table class="form-table sfu_main_table">';
			$echo_str .= "\n\t\t\t".'<thead><tr><th></th><td></td><td></td></tr></thead>';
			$echo_str .= "\n\t\t\t".'<tbody>';
			$is_first = false;
		}
		//check if new sub-category must be generated
		if ( $def['subcategory'] != $prevsubcat ) {
			$prevsubcat = $def['subcategory'];
			$echo_str .= "\n\t\t\t\t".'<tr class="sfu_subcategory">';
			$echo_str .= "\n\t\t\t\t\t".'<th scope="row" colspan="3">';
			$echo_str .= "\n\t\t\t\t\t\t".'<h3 style="margin-bottom: 10px; margin-top: 10px;">'.esc_html($prevcatsubs[$prevsubcat]).'</h3>';
			$echo_str .= "\n\t\t\t\t\t".'</th>';
			$echo_str .= "\n\t\t\t\t".'</tr>';
		}
		//draw attribute element
		if ( $def['parent'] == "" ) {
			$dlp = "\n\t\t\t\t";
		}
		else {
			if ( !$subblock_open ) {
				$echo_str .= "\n\t\t\t\t\t\t".'<div class="sfu_shadow sfu_shadow_'.esc_attr($def['parent'].$governor['inv']).'" style="display:'.( $governor['active'] ? 'none' : 'block' ).';"></div>';
				$echo_str .= "\n\t\t\t\t\t\t".'<table class="form-table sfu_inner_table" style="margin:0;">';
				$echo_str .= "\n\t\t\t\t\t\t\t".'<tbody>';
			}
			$dlp = "\n\t\t\t\t\t\t\t\t";
		}
		$echo_str .= $dlp.'<tr>';
		$echo_str .= $dlp."\t".'<th scope="row"><div class="sfu_td_div">';
		if ( $def['parent'] == "" ) $echo_str .= $dlp."\t\t".'<div class="sfu_shadow sfu_shadow_'.esc_attr($governor['attribute'].$governor['inv']).'" style="display:'.( $governor['active'] ? 'none' : 'block' ).';"></div>';
		$echo_str .= $dlp."\t\t".'<div class="sfu_restore_container" title="'.esc_html__('Double-click to restore defaults setting', 'simple-file-upload').'"><img src="'.esc_url(SFU_IMAGE_ADMIN_RESTOREDEFAULT).'" ondblclick="sfu_apply_value(\''.esc_attr($attr).'\', \''.esc_attr($def['type']).'\', \''.esc_attr($def['default']).'\');" /></div>';
		$echo_str .= $dlp."\t\t".'<label for="sfu_attribute_'.esc_attr($attr).'">'.esc_html($def['name']).'</label>';
		$echo_str .= $dlp."\t\t".'<input type="hidden" name="sfu_attribute_governor_'.esc_attr($governor['attribute']).'" class="sfu_attribute_governor" value="'.esc_attr($attr).'" />';
		$echo_str .= $dlp."\t\t".'<div class="sfu_help_container" title="'.sfu_unesc_percent(esc_attr($def['help'])).'"><img src="'.esc_url(SFU_IMAGE_ADMIN_HELP).'" /></div>';
		$echo_str .= $dlp."\t".'</div></th>';
		$echo_str .= $dlp."\t".'<td style="vertical-align:top;"><div class="sfu_td_div">';
		if ( $def['parent'] == "" ) $echo_str .= $dlp."\t\t".'<div class="sfu_shadow sfu_shadow_'.esc_attr($governor['attribute'].$governor['inv']).'" style="display:'.( $governor['active'] ? 'none' : 'block' ).';"></div>';
		if ( $def['type'] == "onoff" ) {
			$echo_str .= $dlp."\t\t".'<div id="sfu_attribute_'.$attr.'" class="sfu_onoff_container_'.( $def['value'] == "true" ? "on" : "off" ).'" onclick="sfu_admin_onoff_clicked(\''.esc_attr($attr).'\');">';
			$echo_str .= $dlp."\t\t\t".'<div class="sfu_onoff_slider"></div>';
			$echo_str .= $dlp."\t\t\t".'<span class="sfu_onoff_text">'.esc_html__('ON', 'simple-file-upload').'</span>';
			$echo_str .= $dlp."\t\t\t".'<span class="sfu_onoff_text">'.esc_html__('OFF', 'simple-file-upload').'</span>';
			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "text" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" value="'.esc_attr($val).'" style="display:block;" />';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_'.$attr);
		}
		elseif ( $def['type'] == "placements" ) {
			$components_used = array();
			foreach ( $components as $component ) $components_used[$component['id']] = 0;
			$centered_content = '<div class="sfu_component_box_inner"><div class="sfu_component_box_label">XXX</div></div>';
			$centered_content_multi = '<div class="sfu_component_box_inner"><div class="sfu_component_box_label">XXX</div><div class="sfu_component_box_index">YYY</div></div>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_placements_wrapper">';
			$echo_str .= $dlp."\t\t\t".'<div id="sfu_placements_container" class="sfu_placements_container">';
			$itemplaces = explode("/", $def['value']);
			foreach ( $itemplaces as $section ) {
				$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_component_separator_hor"></div>';
				$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_component_separator_ver"></div>';
				$items_in_section = explode("+", trim($section));
				$section_array = array( );
				foreach ( $items_in_section as $item_in_section ) {
					if ( key_exists($item_in_section, $components_indexed) ) {
						if ( $components_indexed[$item_in_section]['multiplacements'] || $components_used[$item_in_section] == 0 ) {
							$components_used[$item_in_section] ++;
							if ( $components_indexed[$item_in_section]['multiplacements'] ) {
								$multi_index = $components_used[$item_in_section];
								$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_component_box_'.esc_attr($item_in_section.'_'.$multi_index).'" class="sfu_component_box" draggable="true" title="'.esc_attr($components_indexed[$item_in_section]['help']).'">'.str_replace(array("XXX", "YYY"), array(esc_html($components_indexed[$item_in_section]['name']), esc_html($multi_index)), $centered_content_multi).'</div>';
							}
							else
								$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_component_box_'.esc_attr($item_in_section).'_0" class="sfu_component_box" draggable="true" title="'.esc_attr($components_indexed[$item_in_section]['help']).'">'.str_replace("XXX", esc_html($components_indexed[$item_in_section]['name']), $centered_content).'</div>';
							$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_component_separator_ver"></div>';
						}
					}
				}
			}
			$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_component_separator_hor"></div>';
			$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_component_bar_hor" class="sfu_component_bar_hor"></div>';
			$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_component_bar_ver" class="sfu_component_bar_ver"></div>';
			$echo_str .= $dlp."\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t\t".'<div id="sfu_componentlist_container" class="sfu_componentlist_container">';
			$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_componentlist_dragdrop" class="sfu_componentlist_dragdrop" style="display:none;"></div>';
			$ii = 1;
			foreach ( $components as $component ) {
				$echo_str .= $dlp."\t\t\t\t".'<div id="sfu_component_box_container_'.esc_attr($component['id']).'" class="sfu_component_box_container">';
				$echo_str .= $dlp."\t\t\t\t\t".'<div class="sfu_component_box_base">'.str_replace("XXX", esc_html($component['name']), $centered_content).'</div>';
				if ( $component['multiplacements'] ) {
					$multi_index = $components_used[$component['id']] + 1;
					$echo_str .= $dlp."\t\t\t\t\t".'<div id="sfu_component_box_'.esc_attr($component['id'].'_'.$multi_index).'" class="sfu_component_box sfu_inbase" draggable="true" title="'.esc_attr($component['help']).'">'.str_replace(array("XXX", "YYY"), array(esc_html($component['name']), esc_html($multi_index)), $centered_content_multi).'</div>';
				}
				elseif ( $components_used[$component['id']] == 0 )
					$echo_str .= $dlp."\t\t\t\t\t".'<div id="sfu_component_box_'.esc_attr($component['id']).'_0" class="sfu_component_box sfu_inbase" draggable="true" title="'.esc_attr($component['help']).'">'.str_replace("XXX", esc_html($component['name']), $centered_content).'</div>';
				$echo_str .= $dlp."\t\t\t\t".'</div>'.( ($ii++) % 3 == 0 ? '<br />' : '' );
			}
			$echo_str .= $dlp."\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "ltext" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" class="sfu_long_text" value="'.esc_attr($val).'" />';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_'.$attr);
		}
		elseif ( $def['type'] == "integer" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="number" name="sfu_text_elements" class="sfu_short_text" min="1" value="'.esc_attr($val).'" />';
			if ( isset($def['listitems']['unit']) ) $echo_str .= $dlp."\t\t".'<label> '.$def['listitems']['unit'].'</label>';
		}
		elseif ( $def['type'] == "float" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="number" name="sfu_text_elements" class="sfu_short_text" step="any" min="0" value="'.esc_attr($val).'" />';
			if ( isset($def['listitems']['unit']) ) $echo_str .= $dlp."\t\t".'<label> '.$def['listitems']['unit'].'</label>';
		}
		elseif ( $def['type'] == "date" ) {
			$val = $def['value'];
			$echo_str .= $dlp."\t\t".'<div class="sfu_date_container"><input id="sfu_attribute_'.esc_attr($attr).'" type="text" value="'.esc_attr($val).'" readonly style="padding-right:16px; background-color:white; width:auto;" /><img class="sfu_datereset_button" src="'.esc_url(SFU_IMAGE_ADMIN_SUBFOLDER_CANCEL).'" onclick="var f = document.getElementById(\'sfu_attribute_'.esc_attr($attr).'\'); f.value = \'\'; sfu_update_date_value({target:f});" /></div><label style="font-size:smaller; margin-left:4px;">format: YYYY-MM-DD</label>';
			$echo_str .= sfu_inject_js_code('jQuery(function() {jQuery("#sfu_attribute_'.$attr.'").datepicker({dateFormat: "yy-mm-dd", onClose: function(date, picker) {sfu_update_date_value({target:this});}});});');
		}
		elseif ( $def['type'] == "radio" ) {
			$echo_str .= $dlp."\t\t";
			$ii = 0;
			foreach ( $def['listitems'] as $item ) {
				$item_key = $item;
				$item_title = $item;
				$parts = explode("/", $item);
				if ( count($parts) == 1 ) {
					if ( $item[0] == "*" ) $item_title = substr($item, 1);
				}
				else {
					$item_key = $parts[0];
					$item_title = $parts[1];
				}
				$echo_str .= '<label style="display: inline-flex; align-items: center;"><input name="sfu_radioattribute_'.esc_attr($attr).'" type="radio" value="'.esc_attr($item_key).'" '.( $item_key == $def['value'] || $item_key == "*".$def['value'] ? 'checked="checked" ' : '' ).'style="margin:0px 2px 0px '.( $ii == 0 ? '0px' : '8px' ).';" onchange="sfu_admin_radio_clicked(\''.esc_attr($attr).'\');" />'.esc_html($item_title).'</label>';
				$ii++;
			}
//			$echo_str .= '<input type="button" class="button" value="empty" style="width:auto; margin:-2px 0px 0px 8px;" />';
		}
		elseif ( $def['type'] == "ptext" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$parts = explode("/", $val);
			$singular = $parts[0];
			if ( count($parts) < 2 ) $plural = $singular;
			else $plural = $parts[1];
			$echo_str .= $dlp."\t\t".'<span class="sfu_ptext_span">'.esc_html__('Singular', 'simple-file-upload').'</span><input id="sfu_attribute_s_'.esc_attr($attr).'" type="text" name="sfu_ptext_elements" value="'.esc_attr($singular).'" />';
			if ( $def['variables'] != null ) if ( count($def['variables']) > 0 ) $echo_str .= $dlp."\t\t".'<br /><span class="sfu_ptext_span">&nbsp;</span>';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_s_'.$attr);
			$echo_str .= $dlp."\t\t".'<br /><span class="sfu_ptext_span">'.esc_html__('Plural', 'simple-file-upload').'</span><input id="sfu_attribute_p_'.esc_attr($attr).'" type="text" name="sfu_ptext_elements" value="'.esc_attr($plural).'" />';
			if ( $def['variables'] != null ) if ( count($def['variables']) > 0 ) $echo_str .= $dlp."\t\t".'<br /><span class="sfu_ptext_span">&nbsp;</span>';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_p_'.$attr, $dlp);
		}
		elseif ( $def['type'] == "mtext" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<textarea id="sfu_attribute_'.esc_attr($attr).'" name="sfu_text_elements" rows="5">'.esc_textarea($val).'</textarea>';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_'.$attr);
		}
		elseif ( $def['type'] == "ftpinfo" ) {
			$val = $def['value'];
			$ftpinfo = sfu_decode_ftpinfo($val);
			$error_class = ( $ftpinfo["error"] ? ' ftpinfo_error' : '' );
			$echo_str .= $dlp."\t\t".'<div class="ftpinfo_header">';
			$echo_str .= $dlp."\t\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_ftpinfobase_elements" class="ftpinfo_text'.esc_attr($error_class).'" value="'.esc_attr($val).'" />';
			$echo_str .= $dlp."\t\t\t".'<button class="ftpinfo_btn" onclick="sfu_ftpinfotool_toggle();">'.esc_html__('Edit', 'simple-file-upload').'</button>';
			$echo_str .= $dlp."\t\t".'</div>';
			$echo_str .= $dlp."\t\t".'<div class="ftpinfo_tool hidden">';
			$echo_str .= $dlp."\t\t\t".'<label class="ftpinfo_label">'.esc_html__('Username', 'simple-file-upload').'</label><input type="text" id="ftpinfo_username" name="sfu_ftpinfotool_elements" class="ftpinfo_value'.esc_attr($error_class).'" value="'.esc_attr($ftpinfo["data"]["username"]).'" /><br />';
			$echo_str .= $dlp."\t\t\t".'<label class="ftpinfo_label">'.esc_html__('Password', 'simple-file-upload').'</label><input type="text" id="ftpinfo_password" name="sfu_ftpinfotool_elements" class="ftpinfo_value'.esc_attr($error_class).'" value="'.esc_attr($ftpinfo["data"]["password"]).'" /><br />';
			$echo_str .= $dlp."\t\t\t".'<label class="ftpinfo_label">'.esc_html__('FTP Domain', 'simple-file-upload').'</label><input type="text" id="ftpinfo_domain" name="sfu_ftpinfotool_elements" class="ftpinfo_value'.esc_attr($error_class).'" value="'.esc_attr($ftpinfo["data"]["ftpdomain"]).'" /><br />';
			$echo_str .= $dlp."\t\t\t".'<label class="ftpinfo_label">'.esc_html__('Port', 'simple-file-upload').'</label><input type="text" id="ftpinfo_port" name="sfu_ftpinfotool_elements" class="ftpinfo_value'.esc_attr($error_class).'" value="'.esc_attr($ftpinfo["data"]["port"]).'" /><br />';
			$echo_str .= $dlp."\t\t\t".'<label class="ftpinfo_label">'.esc_html__('FTP Mode', 'simple-file-upload').'</label><div class="ftpinfo_mode">
			<input type="radio" id="ftpinfo_mode_ftp" name="sfu_ftpinfotool_mode" class="ftpinfo_radio'.esc_attr($error_class).'"'.( !$ftpinfo["data"]["sftp"] && !$ftpinfo["data"]["ftps"] ? " checked" : "" ).' /><label class="ftpinfo_mode_label" for="ftpinfo_mode_ftp">'.esc_html__('FTP', 'simple-file-upload').'</label>
			<input type="radio" id="ftpinfo_mode_sftp" name="sfu_ftpinfotool_mode" class="ftpinfo_radio'.esc_attr($error_class).'"'.( $ftpinfo["data"]["sftp"] ? " checked" : "" ).' /><label class="ftpinfo_mode_label" for="ftpinfo_mode_sftp">'.esc_html__('SFTP', 'simple-file-upload').'</label>
			<input type="radio" id="ftpinfo_mode_ftps" name="sfu_ftpinfotool_mode" class="ftpinfo_radio'.esc_attr($error_class).'"'.( $ftpinfo["data"]["ftps"] ? " checked" : "" ).' /><label class="ftpinfo_mode_label" for="ftpinfo_mode_ftps">'.esc_html__('FTPS', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t".'</div></div>';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_'.$attr);
		}
		elseif ( $def['type'] == "folderlist" ) {
			$echo_str .= $dlp."\t\t".'<div id="sfu_subfolders_inner_shadow_'.esc_attr($attr).'" class="sfu_subfolders_inner_shadow" style="display:none;"></div>';
			$subfolders = sfu_parse_folderlist($def['value']);
			$poptitle = __('Populate list automatically with the first-level subfolders of the path defined in uploadpath', 'simple-file-upload');
			$edittitle = __('Allow the user to type the subfolder and filter the list during typing', 'simple-file-upload');
			$echo_str .= $dlp."\t\t".'<input type="checkbox" id="sfu_subfolders_auto_'.esc_attr($attr).'"'.( substr($def['value'], 0, 4) == "auto" ? ' checked="checked"' : '' ).' onchange="sfu_subfolders_auto_changed(\''.esc_attr($attr).'\');" title="'.esc_attr($poptitle).'" /><label for="sfu_subfolders_auto_'.esc_attr($attr).'" title="'.esc_attr($poptitle).'"> Auto-populate list</label>';
			$echo_str .= $dlp."\t\t".'<div style="display:'.( substr($def['value'], 0, 4) == "auto" ? 'inline' : 'none' ).'; padding:0; margin:0 0 0 30px; background:none; border:none;"><input type="checkbox" id="sfu_subfolders_editable_'.esc_attr($attr).'"'.( substr($def['value'], 0, 5) == "auto+" ? ' checked="checked"' : '' ).' onchange="sfu_subfolders_auto_changed(\''.esc_attr($attr).'\');" title="'.esc_attr($edittitle).'" /><label for="sfu_subfolders_editable_'.esc_attr($attr).'" title="'.esc_attr($edittitle).'"> List is editable</label></div><br />';
			$echo_str .= $dlp."\t\t".'<input type="hidden" id="sfu_subfolders_manualtext_'.esc_attr($attr).'" value="'.( substr($def['value'], 0, 4) == "auto" ? "" : esc_attr($def['value']) ).'" />';
			$echo_str .= $dlp."\t\t".'<select id="sfu_attribute_'.esc_attr($attr).'" class="sfu_select_folders'.( count($subfolders['path']) == 0 ? ' sfu_select_folders_empty' : '' ).'" size="7"'.( substr($def['value'], 0, 4) == "auto" ? ' disabled="disabled"' : '' ).' onchange="sfu_subfolders_changed(\''.esc_attr($attr).'\');">';
			foreach ($subfolders['path'] as $ind => $subfolder) {
				if ( substr($subfolder, -1) == '/' ) $subfolder = substr($subfolder, 0, -1);
				$subfolder_raw = explode('/', $subfolder);
				$subfolder = $subfolder_raw[count($subfolder_raw) - 1];
				$text = str_repeat("&nbsp;&nbsp;&nbsp;", intval($subfolders['level'][$ind])).$subfolders['label'][$ind];
				$subvalue = str_repeat("*", intval($subfolders['level'][$ind])).( $subfolders['default'][$ind] ? '&' : '' ).( $subfolder == "" ? '{root}' : $subfolder ).'/'.$subfolders['label'][$ind];
				$echo_str .= $dlp."\t\t\t".'<option class="'.( $subfolders['default'][$ind] ? 'sfu_select_folders_option_default' : '' ).'" value="'.sfu_plugin_encode_string($subvalue).'">'.esc_html($text).'</option>';
			}
			$echo_str .= $dlp."\t\t\t".'<option value="">'.( substr($def['value'], 0, 4) != "auto" && count($subfolders['path']) == 0 ? esc_html__('press here', 'simple-file-upload') : '' ).'</option>';
			$echo_str .= $dlp."\t\t".'</select>';
			$echo_str .= $dlp."\t\t".'<div id="sfu_subfolder_nav_'.esc_attr($attr).'" class="sfu_subfolder_nav_container">';
			$echo_str .= $dlp."\t\t\t".'<table class="sfu_subfolder_nav"><tbody>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_up_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" disabled="disabled" title="'.esc_html__('move item up', 'simple-file-upload').'" onclick="sfu_subfolders_up_clicked(\''.esc_attr($attr).'\');">&uarr;</button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_left_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="'.esc_html__('make it parent', 'simple-file-upload').'" disabled="disabled" style="height:14px;" onclick="sfu_subfolders_left_clicked(\''.esc_attr($attr).'\');">&larr;</button>';
			$echo_str .= $dlp."\t\t\t\t".'<button id="sfu_subfolders_right_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="'.esc_html__('make it child', 'simple-file-upload').'" disabled="disabled" style="height:14px;" onclick="sfu_subfolders_right_clicked(\''.esc_attr($attr).'\');">&rarr;</button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_down_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="'.esc_html__('move item down', 'simple-file-upload').'" disabled="disabled" onclick="sfu_subfolders_down_clicked(\''.esc_attr($attr).'\');">&darr;</button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td style="line-height:0;"><button  class="button" style="visibility:hidden; height:10px;"></button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_add_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="'.esc_html__('add new item', 'simple-file-upload').'" disabled="disabled" style="height:14px;" onclick="sfu_subfolders_add_clicked(\''.esc_attr($attr).'\');">+</button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_def_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="'.esc_html__('make it default', 'simple-file-upload').'" disabled="disabled" style="height:14px;" onclick="sfu_subfolders_def_clicked(\''.esc_attr($attr).'\');">&diams;</button></tr></td>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td><button id="sfu_subfolders_del_'.esc_attr($attr).'" name="sfu_subfolder_nav_'.esc_attr($attr).'" class="button" title="d'.esc_html__('elete item', 'simple-file-upload').'" disabled="disabled" style="height:14px;" onclick="sfu_subfolders_del_clicked(\''.esc_attr($attr).'\');">-</button></tr></td>';
			$echo_str .= $dlp."\t\t\t".'</tbody></table>';
			$echo_str .= $dlp."\t\t".'</div>';
			$echo_str .= $dlp."\t\t".'<div id="sfu_subfolder_tools_'.esc_attr($attr).'" class="sfu_subfolder_tools_container sfu_subfolder_tools_disabled">';
			$echo_str .= $dlp."\t\t\t".'<table class="sfu_subfolder_tools"><tbody><tr>';
			$echo_str .= $dlp."\t\t\t\t".'<td style="width:40%;">';
			$echo_str .= $dlp."\t\t\t\t\t".'<label>'.esc_html__('Label', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t\t\t\t".'<input id="sfu_subfolders_label_'.esc_attr($attr).'" name="sfu_subfolder_tools_input" type="text" disabled="disabled" />';
			$echo_str .= $dlp."\t\t\t\t".'</td>';
			$echo_str .= $dlp."\t\t\t\t".'<td style="width:60%;"><div style="padding-right:36px;">';
			$echo_str .= $dlp."\t\t\t\t\t".'<label>'.esc_html__('Path', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t\t\t\t".'<input id="sfu_subfolders_path_'.esc_attr($attr).'" name="sfu_subfolder_tools_input" type="text" disabled="disabled" />';
			$echo_str .= $dlp."\t\t\t\t\t".'<button id="sfu_subfolders_browse_'.esc_attr($attr).'" class="button'.( $is_admin ? "" : " sfu-hidden" ).'" title="'.esc_html__('browse folders', 'simple-file-upload').'" style="right:18px;" disabled="disabled" onclick="sfu_subfolders_browse_clicked(\''.esc_attr($attr).'\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_SUBFOLDER_BROWSE).'" ></button>';
			$echo_str .= $dlp."\t\t\t\t\t".'<button id="sfu_subfolders_ok_'.esc_attr($attr).'" class="button'.( $is_admin ? "" : " sfu-fullwidth" ).'" title="'.esc_html__('save changes', 'simple-file-upload').'" style="right:0px;" disabled="disabled" onclick="sfu_subfolders_ok_clicked(\''.esc_attr($attr).'\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_SUBFOLDER_OK).'" ></button>';
			// file browser dialog
			$echo_str .= $dlp."\t\t\t\t\t".'<div id="sfu_subfolders_browser_'.esc_attr($attr).'" class="sfu_subfolders_browser_container" style="display:none;">';
			$echo_str .= $dlp."\t\t\t\t\t\t".'<table><tbody>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'<tr><td style="height:15px;">';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'<div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<label>'.esc_html__('Folder Browser', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<button class="button sfu_folder_browser_cancel" onclick="sfu_folder_browser_cancel_clicked(\''.esc_attr($attr).'\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_SUBFOLDER_CANCEL).'" ></button>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'</td></tr>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'<tr><td style="height:106px;">';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'<div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<select id="sfu_subfolders_browser_list_'.esc_attr($attr).'" size="2" onchange="sfu_subfolders_browser_list_changed(\''.esc_attr($attr).'\');">';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t\t".'<option>Value</option>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t\t".'<option>Value2</option>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t\t".'<option>Value3</option>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'</select>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<div id="sfu_subfolders_browser_msgcont_'.esc_attr($attr).'" class="sfu_folder_browser_loading_container" style="padding-top:40px;">';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t\t".'<label id="sfu_subfolders_browser_msg_'.esc_attr($attr).'" style="margin-bottom:4px;">'.esc_html__('loading folder contents...', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t\t".'<img id="sfu_subfolders_browser_img_'.esc_attr($attr).'" src="'.esc_url(SFU_IMAGE_ADMIN_SUBFOLDER_LOADING).'" ></button>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'</td></tr>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'<tr><td align="right" style="height:15px;">';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'<div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<button class="button" onclick="sfu_folder_browser_cancel_clicked(\''.esc_attr($attr).'\');">'.esc_html__('Cancel', 'simple-file-upload').'</button>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t\t".'<button id="sfu_subfolders_browser_ok_'.esc_attr($attr).'" class="button">Ok</button>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t\t".'</div>';
			$echo_str .= $dlp."\t\t\t\t\t\t\t".'</td></tr>';
			$echo_str .= $dlp."\t\t\t\t\t\t".'</tbody></table>';
			$echo_str .= $dlp."\t\t\t\t\t".'</div>';

			$echo_str .= $dlp."\t\t\t\t".'</div></td>';
			$echo_str .= $dlp."\t\t\t".'</tr></tbody></table>';
			$echo_str .= $dlp."\t\t\t".'<input id="sfu_subfolders_isnewitem_'.esc_attr($attr).'" type="hidden" value="" />';
			$echo_str .= $dlp."\t\t\t".'<input id="sfu_subfolders_newitemindex_'.esc_attr($attr).'" type="hidden" value="" />';
			$echo_str .= $dlp."\t\t\t".'<input id="sfu_subfolders_newitemlevel_'.esc_attr($attr).'" type="hidden" value="" />';
			$echo_str .= $dlp."\t\t\t".'<input id="sfu_subfolders_newitemlevel2_'.esc_attr($attr).'" type="hidden" value="" />';
			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "mchecklist" ) {
			$help_count = 0;
			foreach ( $def['listitems'] as $key => $item ) {
				$parts = explode("/", $item);
				if ( count($parts) == 1 ) {
					$items[$key]['id'] = $item;
					$items[$key]['help'] = '';
				}
				else {
					$items[$key]['id'] = $parts[0];
					$items[$key]['help'] = $parts[1];
					$help_count ++;
				}
			}
			$def['value'] = strtolower($def['value']);
			if ( $def['value'] == "all" ) $selected = array();
			else $selected = explode(",", $def['value']);
			foreach ( $selected as $key => $item ) $selected[$key] = trim($item);
			$echo_str .= $dlp."\t\t".'<div id="sfu_attribute_'.esc_attr($attr).'" class="sfu_mchecklist_container">';
			$is_first = true;
			foreach ( $items as $key => $item ) {
				if ( !$is_first ) $echo_str .= "<br />";
				$is_first = false;
				$echo_str .= $dlp."\t\t\t".'<div class="sfu_mchecklist_item"><input id="sfu_attribute_'.esc_attr($attr.'_'.$key).'" type="checkbox"'.( $def['value'] == "all" || in_array($item['id'], $selected) ? ' checked="checked"' : '' ).( $def['value'] == "all" ? ' disabled="disabled"' : '' ).' onchange="sfu_update_mchecklist_value(\''.esc_attr($attr).'\');" /><label for="sfu_attribute_'.esc_attr($attr.'_'.$key).'">'.esc_html($item['id']).'</label>';
				if ( $item['help'] != '' ) $echo_str .= '<div class="sfu_help_container" title="'.sfu_unesc_percent(esc_attr($item['help'])).'"><img src="'.esc_url(SFU_IMAGE_ADMIN_HELP).'" /></div>';
				$echo_str .= '</div>';
			}
			$echo_str .= $dlp."\t\t".'</div>';
			$echo_str .= $dlp."\t\t".'<div id="sfu_attribute_'.esc_attr($attr).'_optionhelp" class="sfu_help_container" title="" style="display:none; position:absolute;"><img src="'.esc_url(SFU_IMAGE_ADMIN_HELP).'" style="visibility:visible;" /></div>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_mchecklist_checkall"><input id="sfu_attribute_'.esc_attr($attr).'_all" type="checkbox" onchange="sfu_update_mchecklist_value(\''.esc_attr($attr).'\');"'.( $def['value'] == "all" ? ' checked="checked"' : '' ).' /> '.esc_html__('Select all', 'simple-file-upload').'</div>';
		}
		elseif ( $def['type'] == "rolelist" ) {
			$roles = $wp_roles->get_names();
			$selected = explode(",", $def['value']);
			$default_administrator = ( is_array($def['listitems']) && in_array('default_administrator', $def['listitems']) );
			if ( in_array('all', $selected) ) $rolesselected = ( $default_administrator ? array("administrator") : array( ) );
			else $rolesselected = $selected;
			foreach ( $selected as $key => $item ) $selected[$key] = trim($item);
			$echo_str .= $dlp."\t\t".'<table class="sfu_rolelist_container"><tbody><tr><td>';
			$echo_str .= $dlp."\t\t".'<select id="sfu_attribute_'.esc_attr($attr).'" multiple="multiple" size="'.count($roles).'" onchange="sfu_update_rolelist_value(\''.esc_attr($attr).'\');"'.( in_array('all', $selected) ? ' disabled="disabled"' : '' ).'>';
			foreach ( $roles as $roleid => $rolename )
				$echo_str .= $dlp."\t\t\t".'<option value="'.esc_attr($roleid).'"'.( in_array($roleid, $rolesselected) ? ' selected="selected"' : '' ).'>'.esc_html($rolename).'</option>';
			$echo_str .= $dlp."\t\t".'</select>';
			$echo_str .= $dlp."\t\t".'</td><td>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_rolelist_checkbtn"><input class="'.( $default_administrator ? 'sfu_default_administrator' : '' ).'" id="sfu_attribute_'.esc_attr($attr).'_all" type="checkbox" onchange="sfu_update_rolelist_value(\''.esc_attr($attr).'\');"'.( in_array('all', $selected) ? ' checked="checked"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_all"> '.esc_html__('Select all', 'simple-file-upload').'</label></div><br />';
			$echo_str .= $dlp."\t\t".'<div class="sfu_rolelist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_guests" type="checkbox" onchange="sfu_update_rolelist_value(\''.esc_attr($attr).'\');"'.( in_array("guests", $selected) ? ' checked="checked"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_guests"> '.esc_html__('Include guests', 'simple-file-upload').'</label></div>';
			$echo_str .= $dlp."\t\t".'</td></tr></tbody></table>';
		}
		elseif ( $def['type'] == "userlist" ) {
			$args = array();
			/** This filter is documented in lib/sfu_admin_browser.php */
			$args = apply_filters("_sfu_get_users", $args, "shortcode_composer");
			$users = get_users($args);
			$selected = explode(",", $def['value']);
			$default_0 = ( is_array($def['listitems']) && in_array('default_0', $def['listitems']) );
			if ( in_array('all', $selected) ) $usersselected = ( $default_0 ? array($users[0]->user_login) : array( ) );
			else $usersselected = $selected;
			$only_current = false;
			$echo_str .= $dlp."\t\t".'<table class="sfu_userlist_container"><tbody><tr>';
			if ( is_array($def['listitems']) && in_array('include_current', $def['listitems']) ) {
				$only_current = ( $def['value'] == 'current' );
				if ( $only_current ) $usersselected = ( $default_0 ? array($users[0]->user_login) : array( ) );
				$echo_str .= $dlp."\t\t".'<td colspan="2"><div class="sfu_userlist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_current" type="checkbox" onchange="sfu_update_userlist_value(\''.esc_attr($attr).'\');"'.( $only_current ? ' checked="checked"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_current"> '.esc_html__('Only From Current User', 'simple-file-upload').'</label></div>';
				$echo_str .= $dlp."\t\t".'</td></tr><tr>';
			}
			$echo_str .= $dlp."\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'" multiple="multiple" size="'.min(count($users), 10).'" onchange="sfu_update_userlist_value(\''.esc_attr($attr).'\');"'.( $only_current || in_array('all', $selected) ? ' disabled="disabled"' : '' ).'>';
			foreach ( $users as $userid => $user )
				$echo_str .= $dlp."\t\t\t".'<option value="'.esc_attr($user->user_login).'"'.( in_array($user->user_login, $usersselected) ? ' selected="selected"' : '' ).'>'.esc_html($user->display_name.' ('.$user->user_login.')').'</option>';
			$echo_str .= $dlp."\t\t".'</select>';
			$echo_str .= $dlp."\t\t".'</td><td>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_userlist_checkbtn"><input class="'.( $default_0 ? 'sfu_default_0' : '' ).'" id="sfu_attribute_'.esc_attr($attr).'_all" type="checkbox" onchange="sfu_update_userlist_value(\''.esc_attr($attr).'\');"'.( in_array('all', $selected) ? ' checked="checked"' : '' ).( $only_current ? ' disabled="disabled"' : '' ).' /><label for="sfu_attribute_'.$attr.'_all"> '.esc_html__('Select all', 'simple-file-upload').'</label></div><br />';
			$echo_str .= $dlp."\t\t".'<div class="sfu_userlist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_guests" type="checkbox" onchange="sfu_update_userlist_value(\''.esc_attr($attr).'\');"'.( in_array("guests", $selected) ? ' checked="checked"' : '' ).( $only_current ? ' disabled="disabled"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_guests"> '.esc_html__('Include guests', 'simple-file-upload').'</label></div>';
			$echo_str .= $dlp."\t\t".'</td></tr></tbody></table>';
		}
		elseif ( $def['type'] == "postlist" ) {
			$processed = false;
			if ( is_array($def['listitems']) ) {
				$has_current = in_array('include_current', $def['listitems']);
				if ( $has_current ) unset($def['listitems'][array_search('include_current', $def['listitems'])]);
				foreach ( $def['listitems'] as $post_type ) {
					// if a post type cannot be found then we reset the list so that it is not processed at all
					if ( get_post_type_object( $post_type ) == null ) {
						$def['listitems'] = array();
						break;
					}
				}
				if ( count($def['listitems']) > 0 ) {
					$selected = explode(",", $def['value']);
					$only_current = false;
					$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'_postlist" type="hidden" value="'.esc_attr(implode(",", $def['listitems'])).'" />';
					$echo_str .= $dlp."\t\t".'<table class="sfu_postlist_container"><tbody><tr>';
					if ( $has_current ) {
						$only_current = ( $def['value'] == 'current' );
						if ( $only_current ) $sselected = array();
						$echo_str .= $dlp."\t\t".'<td colspan="'.count($def['listitems']).'"><div class="sfu_postlist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_current" type="checkbox" onchange="sfu_update_postlist_value(\''.esc_attr($attr).'\');"'.( $only_current ? ' checked="checked"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_current"> '.esc_html__('Only From Current Post/Page', 'simple-file-upload').'</label></div>';
						$echo_str .= $dlp."\t\t".'</td></tr><tr>';
					}
					$postargs = array( 'post_type' => $def['listitems'], 'post_status' => "publish,private,draft", 'posts_per_page' => -1 );
					/** This filter is documented in lib/sfu_admin.php */
					$postargs = apply_filters("_sfu_get_posts", $postargs, "visual_editor");
					$posts = get_posts($postargs);
					$list = sfu_construct_post_list($posts);
					$td_width = (int)(100 / count($def['listitems']));
					foreach ( $def['listitems'] as $post_type ) {
						$flatlist = sfu_flatten_post_list($list[$post_type]);
						$postobj = get_post_type_object( $post_type );
						$echo_str .= $dlp."\t\t".'<td style="width:'.esc_attr($td_width).'%;"><div class="sfu_postlist_header"><label>'.esc_html($postobj->label).'</label><div class="sfu_postlist_selectall"><input id="sfu_attribute_'.esc_attr($attr.'_all_'.$post_type).'" type="checkbox" onchange="sfu_update_postlist_value(\''.esc_attr($attr).'\');"'.( in_array('all', $selected) || in_array('all'.$post_type, $selected) ? ' checked="checked"' : '' ).( $only_current ? ' disabled="disabled"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr.'_all_'.$post_type).'"> '.esc_html__('Select all', 'simple-file-upload').'</label></div></div>';
						$echo_str .= $dlp."\t\t".'<select id="sfu_attribute_'.esc_attr($attr.'_'.$post_type).'" multiple="multiple" size="'.min(count($flatlist), 10).'" onchange="sfu_update_postlist_value(\''.esc_attr($attr).'\');"'.( $only_current || in_array('all', $selected) || in_array('all'.$post_type, $selected) ? ' disabled="disabled"' : '' ).' style="width:100%; overflow:auto;">';
						foreach ( $flatlist as $item )
							$echo_str .= $dlp."\t\t\t".'<option value="'.esc_attr($item['id']).'"'.( in_array($item['id'], $selected) ? ' selected="selected"' : '' ).'>'.esc_html(str_repeat('&nbsp;', 4 * $item['level']).( $item['status'] == 1 ? '[Private]' : ( $item['status'] == 2 ? '[Draft]' : '' ) ).$item['title']).'</option>';
						$echo_str .= $dlp."\t\t".'</select></td>';
					}
					$echo_str .= $dlp."\t\t".'</tr></tbody></table>';
					$processed = true;
				}
			}
			if ( !$processed ) {
				$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
				$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" value="'.esc_attr($val).'" />';				
			}
		}
		elseif ( $def['type'] == "bloglist" ) {
			if ( function_exists('get_sites') ) {
				$blogs = get_sites( );
				$selected = explode(",", $def['value']);
				if ( in_array('all', $selected) ) $blogsselected = array( );
				else $blogsselected = $selected;
				$only_current = false;
				$echo_str .= $dlp."\t\t".'<table class="sfu_bloglist_container"><tbody><tr>';
				if ( is_array($def['listitems']) && in_array('include_current', $def['listitems']) ) {
					$only_current = ( $def['value'] == 'current' );
					if ( $only_current ) $blogsselected = array( );
					$echo_str .= $dlp."\t\t".'<td colspan="2"><div class="sfu_bloglist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_current" type="checkbox" onchange="sfu_update_bloglist_value(\''.esc_attr($attr).'\');"'.( $only_current ? ' checked="checked"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_current"> '.esc_html__('Only From Current Site', 'simple-file-upload').'</label></div>';
					$echo_str .= $dlp."\t\t".'</td></tr><tr>';
				}
				$echo_str .= $dlp."\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'" multiple="multiple" size="'.min(count($blogs), 10).'" onchange="sfu_update_bloglist_value(\''.esc_attr($attr).'\');"'.( $only_current || in_array('all', $selected) ? ' disabled="disabled"' : '' ).'>';
				foreach ( $blogs as $blog )
					$echo_str .= $dlp."\t\t\t".'<option value="'.esc_attr($blog->blog_id).'"'.( in_array($blog->blog_id, $blogsselected) ? ' selected="selected"' : '' ).'>'.esc_html($blog->path).'</option>';
				$echo_str .= $dlp."\t\t".'</select>';
				$echo_str .= $dlp."\t\t".'</td><td>';
				$echo_str .= $dlp."\t\t".'<div class="sfu_bloglist_checkbtn"><input id="sfu_attribute_'.esc_attr($attr).'_all" type="checkbox" onchange="sfu_update_bloglist_value(\''.esc_attr($attr).'\');"'.( in_array('all', $selected) ? ' checked="checked"' : '' ).( $only_current ? ' disabled="disabled"' : '' ).' /><label for="sfu_attribute_'.esc_attr($attr).'_all"> '.esc_html__('Select all', 'simple-file-upload').'</label></div>';
				$echo_str .= $dlp."\t\t".'</td></tr></tbody></table>';
			}
			else {
				$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
				$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" value="'.esc_attr($val).'" />';				
			}
		}
		elseif ( $def['type'] == "stringmatch" ) {
			$matchfield = "";
			$matchcriterion = "equal to";
			$matchvalue = "";
			preg_match('/^field:(.*?);\s*criterion:(.*?)\s*;\s*value:(.*)$/', $def['value'], $matches);
			if ( count($matches) == 4 ) {
				$matchfield = $matches[1];
				$matchcriterion = $matches[2];
				$matchvalue = $matches[3];
			}
//			$echo_str .= $dlp."\t\t".'<div style="white-space:nowrap;">';
			$echo_str .= $dlp."\t\t".'<table class="sfu_stringmatch_container"><tbody><tr>';
			$echo_str .= $dlp."\t\t".'<td style="width:40%; white-space:nowrap;"><label>'.esc_html__('Field', 'simple-file-upload').' </label><input id="sfu_attribute_'.esc_attr($attr).'_matchfield" type="text" name="sfu_stringmatch_elements" value="'.esc_attr($matchfield).'" style="width:auto;" /></td>';
			$echo_str .= $dlp."\t\t".'<td style="width:30%;"><select id="sfu_attribute_'.esc_attr($attr).'_matchcriterion" value="'.esc_attr($matchcriterion).'" onchange="sfu_update_stringmatch_value(\''.esc_attr($attr).'\');">';
			$echo_str .= $dlp."\t\t\t".'<option value="equal to"'.( $matchcriterion == "equal to" ? 'selected="selected"' : '' ).'>'.esc_html__('equal to', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="starts with"'.( $matchcriterion == "starts with" ? 'selected="selected"' : '' ).'>'.esc_html__('starts with', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="ends with"'.( $matchcriterion == "ends with" ? 'selected="selected"' : '' ).'>'.esc_html__('ends with', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="contains"'.( $matchcriterion == "contains" ? 'selected="selected"' : '' ).'>'.esc_html__('contains', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="not equal to"'.( $matchcriterion == "not equal to" ? 'selected="selected"' : '' ).'>'.esc_html__('not equal to', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="does not start with"'.( $matchcriterion == "does not start with" ? 'selected="selected"' : '' ).'>'.esc_html__('does not start with', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="does not end with"'.( $matchcriterion == "does not end with" ? 'selected="selected"' : '' ).'>'.esc_html__('does not end with', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t\t".'<option value="does not contain"'.( $matchcriterion == "does not contain" ? 'selected="selected"' : '' ).'>'.esc_html__('does not contain', 'simple-file-upload').'</option>';
			$echo_str .= $dlp."\t\t".'</select></td>';
			$echo_str .= $dlp."\t\t".'<td style="width:30%;"><input id="sfu_attribute_'.esc_attr($attr).'_matchvalue" type="text" name="sfu_stringmatch_elements" value="'.esc_attr($matchvalue).'" style="width:auto;" /></td>';
			$echo_str .= $dlp."\t\t".'</tr></tbody></table>';
//			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "columns" ) {
			$selected = explode(",", $def['value']);
			if ( count($selected) == 1 && $selected[0] == "" ) $selected = array();
			$selected_flat = array();
			foreach ( $selected as $ind => $item ) $selected_flat[$ind] = preg_replace("/(:|\/).*$/", "", $item);
			$echo_str .= $dlp."\t".'<table class="sfu_columns_container"><tbody><tr>';
			$echo_str .= $dlp."\t\t\t".'<td style="width:45%;"><label class="sfu_columns_listtitle">'.esc_html__('Available Columns', 'simple-file-upload').'</label></td>';
			$echo_str .= $dlp."\t\t\t".'<td style="width:55%"><label class="sfu_columns_listtitle">'.esc_html__('Displayed Columns', 'simple-file-upload').'</label></td></tr><tr>';
			$echo_str .= $dlp."\t\t".'<td style="width:45%;">';
			$echo_str .= $dlp."\t\t\t".'<table class="sfu_columns_container" style="table-layout:fixed; width:100%;"><tbody><tr>';
			$echo_str .= $dlp."\t\t\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'_sourcelist" multiple="multiple" size="'.min(count($def['listitems']), 10).'" style="width:100%; overflow:auto;">';
			$itemprops = array();
			foreach ( $def['listitems'] as $item ) {
				$item_required = ( substr($item, 0, 1) == "*" );
				if ( $item_required ) $item = substr($item, 1);
				$item_parts = explode("/", $item, 3);
				$item_name = $item_parts[0];
				$item_label = "";
				$item_title = "";
				if ( count($item_parts) > 1 ) $item_label = $item_parts[1];
				if ( count($item_parts) == 3 ) $item_title = $item_parts[2];
				$item_parts = explode(":", $item_name, 2);
				$item_name = $item_parts[0];
				if ( count($item_parts) == 1 ) $item_sort = "";
				else $item_sort = $item_parts[1];
				if ( $item_label == "" ) $item_label = $item_name;
				if ( $item_title == "" ) $item_title = $item_label;
				$itemprops[$item_name] = array( 'label' => $item_label, 'title' => $item_title, 'required' => $item_required, 'sortable' => ( $item_name == "custom" || $item_sort != "" ), 'sorttype' => $item_sort );
				$val = $item_name.":".$item_sort."/".$item_title;
				$echo_str .= $dlp."\t\t\t\t\t".'<option value="'.esc_attr($val).'"'.( $item_required ? ' class="sfu_columns_item_required"' : '' ).' onclick="sfu_columns_itemclicked(this, \''.esc_attr($attr).'\');">'.esc_html($item_label).'</option>';
			}
			foreach ( $itemprops as $item_name => $prop )
				if ( $prop['required'] && !in_array($item_name, $selected_flat) )
					array_splice($selected, 0, 0, array( $item_name ));
			$selprops = array();
			foreach ( $selected as $item ) {
				$item_parts = explode("/", $item, 2);
				$item_name = $item_parts[0];
				if ( count($item_parts) == 1 ) $item_title = "";
				else $item_title = $item_parts[1];
				$item_parts = explode(":", $item_name, 2);
				$item_name = $item_parts[0];
				$flat_name = preg_replace("/^custom[0-9]+$/", "custom", $item_name);
				if ( $item_name != "custom" && isset($itemprops[$flat_name]) ) {
					$prop = $itemprops[$flat_name];
					if ( count($item_parts) == 1 ) $item_sort = ( $flat_name == "custom" ? "+-s" : ( $prop['sortable'] ? "-+".$prop['sorttype'] : "" ) );
					elseif ( $flat_name == "custom" ) $item_sort = "+".($item_parts[1] == "" ? "-s" : "+".$item_parts[1]);
					else $item_sort = ( $prop['sortable'] ? "-".($item_parts[1] == "" ? "-" : "+").$prop['sorttype'].substr($item_parts[1], 1, 1) : "" );
					if ( $item_title == "" ) $item_title = $prop['title'];
					array_push($selprops, array( 'name' => $item_name, 'label' => $prop['label'], 'title' => $item_title, 'required' => $prop['required'], 'sorttype' => $item_sort ));
				}
			}
			$echo_str .= $dlp."\t\t\t\t".'</select></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td style="width:30px; padding:0 6px;"><button class="sfu_columns_addbutton" title="'.esc_html__('add column', 'simple-file-upload').'" onclick="sfu_columns_buttonaction(\''.esc_attr($attr).'\', \'add\');" style="width:100%;">&gt;&gt;</button></td>';
			$echo_str .= $dlp."\t\t\t".'</tr></tbody></table>';
			$echo_str .= $dlp."\t\t".'</td>';
			$echo_str .= $dlp."\t\t".'<td style="width:55%">';
			$echo_str .= $dlp."\t\t\t".'<table class="sfu_columns_container" style="table-layout:fixed; width:100%;"><tbody><tr>';
			$echo_str .= $dlp."\t\t\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'" multiple="multiple" size="'.min(count($def['listitems']), 10).'" onchange="sfu_update_columns(\''.esc_attr($attr).'\');" style="width:100%; overflow:auto;">';
			foreach ( $selprops as $prop ) {
				$val = $prop['name'].":".$prop['sorttype']."/".$prop['label']."/".$prop['title'];
				$echo_str .= $dlp."\t\t\t\t\t".'<option value="'.esc_attr($val).'"'.( $prop['required'] ? ' class="sfu_columns_item_required"' : '' ).' onclick="sfu_columns_itemclicked(this, \''.esc_attr($attr).'\');">'.esc_html($prop['label'].( $prop['title'] != "" && $prop['title'] != $prop['label'] ? " (".$prop['title'].")" : "" )).'</option>';
			}
			$echo_str .= $dlp."\t\t\t\t".'</select></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td style="width:30px; padding:0 6px;">';
			$echo_str .= $dlp."\t\t\t\t\t".'<button class="sfu_columns_addbutton" title="'.esc_html__('move up', 'simple-file-upload').'" onclick="sfu_columns_buttonaction(\''.esc_attr($attr).'\', \'up\');" style="width:100%;">&#8593;</button>';
			$echo_str .= $dlp."\t\t\t\t\t".'<button class="sfu_columns_addbutton" title="'.esc_html__('remove', 'simple-file-upload').'" onclick="sfu_columns_buttonaction(\''.esc_attr($attr).'\', \'del\');" style="width:100%;">-</button>';
			$echo_str .= $dlp."\t\t\t\t\t".'<button class="sfu_columns_addbutton" title="'.esc_html__('move down', 'simple-file-upload').'" onclick="sfu_columns_buttonaction(\''.esc_attr($attr).'\', \'down\');" style="width:100%;">&#8595;</button>';
			$echo_str .= $dlp."\t\t\t\t".'</td>';
			$echo_str .= $dlp."\t\t\t".'</tr></tbody></table>';
			$echo_str .= $dlp."\t\t\t".'<label class="sfu_columns_listtitle" style="margin-top:6px; display:block;">'.esc_html__('Column Properties', 'simple-file-upload').'</label>';
			$echo_str .= $dlp."\t\t\t".'<table id="sfu_attribute_'.esc_attr($attr).'_columnprops_container" class="sfu_columnprops_container sfu_columnprops_container_disabled"><tbody>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td style="width:1%; padding-right:10px;"><label id="sfu_attribute_'.esc_attr($attr).'_columnprops_title_label">'.esc_html__('Title', 'simple-file-upload').'</label></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td><input type="text" id="sfu_attribute_'.esc_attr($attr).'_columnprops_title" name="sfu_columnprops_elements" value="" style="width:100%;" disabled="disabled" /></td></tr>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td style="width:1%; padding-right:10px; white-space:nowrap;"><label id="sfu_attribute_'.esc_attr($attr).'_columnprops_id_label">'.esc_html__('Field ID', 'simple-file-upload').'</label></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td><input type="number" id="sfu_attribute_'.esc_attr($attr).'_columnprops_id" name="sfu_columnprops_elements" min="1" value="" style="width:100%;" disabled="disabled" /></td></tr>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td colspan="2"><input type="checkbox" id="sfu_attribute_'.esc_attr($attr).'_columnprops_sort" value="" onchange="sfu_columnprops_element_changed({target:this});" disabled="disabled" /><label id="sfu_attribute_'.esc_attr($attr).'_columnprops_sort_label" for="sfu_attribute_'.esc_attr($attr).'_columnprops_sort">'.esc_html__('Sortable', 'simple-file-upload').'</label></td></tr>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td style="width:1%; padding-right:10px;"><label id="sfu_attribute_'.esc_attr($attr).'_columnprops_sorttype_label" style="white-space:nowrap;">'.esc_html__('Sort As', 'simple-file-upload').'</label></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'_columnprops_sorttype" value="" onchange="sfu_columnprops_element_changed({target:this});" disabled="disabled"><option value=""></option><option value="s">'.esc_html__('String', 'simple-file-upload').'</option><option value="n">'.esc_html__('Integer', 'simple-file-upload').'</option></select></td></tr>';
			$echo_str .= $dlp."\t\t\t\t".'<tr><td style="width:1%; padding-right:10px;"><label id="sfu_attribute_'.esc_attr($attr).'_columnprops_defaultsort_label" style="white-space:nowrap;">'.esc_html__('Default Sort', 'simple-file-upload').'</label></td>';
			$echo_str .= $dlp."\t\t\t\t".'<td><select id="sfu_attribute_'.esc_attr($attr).'_columnprops_defaultsort" value="" onchange="sfu_columnprops_element_changed({target:this});" disabled="disabled"><option value=" "></option><option value="+">'.esc_html__('Ascending', 'simple-file-upload').'</option><option value="-">'.esc_html__('Descending', 'simple-file-upload').'</option></select></td></tr>';
			$echo_str .= $dlp."\t\t\t".'</tbody></table>';
			$echo_str .= $dlp."\t\t".'</td>';
			$echo_str .= $dlp."\t".'</tr></tbody></table>';
			
		}
		elseif ( $def['type'] == "dimensions" ) {
			$vals_arr = explode(",", $def['value']);
			$vals = array();
			foreach ( $vals_arr as $val_raw ) {
				if ( trim($val_raw) != "" ) {
					list($val_id, $val) = explode(":", $val_raw);
					$vals[trim($val_id)] = trim($val);
				}
			}
			$dims = array();
			foreach ( $components as $comp ) {
				if ( $comp['dimensions'] == null ) $dims[$comp['id']] = $comp['name'];
				else foreach ( $comp['dimensions'] as $dimraw ) {
					list($dim_id, $dim_name) = explode("/", $dimraw);
					$dims[$dim_id] = $dim_name;
				}
			}
			foreach ( $dims as $dim_id => $dim_name ) {
				if ( !array_key_exists($dim_id, $vals) ) $vals[$dim_id] = "";
				$echo_str .= $dlp."\t\t".'<span style="display:inline-block; width:130px;">'.esc_html($dim_name).'</span><input id="sfu_attribute_'.esc_attr($attr.'_'.$dim_id).'" type="text" name="sfu_dimension_elements_'.esc_attr($attr).'" class="sfu_short_text" value="'.esc_attr($vals[$dim_id]).'" /><br />';
			}
		}
		elseif ( $def['type'] == "userfields" ) {
			$fields_arr = explode("/", $def['value']);
			$fields = array();
			foreach ( $fields_arr as $field_raw ) {
				$is_req = ( substr($field_raw, 0, 1) == "*" );
				if ( $is_req ) $field_raw = substr($field_raw, 1);
				if ( $field_raw != "" ) array_push($fields, array( "name" => $field_raw, "required" => $is_req ));
			}
			if ( count($fields) == 0 ) array_push($fields, array( "name" => "", "required" => false ));
			$echo_str .= $dlp."\t\t".'<div id="sfu_attribute_'.esc_attr($attr).'" class="sfu_userdata_container">';
			foreach ( $fields as $field ) {
				$echo_str .= $dlp."\t\t\t".'<div class="sfu_userdata_line">';
				$echo_str .= $dlp."\t\t\t\t".'<input type="text" name="sfu_userfield_elements" value="'.esc_attr($field['name']).'" />';
				$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_userdata_action" onclick="sfu_userdata_add_field(this);"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_ADD).'" ></div>';
				$echo_str .= $dlp."\t\t\t\t".'<div class="sfu_userdata_action sfu_userdata_action_disabled" onclick="sfu_userdata_remove_field(this);"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_REMOVE).'" ></div>';
				$echo_str .= $dlp."\t\t\t\t".'<input type="checkbox"'.( $field['required'] ? 'checked="checked"' : '' ).' onchange="sfu_update_userfield_value({target:this});" />';
				$echo_str .= $dlp."\t\t\t\t".'<span>'.esc_html__('Required', 'simple-file-upload').'</span>';
				$echo_str .= $dlp."\t\t\t".'</div>';
			}
			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "formfields" ) {
			//find occurrence index of this attribute and total occrrence length
			$flat = $def['flat'];
			$attr_occur_index = 0;
			$attr_occur_length = 0;
			$all_attributes = array();
			foreach ( $defs as $def2 ) {
				if ( $def2['flat'] == $flat ) {
					$attr_occur_length ++;
					array_push($all_attributes, $def2['attribute']);
					if ( $def2['attribute'] == $attr ) $attr_occur_index = $attr_occur_length;
				}
			}
			//get field type definitions
			$fielddefs_array = $def['listitems'];
			foreach ( $fielddefs_array as $fielddef ) $fielddefs[$fielddef['type']] = $fielddef;
			//initialize editable field properties
			$fieldprops_basic = array('label', 'required', 'donotautocomplete', 'validate', 'typehook', 'labelposition', 'hintposition', 'default', 'data', 'group', 'format');
			$fieldprops_default = array ( "type" => "text", "label" => "", "labelposition" => "left", "required" => false, "donotautocomplete" => false, "validate" => false, "default" => "", "data" => "", "group" => "", "format" => "", "hintposition" => "right", "typehook" => false );
			//parse shortcode attribute to $fields
			$fields = sfu_parse_userdata_attribute($def['value']);
			$labelpositions = array("none", "top", "right", "bottom", "left", "placeholder");
			$hintpositions = array("none", "inline", "top", "right", "bottom", "left");
			if ( count($fields) == 0 ) array_push($fields, $fieldprops_default);
			//set html template variable
			$template = $dlp."\t\t\t\t".'<table class="sfu_formdata_props_table"><tbody>';
			$template .= $dlp."\t\t\t\t".'<tr><td colspan="2"><label class="sfu_formdata_label">'.esc_html__('Type', 'simple-file-upload').'</label><select id="sfu_formfield_[[key]]_type" value="[[t]]" onchange="sfu_formdata_type_changed(\'[[key]]\');">';
			foreach( $fielddefs as $item ) $template .= $dlp."\t\t\t\t\t".'<option value="'.esc_attr($item['type']).'"[[type_'.esc_attr($item['type']).'_selected]]>'.esc_html($item['type_description']).'</option>';
			$template .= $dlp."\t\t\t\t".'</select></td><td>';
			$template .= $dlp."\t\t\t\t".'<div class="sfu_formdata_action sfu_formdata_action_add" onclick="sfu_formdata_add_field(\'[[key]]\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_ADD).'" ></div>';
			$template .= $dlp."\t\t\t\t".'<div class="sfu_formdata_action sfu_formdata_action_remove[[remove_disabled]]" onclick="sfu_formdata_remove_field(\'[[key]]\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_REMOVE).'" ></div>';
			$template .= $dlp."\t\t\t\t".'<div class="sfu_formdata_action sfu_formdata_action_up[[up_disabled]]" onclick="sfu_formdata_move_field(\'[[key]]\', \'up\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_UP).'" ></div>';
			$template .= $dlp."\t\t\t\t".'<div class="sfu_formdata_action sfu_formdata_action_down[[down_disabled]]" onclick="sfu_formdata_move_field(\'[[key]]\', \'down\');"><img src="'.esc_url(SFU_IMAGE_ADMIN_USERDATA_DOWN).'" ></div></td></tr>';
			$template .= $dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[label_hint]]">[[label_label]]</label></td><td><input type="text" id="sfu_formfield_[[key]]_label" name="sfu_formfield_elements" value="[[label]]" /></td><td></td></tr>';
			$labelpos_options = "";
			foreach ( $labelpositions as $pos ) $labelpos_options .= '<option value="'.$pos.'"[[labelposition_'.$pos.'_selected]]>'.$pos.'</option>';
			$template .= '[[S->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_labelposition" title="[[labelposition_hint]]">Label Position</label></td><td><select id="sfu_formfield_[[key]]_labelposition" value="[[s]]" title="[[labelposition_hint]]" onchange="sfu_update_formfield_value({target:this});">'.$labelpos_options.'</select></td><td></td></tr>[[<-S]]';
			$template .= '[[R->]]'.$dlp."\t\t\t\t".'<tr><td colspan="2" class="sfu_formdata_props"><input id="sfu_formfield_[[key]]_required" type="checkbox"[[r->]] checked="checked"[[<-r]] title="[[required_hint]]" onchange="sfu_update_formfield_value({target:this});" /><label for="sfu_formfield_[[key]]_required" title="[[required_hint]]"> '.esc_html__('Required', 'simple-file-upload').'</label></td><td></td></tr>[[<-R]]';
			$template .= '[[A->]]'.$dlp."\t\t\t\t".'<tr><td colspan="2" class="sfu_formdata_props"><input id="sfu_formfield_[[key]]_donotautocomplete" type="checkbox"[[a->]] checked="checked"[[<-a]] title="[[donotautocomplete_hint]]" onchange="sfu_update_formfield_value({target:this});" /><label for="sfu_formfield_[[key]]_donotautocomplete" title="[[donotautocomplete_hint]]"> '.esc_html__('Do not autocomplete', 'simple-file-upload').'</label></td><td></td></tr>[[<-A]]';
			$template .= '[[V->]]'.$dlp."\t\t\t\t".'<tr><td colspan="2" class="sfu_formdata_props"><input id="sfu_formfield_[[key]]_validate" type="checkbox"[[v->]] checked="checked"[[<-v]] title="[[validate_hint]]" onchange="sfu_update_formfield_value({target:this});" /><label for="sfu_formfield_[[key]]_validate" title="[[validate_hint]]"> '.esc_html__('Validate', 'simple-file-upload').'</label></td><td></td></tr>[[<-V]]';
			$hint_options = "";
			foreach ( $hintpositions as $pos ) $hint_options .= '<option value="'.esc_attr($pos).'"[[hintposition_'.esc_attr($pos).'_selected]]>'.esc_html($pos).'</option>';
			$template .= '[[P->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[hintposition_hint]]">'.esc_html__('Hint Position', 'simple-file-upload').'</label></td><td><select id="sfu_formfield_[[key]]_hintposition" value="[[p]]" title="[[hintposition_hint]]" onchange="sfu_update_formfield_value({target:this});">'.$hint_options.'</select></td><td></td></tr>[[<-P]]';
			$template .= '[[H->]]'.$dlp."\t\t\t\t".'<tr><td colspan="2" class="sfu_formdata_props"><input id="sfu_formfield_[[key]]_typehook" type="checkbox"[[h->]] checked="checked"[[<-h]] title="[[typehook_hint]]" onchange="sfu_update_formfield_value({target:this});" /><label for="sfu_formfield_[[key]]_typehook" title="[[typehook_hint]]"> '.esc_html__('Type hook', 'simple-file-upload').'</label></td><td></td></tr>[[<-H]]';
			$template .= '[[D->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[default_hint]]">'.esc_html__('Default', 'simple-file-upload').'</label></td><td><input id="sfu_formfield_[[key]]_default" type="text" name="sfu_formfield_elements" value="[[d]]" title="[[default_hint]]" /></td><td></td></tr>[[<-D]]';
			$template .= '[[L->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[data_hint]]">[[data_label]]</label></td><td><input id="sfu_formfield_[[key]]_data" type="text" name="sfu_formfield_elements" value="[[l]]" title="[[data_hint]]" /></td><td></td></tr>[[<-L]]';
			$template .= '[[G->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[group_hint]]">'.esc_html__('Group ID', 'simple-file-upload').'</label></td><td><input id="sfu_formfield_[[key]]_group" type="text" name="sfu_formfield_elements" value="[[g]]" title="[[group_hint]]" /></td><td></td></tr>[[<-G]]';
			$template .= '[[F->]]'.$dlp."\t\t\t\t".'<tr><td class="sfu_formdata_props"><label class="sfu_formdata_label" title="[[format_hint]]">'.esc_html__('Format', 'simple-file-upload').'</label></td><td><input id="sfu_formfield_[[key]]_format" type="text" name="sfu_formfield_elements" value="[[f]]" title="[[format_hint]]" /></td><td></td></tr>[[<-F]]';
			$template .= $dlp."\t\t\t\t".'</tbody></table>';
			//draw html elements
			$echo_str .= $dlp."\t\t".'<div id="sfu_attribute_'.esc_attr($attr).'" class="sfu_formdata_container">';
			$echo_str .= $dlp."\t\t\t".'<input type="hidden" class="sfu_formdata_all_attributes" value="'.esc_attr(implode(",", $all_attributes)).'" />';
			$echo_str .= $dlp."\t\t\t".'<div id="sfu_attribute_'.esc_attr($attr).'_codeadd" style="display:none;">';
			//pass template and type props to client javascript variable and then erase the code
			$echo_str .= $dlp."\t\t\t\t".'<script type="text/javascript">';
			$echo_str .= $dlp."\t\t\t\t\t".'var sfu_attribute_'.esc_attr($attr).'_formtemplate = "'.sfu_plugin_encode_string($template).'";';
			$echo_str .= $dlp."\t\t\t\t\t".'var sfu_attribute_'.esc_attr($attr).'_typeprops = {};';
			$fielddef_array = array();
			foreach( $fielddefs as $item ) array_push($fielddef_array, $item['type']);
			//prepare storage of field definitions to browser context
			$echo_str .= $dlp."\t\t\t\t\t".'sfu_attribute_'.esc_attr($attr).'_typeprops[0] = \''.esc_attr(implode(",", $fielddef_array)).'\'';
			foreach( $fielddefs as $item ) {
				$typeprops = array();
				foreach ( $fieldprops_basic as $prop ) {
					array_push($typeprops, esc_attr($prop).': \''.esc_attr($item[$prop]).'\'');
					array_push($typeprops, esc_attr($prop).'_hint: \''.esc_attr($item[$prop.'_hint']).'\'');
				}
				array_push($typeprops, 'label_label: \''.esc_attr($item['label_label']).'\'');
				array_push($typeprops, 'data_label: \''.esc_attr($item['data_label']).'\'');
				$echo_str .= $dlp."\t\t\t\t\t".'sfu_attribute_'.esc_attr($attr).'_typeprops["'.esc_attr($item['type']).'"] = {'.implode(", ", $typeprops).'};';
			}
			$echo_str .= $dlp."\t\t\t\t\t".'var self = document.getElementById("sfu_attribute_'.esc_attr($attr).'_codeadd"); self.parentNode.removeChild(self);';
			$echo_str .= $dlp."\t\t\t\t".'</script>';
			$echo_str .= $dlp."\t\t\t".'</div>';
			$i = 1;
			foreach ( $fields as $field ) {
				$ind = sfu_create_random_string(4);
				$key = $attr."_".$ind;
				$fielddef = $fielddefs[$field["type"]];
				$echo_str .= $dlp."\t\t\t".'<div id="sfu_formfield_'.esc_attr($key).'_container" class="sfu_formdata_line_container">';
				//generate html elements from template, replacing variables where applicable
				$from_template = str_replace(array('[[key]]', '[[t]]', '[[label]]', '[[s]]', '[[d]]', '[[l]]', '[[label_label]]', '[[data_label]]', '[[g]]', '[[f]]', '[[p]]'), array(esc_attr($key), esc_attr($field['type']), esc_attr($field['label']), esc_attr($field['labelposition']), esc_attr($field['default']), esc_attr($field['data']), esc_attr($fielddef['label_label']), esc_attr($fielddef['data_label']), esc_attr($field['group']), esc_attr($field['format']), esc_attr($field['hintposition'])), $template);
				foreach ( $fieldprops_basic as $prop ) $from_template = str_replace('[['.$prop.'_hint]]', esc_attr(str_replace('\r\n', "\r\n", $fielddef[$prop.'_hint'])), $from_template);
				foreach( $fielddefs as $item ) $from_template = str_replace('[[type_'.$item['type'].'_selected]]', ( $item['type'] == $field['type'] ? ' selected = "selected"' : '' ), $from_template);
				foreach( $labelpositions as $pos ) $from_template = str_replace('[[labelposition_'.$pos.'_selected]]', ( $pos == $field['labelposition'] ? ' selected = "selected"' : '' ), $from_template);
				foreach( $hintpositions as $pos ) $from_template = str_replace('[[hintposition_'.$pos.'_selected]]', ( $pos == $field['hintposition'] ? ' selected = "selected"' : '' ), $from_template);
				$from_template = str_replace('[[remove_disabled]]', ( count($fields) <= 1 ? ' sfu_formdata_action_disabled' : '' ), $from_template);
				$from_template = str_replace('[[up_disabled]]', ( ( $attr_occur_index == 1 && $i == 1 ) ? ' sfu_formdata_action_disabled' : '' ), $from_template);
				$from_template = str_replace('[[down_disabled]]', ( ( $attr_occur_index == $attr_occur_length && $i == count($fields) ) ? ' sfu_formdata_action_disabled' : '' ), $from_template);
				//adjust checkbox field values
				$from_template = preg_replace('/\[\[r\-\>\]\]'.( $field['required'] ? '|' : '.*' ).'\[\[\<\-r\]\]/', '', $from_template);
				$from_template = preg_replace('/\[\[a\-\>\]\]'.( $field['donotautocomplete'] ? '|' : '.*' ).'\[\[\<\-a\]\]/', '', $from_template);
				$from_template = preg_replace('/\[\[v\-\>\]\]'.( $field['validate'] ? '|' : '.*' ).'\[\[\<\-v\]\]/', '', $from_template);
				$from_template = preg_replace('/\[\[h\-\>\]\]'.( $field['typehook'] ? '|' : '.*' ).'\[\[\<\-h\]\]/', '', $from_template);
				//adjust visibility of properties
				$from_template = preg_replace('/\[\[S\-\>\]\]'.( substr($fielddef["labelposition"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-S\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[R\-\>\]\]'.( substr($fielddef["required"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-R\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[A\-\>\]\]'.( substr($fielddef["donotautocomplete"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-A\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[V\-\>\]\]'.( substr($fielddef["validate"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-V\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[P\-\>\]\]'.( substr($fielddef["hintposition"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-P\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[H\-\>\]\]'.( substr($fielddef["typehook"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-H\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[D\-\>\]\]'.( substr($fielddef["default"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-D\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[L\-\>\]\]'.( substr($fielddef["data"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-L\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[G\-\>\]\]'.( substr($fielddef["group"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-G\]\]/s', '', $from_template);
				$from_template = preg_replace('/\[\[F\-\>\]\]'.( substr($fielddef["format"], 0, 4) == "show" ? '|' : '.*' ).'\[\[\<\-F\]\]/s', '', $from_template);
				$echo_str .= $from_template;
				$echo_str .= $dlp."\t\t\t".'</div>';
				$i++;
			}
			$echo_str .= $dlp."\t\t".'</div>';
		}
		elseif ( $def['type'] == "color" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" class="sfu_color_field" value="'.esc_attr($val).'" />';
		}
		elseif ( $def['type'] == "coloralpha" ) {
			$val = str_replace(array( "%n%", "%dq%", "%brl%", "%brr%" ), array( "\n", "&quot;", "[", "]" ), $def['value']);
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" class="sfu_color_field" value="'.esc_attr($val).'" data-alpha-enabled="true" />';
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'_default" type="hidden" value="'.esc_attr($def['default']).'" />';
		}
		elseif ( $def['type'] == "color-triplet" ) {
			$triplet = explode(",", $def['value']);
			foreach ( $triplet as $key => $item ) $triplet[$key] = trim($item);
			if ( count($triplet) == 2 ) $triplet = array( $triplet[0], $triplet[1], "#000000");
			elseif ( count($triplet) == 1 ) $triplet = array( $triplet[0], "#FFFFFF", "#000000");
			elseif ( count($triplet) < 3 ) $triplet = array( "#000000", "#FFFFFF", "#000000");
			$echo_str .= $dlp."\t\t".'<div class="sfu_color_container"><label style="display:inline-block; width:120px; margin-top:-16px;">'.esc_html__('Text Color', 'simple-file-upload').'</label><input id="sfu_attribute_'.esc_attr($attr).'_color" type="text" class="sfu_color_field" name="sfu_triplecolor_elements" value="'.esc_attr($triplet[0]).'" /></div>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_color_container"><label style="display:inline-block; width:120px; margin-top:-16px;">'.esc_html__('Background Color', 'simple-file-upload').'</label><input id="sfu_attribute_'.esc_attr($attr).'_bgcolor" type="text" class="sfu_color_field" name="sfu_triplecolor_elements" value="'.esc_attr($triplet[1]).'" /></div>';
			$echo_str .= $dlp."\t\t".'<div class="sfu_color_container"><label style="display:inline-block; width:120px; margin-top:-16px;">'.esc_html__('Border Color', 'simple-file-upload').'</label><input id="sfu_attribute_'.esc_attr($attr).'_borcolor" type="text" class="sfu_color_field" name="sfu_triplecolor_elements" value="'.esc_attr($triplet[2]).'" /></div>';
		}
		elseif ( $def['type'] == "customactionbutton" ) {
			$echo_str .= $dlp."\t\t".'<div class="sfu_customactionbutton_wrapper">';
			$ii = 1;
			foreach ( $def['listitems'] as $item ) {
				$echo_str .= '<input id="sfu_attribute_'.esc_attr($attr).'" type="button" class="sfu_customactionbutton" value="'.esc_attr($item).'" onclick="sfu_runcustomaction(\''.esc_attr($def['attribute'].'_'.$ii).'\')" />';
				$ii++;
			}
			$echo_str .= $dlp."\t\t".'</div>';
		}
		else {
			$echo_str .= $dlp."\t\t".'<input id="sfu_attribute_'.esc_attr($attr).'" type="text" name="sfu_text_elements" value="'.esc_attr($def['value']).'" />';
			if ( $def['variables'] != null ) $echo_str .= $dlp.sfu_insert_variables($def['variables'], 'sfu_variable sfu_variable_'.$attr);
		}
		$echo_str .= $dlp."\t".'</div></td>';
		if ( $def['parent'] == "" ) {
			$echo_str .= $dlp."\t".'<td style="position:relative; vertical-align:top; padding:0;"><div class="sfu_td_div">';
			$block_open = false;
		}
		else {
			$echo_str .= $dlp.'</tr>';
			$subblock_open = true;						
		}
	}
	if ( $subblock_open ) {
		$echo_str .= "\n\t\t\t\t\t\t".'</div>';
	}
	if ( $block_open ) {
		$echo_str .= "\n\t\t\t\t\t".'</div></td>';
		$echo_str .= "\n\t\t\t\t".'</tr>';
	}
	$echo_str .= "\n\t\t\t".'</tbody>';
	$echo_str .= "\n\t\t".'</table>';
	$echo_str .= "\n\t".'</div>';
	$echo_str .= "\n\t".'<div id="sfu_global_dialog_container" class="sfu_global_dialog_container">';
	$echo_str .= "\n\t".'</div>';
	$handler = 'function() { sfu_Attach_Admin_Events('.( $data == "" ? 'true' : 'false' ).'); }';
	$echo_str .= "\n\t".'<script type="text/javascript">if(window.addEventListener) { window.addEventListener("load", '.$handler.', false); } else if(window.attachEvent) { window.attachEvent("onload", '.$handler.'); } else { window["onload"] = '.$handler.'; }</script>';
	$echo_str .= "\n".'</div>';
//	$echo_str .= "\n\t".'<div style="margin-top:10px;">';
//	$echo_str .= "\n\t\t".'<label>Final shortcode text</label>';
//	$echo_str .= "\n\t".'</div>';

	echo $echo_str;
}

/**
 * Insert Variables in an Attribute.
 *
 * This function generates the HTML code of the variables that are shown below
 * the attribute which they refer to.
 *
 * @since 2.1.3
 *
 * @param array $variables. The array of variables to display below the
 *        attribute.
 * @param string $class A class name to set in the elements of the generated
 *        HTML code.
 *
 * @return string The HTML output of the variables.
 */
function sfu_insert_variables($variables, $class) {
	$ret = "";
	foreach ( $variables as $variable )
		if ( $variable == "%userdataXXX%" ) $ret .= "\t\t".'<select class="'.esc_attr($class).'" name="sfu_formfield_select" title="'.esc_attr(sfu_unesc_percent(constant("SFU_VARIABLE_TITLE_".strtoupper(str_replace("%", "", $variable))))).'" onchange="sfu_insert_userfield_variable(this);"><option style="display:none;">%userdataXXX%</option></select>';
		elseif ( $variable != "%n%" && $variable != "%dq%" && $variable != "%brl%" && $variable != "%brr%" ) $ret .= "\t\t".'<span class="'.esc_attr($class).'" title="'.esc_attr(sfu_unesc_percent(constant("SFU_VARIABLE_TITLE_".strtoupper(str_replace("%", "", $variable))))).'" ondblclick="sfu_insert_variable(this);">'.esc_html($variable).'</span>';
	return $ret;
}