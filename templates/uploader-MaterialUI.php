<?php

/**
 * Defines a custom upload template
 * 
 * This is a very simple example of creation of a custom upload template by
 * extending the original template.
 * 
 * This custom template is a child of the original template class, so it is not
 * required to declare all functions of the template but only those that are
 * different.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFU_UploaderTemplate_MaterialUI extends SFU_Original_Template {

private static $instance = null;

protected $materialUiInitialized = false;

protected function add_theme_props(&$data) {
	$data["theme"] = array(
		"primary_color" => $data["params"]["muiprimarycolor"],
		"primary_default" => ( $data["params"]["muiprimarycolor"] == SFU_VAR("SFU_MUIPRIMARYCOLOR") ),
		"text_color" => $data["params"]["muitextcolor"],
		"text_default" => ( $data["params"]["muitextcolor"] == SFU_VAR("SFU_MUITEXTCOLOR") ),
		"error_color" => $data["params"]["muierrorcolor"],
		"error_default" => ( $data["params"]["muierrorcolor"] == SFU_VAR("SFU_MUIERRORCOLOR") ),
		"dark_mode" => ( $data["params"]["muidarkmode"] == "true" )
	);
}

function sfu_base_template($data) {?>
<style>
<?php if ( $data["params"]["muioverridecssmethod"] == "layers" ): ?>
@layer normal-styles {
	div#simple_file_upload_block_$ID :not(path),
	div#simple_file_upload_block_$ID *:before,
	div#simple_file_upload_block_$ID *:after	{
		all: revert;
	}
	div#simple_file_upload_block_$ID *[hidden] {
		display: none;
	}
}
@layer react-reset-styles {
	.MuiPopper-root :not(path),
	.MuiPopper-root *:before,
	.MuiPopper-root *:after	{
		all: revert;
	}
	.MuiPopper-root *[hidden] {
		display: none;
	}
}
<?php endif ?>
</style>
<?php }

function sfu_contents_template($data) {?>
<?php
	extract($data);
	echo "<!--RAW-->";
	if ( $params["muioverridecssmethod"] != 'shadow-dom' ) {
		echo $contents;
		return;
	}
	// This part runs if Material UI Override CSS Mode is 'shadow-dom'.
	// In this case $contents need to be put inside a shadow DOM.
	// Before doing so, we need first to extract any code that is not intended
	// for the shadow DOM. Any code that needs to be put first after the shadow
	// DOM is enclosed in <shadowdom_pre> tags. Any code that needs to be put
	// after the shadow DOM is enclosed in <shadowdom_post> tags (shadow DOM is
	// always first).
	$pre_contents = "";
	$res = preg_match_all("/<shadowdom_pre>(.*?)<\/shadowdom_pre>/s", $contents, $pre);
	if ( $res > 0 ) {
		$pre_contents = implode("", $pre[1]);
		$contents = preg_replace("/<shadowdom_pre>(.*?)<\/shadowdom_pre>/s", "", $contents);
	}
	$post_contents = "";
	$res = preg_match_all("/<shadowdom_post>(.*?)<\/shadowdom_post>/s", $contents, $post);
	if ( $res > 0 ) {
		$post_contents = implode("", $post[1]);
		$contents = preg_replace("/<shadowdom_post>(.*?)<\/shadowdom_post>/s", "", $contents);
	}
?>
<template id="r_sfu_template_<?php echo esc_attr($ID); ?>"><div id="simple_file_upload_block_<?php echo esc_attr($ID); ?>" class="sfu_container r_sfu_container"><?php echo ($contents); ?></div></template>
<template id="r_sfu_template_<?php echo esc_attr($ID); ?>_pre"><?php echo ($pre_contents); ?></template>
<template id="r_sfu_template_<?php echo esc_attr($ID); ?>_post"><?php echo ($post_contents); ?></template>
<template id="r_sfu_styles_template_<?php echo esc_attr($ID); ?>"><style>
	@import url('<?php echo esc_url(SFUPLUGIN_DIR.'vendor/file-icons-js/src/style.css'); ?>');
</style></template>
<script type="text/javascript">
	/**
	 * Put Upload Form HTML Inside Shadow DOM.
	 *
	 * This function runs when Material UI Override CSS Mode is 'shadow-dom' in
	 * order to render the upload form's HTML inside a shadow DOM. It first
	 * creates the shadow DOM and then puts the HTML inside using a template
	 * element.
	 *
	 * @since 4.21.0
	*/
	(function() {
		const sid = '<?php echo esc_attr($ID); ?>';
		const template = document.getElementById('r_sfu_template_' + sid);
		const pre_template = document.getElementById('r_sfu_template_' + sid + '_pre');
		const post_template = document.getElementById('r_sfu_template_' + sid + '_post');
		const container = document.getElementById('simple_file_upload_block_' + sid);
		container.dom = container.attachShadow({ mode: "open" });
		container.dom.appendChild(template.content);
		// we put a style element as the first node of the shadow DOM in order
		// to load the file icons css
		const stylesTemplate = document.getElementById('r_sfu_styles_template_' + sid);
		if (stylesTemplate) container.dom.prepend(stylesTemplate.content);
		container.prepend(pre_template.content);
		container.appendChild(post_template.content);
	})();
</script>
<?php }

