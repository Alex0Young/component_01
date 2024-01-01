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

class SFU_UploaderTemplate_Custom1 extends SFU_Original_Template {

private static $instance = null;

}