function sfu_row_container_template($data) {?>
<?php

	extract($data);

	$items_count = count($items);
	$item_props = array();
	for ( $i = 0; $i < $items_count; $i++ ) {
		$item_prop["title"] = $items[$i]["title"];
		$item_prop["is_first"] = ( $i == 0 );
		$item_prop["is_last"] = ( $i == $items_count - 1 );
		$style = "";
		if ( $items[$i]["width"] != "" ) $style .= 'width: '.$items[$i]["width"].'; ';
		if ( $items[$i]["hidden"] ) $style .= 'display: none; ';
		$item_prop["style"] = $style;
		$item_prop["lines"] = array();
		$k = 1;
		while ( isset($items[$i]["line".$k]) ) {
			if ( $items[$i]["line".$k] != "" )
				array_push($item_prop["lines"], $items[$i]["line".$k]);
			$k++;
		}
		if ( isset($items[$i]["object"]) ) $item_prop["object"] = $items[$i]["object"];
		array_push($item_props, $item_prop);
	}
?>
<?php if ( $responsive ): ?>
<?php foreach ( $item_props as $p ): ?>
	<div id="<?php echo esc_attr($p["title"]); ?>" class="file_div_clean_responsive_r" style="<?php echo esc_html($p["style"]); ?>">
	<?php foreach ( $p["lines"] as $line ): ?>
		<?php echo $line; ?>
	<?php endforeach ?>
		<div class="file_space_clean_r"></div>
	<?php if ( isset($p["object"]) ): ?>
		<script type="text/javascript">sfu_run_js("<?php echo esc_attr($p["object"]); ?>", "init");</script>
	<?php endif ?>
	</div>
<?php endforeach ?>
	<br />
<?php else: ?>
	<div class="file_div_clean_r">
		<table class="file_table_clean_r">
			<tbody>
				<tr>
				<?php foreach ( $item_props as $p ): ?>
					<td class="file_td_clean_r" style="<?php echo ( $p["is_last"] ? "" : "padding: 0 4px 0 0;" ); ?>">
						<div id="<?php echo esc_attr($p["title"]); ?>" class="file_div_clean_r" style="<?php echo esc_html($p["style"]); ?>">
						<?php foreach ( $p["lines"] as $line ): ?>
							<?php echo $line; ?>
						<?php endforeach ?>
							<div class="file_space_clean_r"></div>
						<?php if ( isset($p["object"]) ): ?>
							<script type="text/javascript">sfu_run_js("<?php echo esc_attr($p["object"]); ?>", "init");</script>
						<?php endif ?>
						</div>
					</td>
				<?php endforeach ?>
				</tr>
			</tbody>
		</table>
	</div>
<?php endif ?>
<?php }

function sfu_visualeditorbutton_template($data) {?>
<?php
	extract($data);
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$data["button_title"] = SFU_PAGE_PLUGINEDITOR_BUTTONTITLE;
	$data["editor_loading"] = SFU_PAGE_PLUGINEDITOR_LOADING;
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style>
.sfu_container:not(:hover) #r_sfu_visualeditorbutton_$ID {
	display: none;
}
</style>
<script type="text/javascript">
GlobalData.SFU[$ID].visualeditorbutton.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderVisualEditorButton';
	sfu_create_react_dom('r_sfu_visualeditorbutton_$ID', data);
	sfu_render_react_component(data);
 
	this.attachInvokeHandler = function(invoke_function) { GlobalData.SFU[$ID].RR('visualeditorbutton')?.attachInvokeHandler(invoke_function); }
	this.update = function(status) { GlobalData.SFU[$ID].RR('visualeditorbutton')?.update(status); }
}
</script>
<div id="r_sfu_visualeditorbutton_$ID"></div>
<?php }


function sfu_title_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].title.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderTitle';
	sfu_create_react_dom('r_sfu_title_$ID', data);
	sfu_render_react_component(data);

}
</script>
<div id="r_sfu_title_$ID"></div>
<?php }

function sfu_textbox_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].textbox.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderTextbox';
	sfu_create_react_dom('r_sfu_textbox_$ID', data);
	sfu_render_react_component(data);

	this.attachCancelHandler = function(cancel_function) { GlobalData.SFU[$ID].RR('textbox')?.attachActions({ cancelFunction: cancel_function }); }
	this.dettachCancelHandler = function() { GlobalData.SFU[$ID].RR('textbox')?.dettachCancelHandler(); }
	this.update = function(action, filenames) { GlobalData.SFU[$ID].RR('textbox')?.update(action, filenames); }

}
</script>
<div id="r_sfu_textbox_$ID"></div>
<?php }

function sfu_subfolders_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$data['nosubfolder_selected'] = SFU_ERROR_SUBFOLDER_NOTSELECTED;
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].subfolders.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderSubfolders';
	sfu_create_react_dom('r_sfu_subfolders_$ID', data);
	sfu_render_react_component(data);
	let slotProps = {
		ID: '$ID',
		slot: 'renderSubfolders.initHandler',
		handler: this.update_handler,
	};
	sfu_render_react_component(slotProps);

	this.check = function() { return GlobalData.SFU[$ID].RR('subfolders')?.check(); }
	this.index = function() { return GlobalData.SFU[$ID].RR('subfolders')?.index(); }
	this.reset = function() { GlobalData.SFU[$ID].RR('subfolders')?.reset(); }
	this.toggle = function(enabled) { GlobalData.SFU[$ID].RR('subfolders')?.toggle(enabled); }
}
</script>
<div id="r_sfu_subfolders_$ID"></div>
<?php }

function sfu_uploadform_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$data["testmode_message"] = SFU_NOTIFY_TESTMODE;
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].uploadform.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderUploadform';
	sfu_create_react_dom('r_sfu_uploadform_$ID', data);
	sfu_render_react_component(data);

	this.attachActions = function(clickaction, changeaction) {
		GlobalData.SFU[$ID].RR('uploadform')?.attachActions({ clickaction: clickaction, changeaction: changeaction });
	}
	this.getStoreddata = function(id) { return GlobalData.SFU[$ID].RR('uploadform')?.getStoreddata(id); }
	this.setStoreddata = function(id, value) { GlobalData.SFU[$ID].RR('uploadform')?.setStoreddata(id, value); }
	this.reset = function() { GlobalData.SFU[$ID].RR('uploadform')?.reset(); }
	this.resetDummy = function() { GlobalData.SFU[$ID].RR('uploadform')?.resetDummy(); }
	this.submit = function() { GlobalData.SFU[$ID].RR('uploadform')?.submit(); }
	this.lock = function() { GlobalData.SFU[$ID].RR('uploadform')?.lock(); }
	this.unlock = function() { GlobalData.SFU[$ID].RR('uploadform')?.unlock(); }
	this.changeFileName = function(new_filename) { GlobalData.SFU[$ID].RR('uploadform')?.changeFileName(new_filename); }
	this.files = function() { return GlobalData.SFU[$ID].RR('uploadform')?.files(); }

}
</script>
<div id="r_sfu_uploadform_$ID"></div>
<?php }

function sfu_submit_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$data["testmode_message"] = SFU_NOTIFY_TESTMODE;
	$dataEnc = sfu_encode_array_to_string($data);
?>
<style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].submit.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderSubmit';
	sfu_create_react_dom('r_sfu_submit_$ID', data);
	sfu_render_react_component(data);

	this.attachClickAction = function(clickaction) { GlobalData.SFU[$ID].RR('submit')?.attachActions({ clickaction: clickaction }); }
	this.updateLabel = function(new_label) { GlobalData.SFU[$ID].RR('submit')?.updateLabel(new_label); }
	this.toggle = function(status) { GlobalData.SFU[$ID].RR('submit')?.toggle(status); }
}
</script>
<div id="r_sfu_submit_$ID"></div>
<?php }

function sfu_progressbar_template($data) {?>
<?php 
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$dataEnc = sfu_encode_array_to_string($data);
?><style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].progressbar.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderProgressbar';
	sfu_create_react_dom('r_sfu_progressbar_$ID', data);
	sfu_render_react_component(data);

	this.show = function(mode) { GlobalData.SFU[$ID].RR('progressbar')?.show(mode); }
	this.hide = function() { GlobalData.SFU[$ID].RR('progressbar')?.hide(); }
	this.update = function(position) { GlobalData.SFU[$ID].RR('progressbar')?.update(position); }
	
	const dom = (data.forceSpecificity == 'shadow-dom' ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	dom.getElementById('simple_file_upload_progressbar_$ID').style.display = "block";
}
</script>
<div id="r_sfu_progressbar_$ID"></div>
<?php }


function sfu_userdata_template($data) {?>
<?php
	extract($data);
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $params["muioverridecssmethod"];
	unset($data["params"]);
	$dataEnc = sfu_encode_array_to_string($data);
?><style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].userdata.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderUserdata';
	sfu_render_react_component(data);

	this.initField = function(props) {
		let slotProps = {
			ID: '$ID',
			forceSpecificity: '<?php echo esc_attr($params["muioverridecssmethod"]); ?>',
			slot: 'renderUserdata.initField',
			props: props
		};
		sfu_create_react_dom('r_sfu_userdata_$ID_' + props.key, slotProps);
		sfu_render_react_component(slotProps);
	}
	this.attachHandlers = function(props, handlerfunc) {
		let slotProps = {
			ID: '$ID',
			slot: 'renderUserdata.attachHandlers',
			handlerfunc: handlerfunc,
			props: props
		};
		sfu_render_react_component(slotProps);
	}
	this.getValue = function(props) { return GlobalData.SFU[$ID].RR('userdata')?.getValue(props); }
	this.setValue = function(props, value) { GlobalData.SFU[$ID].RR('userdata')?.setValue(props, value); }
	this.enable = function(props) { GlobalData.SFU[$ID].RR('userdata')?.toggle(props, true); }
	this.disable = function(props) { GlobalData.SFU[$ID].RR('userdata')?.toggle(props, false); }
	this.prompt = function(props, message) { GlobalData.SFU[$ID].RR('userdata')?.prompt(props, message); }
}
</script>
<?php foreach ( $props as $p ): ?>
<userdata_<?php echo esc_attr($p["key"]); ?>_template>
<div id="userdata_$ID_<?php echo esc_attr($p["key"]); ?>" class="file_userdata_container">
<div id="r_sfu_userdata_$ID_<?php echo esc_attr($p["key"]); ?>"></div>
</div>
</userdata_<?php echo esc_attr($p["key"]); ?>_template>
<?php endforeach ?>
<?php }


function sfu_webcam_template($data) {?>
<?php /*************************************************************************
          the following lines contain initialization of PHP variables
*******************************************************************************/
/* do not change this line */extract($data);
/*
 *  The following variables are available for use:
 *  
 *  @var $ID int the upload ID
 *  @var $width string assigned width of webcam element
 *  @var $height string assigned height of webcam element
 *  @var $responsive bool true if responsive mode is enabled
 *  @var $testmode bool true if the plugin is in test mode
 *  @var $index int the index of occurrence of the element inside the plugin,
 *       in case that it appears more than once
 *  @var $params array all plugin's attributes defined through the shortcode
 *  
 *  It is noted that $ID can also be used inside CSS, Javascript and HTML code.
 */
	$styles = "";
	if ( $width != "" ) $styles = "width: $width; ";
	if ( $height != "" ) $styles .= "height: $height; ";
/*******************************************************************************
              the following lines contain CSS styling rules
*********************************************************************/ ?><style>
div.sfu_file_webcam_inner {
	position: relative;
	background: none;
	border: none;
	padding: 0;
	margin: 0;
	width: 100%;
	height: 100%;
}

div.sfu_webcam_notsupported {
	border: 1px inset;
}

div.sfu_webcam_notsupported label.sfu_webcam_notsupported_label {
	display: inline !important;
	font-size: smaller;
	color: red;
}

div.sfu_file_webcam_off {
	width: 100%;
	height: 100%;
	margin: 0;
	padding: 0;
	border: 0;
	background-color: black;
}

div.sfu_file_webcam_off img {
	max-width: 100%;
	max-height: 100%;
	padding: 0;
	margin: 0;
}

div.sfu_file_webcam_off svg {
	position: absolute;
	top: 0;
	left: 0;
	fill: rgba(255, 255, 255, 0.5);
	width: 100%;
	height: 100%;
	padding: 0;
	margin: 0;
}

div.sfu_file_webcam_wrapper {
	display: flex;
	position: relative;
	align-items: center;
	justify-content: center;
	width: 100%;
	height: 100%;
	background: <?php echo esc_html($params["webcambg"]) ?>;
}

div.sfu_file_webcam_image {
	display: flex;
	position: absolute;
	align-items: center;
	justify-content: center;
	width: 100%;
	height: 100%;
	top: 0;
	left: 0;
	background: <?php echo esc_html($params["webcambg"]) ?>;
}

img.sfu_file_webcam_screenshot {
	max-width: 100%;
	max-height: 100%;
}

div.sfu_file_webcam_nav_container {
	position: relative;
	border: none;
	background: none;
	padding: 0;
	margin: 0;
}

div.sfu_file_webcam_nav {
	display: block;
	position: absolute;
	border: none;
	padding: 4px;
	margin: 0;
	left: 0;
	right: 0;
	height: 30px;
	bottom: 0;
	z-index: 1;
	overflow: hidden;
}

div.sfu_rec_ready {
	background-color: transparent;
}

div.sfu_recording {
	background-color: rgba(0, 0, 0, 0.8);
}

div.sfu_stream_ready {
	background-color: rgba(0, 0, 0, 0.8);
	display: none;
}

div.sfu_file_webcam_inner:hover div.sfu_stream_ready {
	display: block;
}

svg.sfu_file_webcam_btn {
	width: 22px;
	height: 22px;
}

svg.sfu_file_webcam_btn, svg.sfu_file_webcam_btn_disabled {
	float: left;
	height: 100%;
}

svg.sfu_file_webcam_btn:hover {
	border-radius: 4px;
	box-shadow: 0px 0px 4px #aaa;
}

svg.sfu_file_webcam_btn_onoff {
	fill: white;
	position: absolute;
	display: none;
	height: 22px;
	width: 22px;
	top: 2px;
	right: 2px;
	padding: 0 0 2px 3px;
	z-index: 1;
}

div.sfu_file_webcam_inner:hover svg.sfu_file_webcam_btn_onoff {
	display: block;
}

svg.sfu_file_webcam_btn_switchcam {
	fill: white;
	position: absolute;
	display: none;
	height: 22px;
	width: 22px;
	top: 2px;
	left: 2px;
	padding: 0;
	z-index: 1;
}

div.sfu_file_webcam_inner:hover svg.sfu_file_webcam_btn_switchcam {
	display: block;
}

svg.sfu_file_webcam_btn_video {
	fill: white;
	padding: 2px;
}

svg.sfu_file_webcam_btn_video_disabled {
	fill: rgba(255, 255, 255, 0.3);
	padding: 2px;
}

svg.sfu_file_webcam_btn_record {
	fill: red;
}

svg.sfu_recording {
	animation: blink-animation 1s steps(3, start) infinite;
	-webkit-animation: blink-animation 1s steps(3, start) infinite;
}

svg.sfu_recording:hover {
	border-radius: 0px;
	box-shadow: none;
}

@keyframes blink-animation {
	to { visibility: hidden; }
}

@-webkit-keyframes blink-animation {
	to { visibility: hidden; }
}

svg.sfu_file_webcam_btn_stop {
	fill: white;
}

svg.sfu_file_webcam_btn_play {
	fill: limegreen;
}

svg.sfu_file_webcam_btn_play_disabled {
	fill: rgba(255, 255, 255, 0.3);
}

svg.sfu_file_webcam_btn_pause {
	fill: white;
}

svg.sfu_file_webcam_btn_pause_disabled {
	fill: rgba(255, 255, 255, 0.3);
}

div.sfu_file_webcam_btn_pos {
	position: relative;
	float: left;
	background: none;
	border: none;
	margin: 0 8px 0 3px;
	padding: 0;
	width: calc(100% - 200px);
	max-width: 100px;
	height: 100%;
}

svg.sfu_file_webcam_btn_bar {
	position: absolute;
	height: 100%;
	top: 0;
	width: calc(100% + 5px);
	fill: white;
}

svg.sfu_file_webcam_btn_pointer {
	position: absolute;
	top: 4px;
	bottom: 4px;
	width: 5px;
	height: calc(100% - 8px);
	fill: white;
}

svg.sfu_file_webcam_btn_back {
	fill: white;
	padding: 0 2px;
}

svg.sfu_file_webcam_btn_fwd {
	fill: white;
	padding: 0 2px;
}

video.sfu_file_webcam_box {
	max-width: 100%;
	max-height: 100%;
	padding: 0;
	margin: 0;
}

div.sfu_file_webcam_btn_time {
	position: relative;
	float: right;
	background: none;
	border: none;
	margin: 0;
	padding: 0;
	height: 100%;
}

table.sfu_file_webcam_btn_time_tb {
	margin: 0;
	padding: 0;
	border: none;
	border-collapse: collapse;
	background: none;
	height: 100%;
}

tr.sfu_file_webcam_btn_time_tr {
	border: none;
	padding: 0;
	background: none;
}

td.sfu_file_webcam_btn_time_td {
	border: none;
	padding: 0;
	background: none;
	vertical-align: middle;
}

div.sfu_file_webcam_btn_time label {
	color: white;
	font-size: smaller;
	vertical-align: middle;
}

svg.sfu_file_webcam_btn_picture {
	fill: yellow;
	float: right;
	padding: 2px;
	height: calc(100% - 4px);
}
</style>
<script type="text/javascript">
GlobalData.SFU[$ID].webcam.init = function() {

this.initCallback = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var container = dom.getElementById("webcam_$ID_inner");
	var video = dom.getElementById("webcam_$ID_box");
	var imgdata = '<svg xmlns="http://www.w3.org/2000/svg" width="' + video.videoWidth + '" height="' + video.videoHeight + '"></svg>';
	var imgblob = new Blob([imgdata], {type: 'image/svg+xml;charset=utf-8'});
	var img = dom.getElementById("webcam_$ID_webcamoff_img");
	img.src = window.URL.createObjectURL(imgblob);
	img.style.width = container.clientWidth + "px";
	img.style.height = container.clientHeight + "px";
}

this.initButtons = function(mode) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	if (dom.getElementById("webcam_$ID_btns_converted").value != "1") {
		sfu_webcam_init_svginjector();
		SVGInjector(dom.getElementById("webcam_$ID_btns"));
		dom.getElementById("webcam_$ID_btns_converted").value = "1";
		//fix for iOS devices to correctly load svgs
		setTimeout(()=> this.updateButtonStatus("redefine"), 1000);
	}
	if (mode == "capture video") this.updateButtonStatus("idle_only_video");
	else if (mode == "take photos") this.updateButtonStatus("idle_only_pictures");
	else if (mode == "both") this.updateButtonStatus("idle_video_and_pictures");
	else this.updateButtonStatus("idle_only_video");
}

this.updateStatus = function(status) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var container = dom.getElementById("webcam_$ID_inner");
	var wrapper = dom.getElementById("webcam_$ID_wrapper");
	var video = dom.getElementById("webcam_$ID_box");
	var webcamoff = dom.getElementById("webcam_$ID_webcamoff");
	if (status == "idle") {
		webcamoff.style.display = "none";
		wrapper.style.display = "flex";
		video.muted = true;
	}
	else if (status == "off") {
		var img = dom.getElementById("webcam_$ID_webcamoff_img");
		img.style.width = container.clientWidth + "px";
		img.style.height = container.clientHeight + "px";
		video.pause();
		video.src = "";
		video.ontimeupdate = null;
		video.onended = null;
		video.onloadeddata = null;
		video.onerror = null;
		video.load();
		this.updateButtonStatus("hidden");
		wrapper.style.display = "none";
		webcamoff.style.display = "block";
	}
	else if (status == "video_notsupported") {
		container.className = "sfu_file_webcam_inner sfu_webcam_notsupported";
	}
}

this.updateButtonStatus = function(status) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var switchcam = dom.getElementById("webcam_$ID_btn_switchcam");
	var onoff = dom.getElementById("webcam_$ID_btn_onoff");
	var nav = dom.getElementById("webcam_$ID_nav");
	var vid = dom.getElementById("webcam_$ID_btn_video");
	var rec = dom.getElementById("webcam_$ID_btn_record");
	var play = dom.getElementById("webcam_$ID_btn_play");
	var stop = dom.getElementById("webcam_$ID_btn_stop");
	var pause = dom.getElementById("webcam_$ID_btn_pause");
	var pos = dom.getElementById("webcam_$ID_btn_pos");
	var back = dom.getElementById("webcam_$ID_btn_back");
	var fwd = dom.getElementById("webcam_$ID_btn_fwd");
	var tim = dom.getElementById("webcam_$ID_btn_time");
	var pic = dom.getElementById("webcam_$ID_btn_picture");
	var image = dom.getElementById("webcam_$ID_image");
	var screenshot = dom.getElementById("webcam_$ID_screenshot");
	var bar = pos.querySelector(".sfu_file_webcam_btn_bar");
	var pointer = dom.getElementById("webcam_$ID_btn_pointer");
	var webcamOff = dom.getElementById("webcam_$ID_webcamoff");
	
	if (switchcam) switchcam.style.display = "block";
	onoff.style.display = "block";
	//buttons are hidden
	if (status == "hidden") {
		nav.style.display = "none";
		if (switchcam) switchcam.style.display = "none";
	}
	//video recording on progress
	else if (status == "recording") {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_recording";
		vid.style.display = "none";
		rec.style.display = "block";
		rec.style.visibility = "visible";
		rec.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_record sfu_recording");
		stop.style.display = "block";
		stop.style.visibility = "visible";
		play.style.display = "block";
		play.style.visibility = "hidden";
		pause.style.display = "block";
		pause.style.visibility = "hidden";
		pos.style.display = "block";
		pos.style.visibility = "hidden";
		back.style.display = "block";
		back.style.visibility = "hidden";
		fwd.style.display = "block";
		fwd.style.visibility = "hidden";
		tim.style.display = "block";
		tim.style.visibility = "visible";
		pic.style.display = "none";
		image.style.display = "none";
	}
	//video recording finished
	else if (status == "after_recording") {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_stream_ready";
		vid.style.display = "block";
		vid.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_video");
		rec.style.display = "none";
		stop.style.display = "block";
		stop.style.visibility = "hidden";
		play.style.display = "block";
		play.style.visibility = "hidden";
		pause.style.display = "block";
		pause.style.visibility = "hidden";
		pos.style.display = "block";
		pos.style.visibility = "hidden";
		back.style.display = "block";
		back.style.visibility = "hidden";
		fwd.style.display = "block";
		fwd.style.visibility = "hidden";
		tim.style.display = "block";
		tim.style.visibility = "hidden";
		pic.style.display = "none";
		image.style.display = "flex";
	}
	//video is available for playback
	else if (status == "ready_playback") {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_stream_ready";
		vid.style.display = "block";
		vid.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_video");
		rec.style.display = "none";
		stop.style.display = "block";
		stop.style.visibility = "hidden";
		play.style.display = "block";
		play.style.visibility = "visible";
		play.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_play");
		pause.style.display = "block";
		pause.style.visibility = "visible";
		pause.setAttribute("class", "sfu_file_webcam_btn_disabled sfu_file_webcam_btn_pause_disabled");
		pos.style.display = "block";
		pos.style.visibility = "visible";
		back.style.display = "block";
		back.style.visibility = "visible";
		fwd.style.display = "block";
		fwd.style.visibility = "visible";
		tim.style.display = "block";
		tim.style.visibility = "visible";
		pic.style.display = "none";
		image.style.display = "none";
	}
	//a screenshot has been captured
	else if (status == "after_screenshot") {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_stream_ready";
		vid.style.display = "block";
		vid.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_video");
		rec.style.display = "none";
		stop.style.display = "block";
		stop.style.visibility = "hidden";
		play.style.display = "block";
		play.style.visibility = "hidden";
		pause.style.display = "block";
		pause.style.visibility = "hidden";
		pos.style.display = "block";
		pos.style.visibility = "hidden";
		back.style.display = "block";
		back.style.visibility = "hidden";
		fwd.style.display = "block";
		fwd.style.visibility = "hidden";
		tim.style.display = "block";
		tim.style.visibility = "hidden";
		pic.style.display = "none";
		image.style.display = "flex";
	}
	//video playback on progress
	else if (status == "playing") {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_stream_ready";
		vid.style.display = "block";
		vid.setAttribute("class", "sfu_file_webcam_btn_disabled sfu_file_webcam_btn_video_disabled");
		rec.style.display = "none";
		stop.style.display = "block";
		stop.style.visibility = "hidden";
		play.style.display = "block";
		play.style.visibility = "visible";
		play.setAttribute("class", "sfu_file_webcam_btn_disabled sfu_file_webcam_btn_play_disabled");
		pause.style.display = "block";
		pause.style.visibility = "visible";
		pause.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_pause");
		pos.style.display = "block";
		pos.style.visibility = "visible";
		back.style.display = "block";
		back.style.visibility = "visible";
		fwd.style.display = "block";
		fwd.style.visibility = "visible";
		tim.style.display = "block";
		tim.style.visibility = "visible";
		pic.style.display = "none";
		image.style.display = "none";
	}
	//redefine innerHTML for svgs, this is a fix for iOS devices to correctly
	//load svgs
	else if (status == "redefine") {
		if (switchcam) switchcam.innerHTML = switchcam.innerHTML;
		if (onoff) onoff.innerHTML = onoff.innerHTML;
		if (vid) vid.innerHTML = vid.innerHTML;
		if (rec) rec.innerHTML = rec.innerHTML;
		if (play) play.innerHTML = play.innerHTML;
		if (stop) stop.innerHTML = stop.innerHTML;
		if (pause) pause.innerHTML = pause.innerHTML;
		if (back) back.innerHTML = back.innerHTML;
		if (fwd) fwd.innerHTML = fwd.innerHTML;
		if (pic) pic.innerHTML = pic.innerHTML;
		if (bar) bar.innerHTML = bar.innerHTML;
		if (pointer) pointer.innerHTML = pointer.innerHTML;
		if (webcamOff) webcamOff.innerHTML = webcamOff.innerHTML;
	}
	//idle status, waiting for video recording or screenshot capture
	else {
		nav.removeAttribute("style");
		nav.className = "sfu_file_webcam_nav sfu_rec_ready";
		vid.style.display = "none";
		rec.style.display = "none";
		stop.style.display = "none";
		play.style.display = "none";
		pause.style.display = "none";
		pos.style.display = "none";
		back.style.display = "none";
		fwd.style.display = "none";
		tim.style.display = "none";
		pic.style.display = "none";
		image.style.display = "none";
		if (status == "idle_only_video" || status == "idle_video_and_pictures") {
			rec.style.display = "block";
			rec.setAttribute("class", "sfu_file_webcam_btn sfu_file_webcam_btn_record");
		}
		if (status == "idle_only_pictures" || status == "idle_video_and_pictures") {
			pic.style.display = "block";
		}
	}
}

this.updateTimer = function(time) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	if (!time) {
		var video = dom.getElementById("webcam_$ID_box");
		time = video.currentTime;
	}
	var hours = Math.floor(time / 3600);
	time -= hours * 3600;
	var minutes = Math.floor(time / 60);
	time -= minutes * 60;
	var secs = Math.floor(time);
	var msecs = (time - Math.floor(time)) * 1000;
	dom.getElementById("webcam_$ID_btn_time_label").innerHTML = (hours > 0 ? hours + ":" : "") + (minutes < 10 ? "0" : "") + minutes + ":" + (secs < 10 ? "0" : "") + secs;
}

this.updatePlayProgress = function(duration) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	var pointer = dom.getElementById("webcam_$ID_btn_pointer");
	duration = (isFinite(video.duration) ? video.duration : duration);
	var pos = Math.round(video.currentTime / duration * 100);
	pointer.style.left = pos + "%";
}

this.setVideoProperties = function(props) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	for (var prop in props) {
		if (props.hasOwnProperty(prop)) {
			if (prop == "srcObject") {
				try {
					video.srcObject = props["srcObject"];
				}
				catch (error) {
					//fallback to the src property if srcObject not supported
					video.srcObject = null;
					video.src = window.URL.createObjectURL(props["srcObject"]);
				}
			}
			else video[prop] = props[prop];
		}
	}
}

this.videoSize = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	return {width: video.videoWidth, height: video.videoHeight};
}

this.readyState = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	return video.readyState;
}

this.updateImage = function(file) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var screenshot = dom.getElementById("webcam_$ID_screenshot");
	var reader = new FileReader();
	var obj = this;
	reader.onload = function(e) {
		screenshot.src = e.target.result;
		obj.updateButtonStatus("after_screenshot");
	}
	reader.readAsDataURL(file);
}

this.screenshot = function(savefunc, image_type) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	var canvas = dom.getElementById("webcam_$ID_canvas");
	var screenshot = dom.getElementById("webcam_$ID_screenshot");
	canvas.width = video.videoWidth;
	canvas.height = video.videoHeight;
	var ctx = canvas.getContext('2d');
	ctx.drawImage(video, 0, 0, video.videoWidth, video.videoHeight);
	screenshot.src = canvas.toDataURL('image/webp');
	if (savefunc != null) {
		//the following commands will initialize toBlob function in case that it
		//does not exist; initialization will be executed only once
		if (!window["sfu_toBlob_function_initialized"]) {
			sfu_webcam_initialize_toBlob();
		}
		if (canvas.toBlob) {
			//convert the captured screenshot into an image file
			canvas.toBlob(
				function(blob) { savefunc(blob); },
				image_type
			);
		}
	}
}

this.play = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	video.muted = false;
	video.play();	
}

this.pause = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	video.pause();	
}

this.back = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	video.src = video.src;
	video.currentTime = 0;
}

this.fwd = function(duration) {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	video.currentTime = (isFinite(video.duration) ? video.duration : duration * 2);
}

this.ended = function() {
	var dom = (<?php echo ( $params["muioverridecssmethod"] == 'shadow-dom' ? 'true' : 'false' ); ?> ? document.getElementById('simple_file_upload_block_$ID').dom : document);
	var video = dom.getElementById("webcam_$ID_box");
	video.src = video.src;
}
/* do not change this line */}
</script><?php /****************************************************************
               the following lines contain the HTML output 
****************************************************************************/ ?>
<div id="webcam_$ID" class="sfu_file_webcam" style="<?php echo esc_html($styles); ?>">
	<div id="webcam_$ID_inner" class="sfu_file_webcam_inner">
		<label id="webcam_$ID_notsupported" class="sfu_webcam_notsupported_label" style="display:none;"><?php echo esc_html(SFU_ERROR_WEBCAM_NOTSUPPORTED); ?></label>
		<img id="webcam_$ID_btns" src="<?php echo esc_url(SFU_IMAGE_MEDIA_BUTTONS); ?>" style="display:none;" />
<?php if ( $params["webcamswitch"] == "true" ): ?>
		<svg viewBox="0 0 8 8" id="webcam_$ID_btn_switchcam" class="sfu_file_webcam_btn sfu_file_webcam_btn_switchcam" onclick="sfu_webcam_switch<?php echo ( SFU_VAR("SFU_WEBCAMSWITCHMODE") == "side" ? "" : "_devices" ) ?>($ID);" style="display:none;"><use xlink:href="#loop-circular"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_SWITCHCAM_BTN); ?></title></rect></svg>
<?php endif ?>
		<svg viewBox="0 0 8 8" id="webcam_$ID_btn_onoff" class="sfu_file_webcam_btn sfu_file_webcam_btn_onoff" onclick="sfu_webcam_onoff($ID);" style="display:none;"><use xlink:href="#power-standby"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_TURNONOFF_BTN); ?></title></rect></svg>
		<div id="webcam_$ID_wrapper" class="sfu_file_webcam_wrapper">
			<div id="webcam_$ID_image" class="sfu_file_webcam_image" style="display:none;">
				<img id="webcam_$ID_screenshot" class="sfu_file_webcam_screenshot" onerror="sfu_webcam_screenshot_error($ID);" />
				<canvas id="webcam_$ID_canvas" style="display:none;"></canvas>
			</div>
			<video playsinline autoplay="true" id="webcam_$ID_box" class="sfu_file_webcam_box"><?php echo esc_html(SFU_ERROR_WEBCAM_NOTSUPPORTED); ?></video>
		</div>
		<div class="sfu_file_webcam_nav_container">
			<div id="webcam_$ID_nav" class="sfu_file_webcam_nav sfu_rec_ready" style="display:none;">
				<input id="webcam_$ID_btns_converted" type="hidden" value="" />
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_video" class="sfu_file_webcam_btn sfu_file_webcam_btn_video" onclick="sfu_webcam_golive($ID);"><use xlink:href="#video"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_GOLIVE_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_record" class="sfu_file_webcam_btn sfu_file_webcam_btn_record" onclick="sfu_webcam_start_rec($ID);"><use xlink:href="#media-record"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_RECVIDEO_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_stop" class="sfu_file_webcam_btn sfu_file_webcam_btn_stop" onclick="sfu_webcam_stop_rec($ID);"><use xlink:href="#media-stop"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_STOPREC_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_play" class="sfu_file_webcam_btn sfu_file_webcam_btn_play" onclick="sfu_webcam_play($ID);"><use xlink:href="#media-play"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_PLAY_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_pause" class="sfu_file_webcam_btn sfu_file_webcam_btn_pause" onclick="sfu_webcam_pause($ID);"><use xlink:href="#media-pause"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_PAUSE_BTN); ?></title></rect></svg>
				<div id="webcam_$ID_btn_pos" class="sfu_file_webcam_btn_pos">
					<svg viewBox="0 0 8 8" class="sfu_file_webcam_btn_bar" preserveAspectRatio="none"><use xlink:href="#minus"></use></svg>
					<svg viewBox="1 1 6 6" id="webcam_$ID_btn_pointer" class="sfu_file_webcam_btn_pointer" preserveAspectRatio="none"><use xlink:href="#media-stop" transform="rotate(0)"></use></svg>
				</div>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_back" class="sfu_file_webcam_btn sfu_file_webcam_btn_back" onclick="sfu_webcam_back($ID);"><use xlink:href="#media-skip-backward"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_GOBACK_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_fwd" class="sfu_file_webcam_btn sfu_file_webcam_btn_fwd" onclick="sfu_webcam_fwd($ID);"><use xlink:href="#media-skip-forward"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_GOFWD_BTN); ?></title></rect></svg>
				<svg viewBox="0 0 8 8" id="webcam_$ID_btn_picture" class="sfu_file_webcam_btn sfu_file_webcam_btn_picture" onclick="sfu_webcam_take_picture($ID);"><use xlink:href="#aperture"></use><rect width="8" height="8" fill="transparent"><title><?php echo esc_attr(SFU_WEBCAM_TAKEPIC_BTN); ?></title></rect></svg>
				<div id="webcam_$ID_btn_time" class="sfu_file_webcam_btn_time">
					<table class="sfu_file_webcam_btn_time_tb">
						<tbody>
							<tr class="sfu_file_webcam_btn_time_tr">
								<td class="sfu_file_webcam_btn_time_td">
									<label id="webcam_$ID_btn_time_label">00:00</label>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<div id="webcam_$ID_webcamoff" class="sfu_file_webcam_off" style="display:none;">
			<svg viewBox="-2 -2 12 12"><use xlink:href="#video"></use></svg>
			<img id="webcam_$ID_webcamoff_img" src="" />
		</div>
	</div>
</div>
<?php }

function sfu_message_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$dataEnc = sfu_encode_array_to_string($data);
?><style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].message.init = function() {
	
	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderMessage';
	sfu_create_react_dom('r_sfu_message_$ID', data);
	sfu_render_react_component(data);

	this.update = function(data) { GlobalData.SFU[$ID].RR('message')?.update(data, this._getFiles); }
	this.reset = function() { GlobalData.SFU[$ID].RR('message')?.reset(); }
	this._getFiles = () => ( sfu_get_filelist($ID) );
}
</script>
<div id="r_sfu_message_$ID"></div>
<?php }

function sfu_consent_template($data) {?>
<?php
	$this->add_theme_props($data);
	$data["consentquestion"] = $data["params"]["consentquestion"];
	$data["consentdisclaimer"] = $data["params"]["consentdisclaimer"];
	$data["forceSpecificity"] = $data["params"]["muioverridecssmethod"];
	unset($data["params"]);
	$data["consentyes_label"] = SFU_CONSENTYES;
	$data["consentno_label"] = SFU_CONSENTNO;
	$dataEnc = sfu_encode_array_to_string($data);
?><style></style>
<script type="text/javascript">
GlobalData.SFU[$ID].consent.init = function() {

	let data = JSON.parse(sfu_plugin_decode_string('<?php echo esc_html($dataEnc); ?>'));
	data.slot = 'renderConsent';
	sfu_create_react_dom('r_sfu_consent_$ID', data);
	sfu_render_react_component(data);

	this.attachActions = function(completeaction) { GlobalData.SFU[$ID].RR('consent')?.attachActions(completeaction); }
	this.consentCompleted = function() { return GlobalData.SFU[$ID].RR('consent')?.consentCompleted(); }
	this.update = function(action) { GlobalData.SFU[$ID].RR('consent')?.update(action); }
}
</script>
<div id="r_sfu_consent_$ID"></div>
<?php }

}