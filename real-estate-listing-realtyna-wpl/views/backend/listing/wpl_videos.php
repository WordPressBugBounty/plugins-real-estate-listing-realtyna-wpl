<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

_wpl_import('libraries.flex');
_wpl_import('libraries.property');
_wpl_import('libraries.items');

class wpl_listing_controller extends wpl_controller
{
	public function display()
	{
		/** check permission: the same WPL access the wizard page requires **/
		$this->assert_wpl_access('propertywizard');
		$function = wpl_request::getVar('wpl_function');
		
        // Check Nonce
        if(!wpl_security::verify_nonce(wpl_request::getVar('_wpnonce', ''), 'wpl_listing')) {
			$this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('The security nonce is not valid!')));
		}
        
		/** pid came from the request and was never checked against the caller **/
		$pid = $this->assert_can_edit_property(wpl_request::getVar('pid'));

		/** the handlers below read pid and kind from the request again: hand them the checked ID and the listing's own kind,
		    so "5/../../" or kind=2 (the user profile folders) can't steer a path elsewhere **/
		wpl_request::setVar('pid', $pid);
		wpl_request::setVar('kind', (int) wpl_property::get_property_kind($pid));

		if($function == 'upload')$this->upload();
		elseif($function == 'title_update') wpl_items::update_file(wpl_request::getVar('video'), wpl_request::getVar('pid'),  array('item_extra1'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'desc_update') wpl_items::update_file(wpl_request::getVar('video'), wpl_request::getVar('pid'),  array('item_extra2'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'thumb_update') wpl_items::update_file(wpl_request::getVar('video'), wpl_request::getVar('pid'),  array('item_extra3'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'cat_update') wpl_items::update_file(wpl_request::getVar('video'), wpl_request::getVar('pid'),  array('item_cat'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'delete_video') wpl_items::delete_file(wpl_request::getVar('video'), wpl_request::getVar('pid'), wpl_request::getVar('kind'));
		elseif($function == 'sort_videos') wpl_items::sort_items(wpl_request::getVar('pid'), wpl_request::getVar('order'), 'item_name', wpl_request::getVar('kind'));
		elseif($function == 'change_status') wpl_items::update_file(wpl_request::getVar('video'), wpl_request::getVar('pid'),  array('enabled'=>wpl_request::getVar('enabled')), wpl_request::getVar('kind'));
		elseif($function == 'embed_video')
		{
			/** the embed code is printed raw on the property page, so only users trusted with unfiltered HTML may store more than iframe/video markup **/
			$embed = stripslashes((string) wpl_request::getVar('embedcode'));
			if(!current_user_can('unfiltered_html')) $embed = wpl_items::sanitize_embed($embed);
			$thumbnail = esc_url_raw((string) wpl_request::getVar('thumbnail'), array('http', 'https'));

			if(wpl_request::getVar('item_id') != -1)
			{
				/** item_id came from the request: it must be an embed of the listing checked above **/
				$embed_item_id = (int) wpl_request::getVar('item_id');
				$owned = wpl_db::select(wpl_db::prepare("SELECT `id` FROM `#__wpl_items` WHERE `id` = %d AND `parent_id` = %d AND `parent_kind` = %d AND `item_type` = 'video' AND `item_cat` = 'video_embed'", $embed_item_id, wpl_request::getVar('pid'), wpl_request::getVar('kind', 0)), 'loadResult');
				if(!$owned) exit;

				wpl_items::update($embed_item_id,[
					'item_name'=>wpl_request::getVar('title'),
					'item_extra1'=>wpl_request::getVar('desc'),
					'item_extra2'=>$embed,
					'item_extra3'=>$thumbnail
				]);
			}
			else
			{
				$item = [
					'parent_id'=>wpl_request::getVar('pid'),
					'parent_kind'=>wpl_request::getVar('kind'),
					'item_type'=>'video',
					'item_cat'=>'video_embed',
					'item_name'=>wpl_request::getVar('title'),
					'creation_date'=>gmdate("Y-m-d H:i:s"),
					'item_extra1'=>wpl_request::getVar('desc'),
					'item_extra2'=>$embed,
					'item_extra3'=>$thumbnail,
					'index'=>'1.00'
				];
				$id = wpl_items::save($item);
				wpl_esc::e($id);
			}
		}
		elseif($function == 'del_embed_video')
		{
			$embed_item_id = (int) wpl_request::getVar('item_id');
			$owned = $embed_item_id > 0 ? wpl_db::select(wpl_db::prepare("SELECT `id` FROM `#__wpl_items` WHERE `id` = %d AND `parent_id` = %d AND `parent_kind` = %d AND `item_type` = 'video' AND `item_cat` = 'video_embed'", $embed_item_id, wpl_request::getVar('pid'), wpl_request::getVar('kind', 0)), 'loadResult') : false;
			if($owned) wpl_items::delete($embed_item_id);
		}
	}
	
	public function upload()
	{
		/** import upload library **/
		_wpl_import('assets.packages.ajax_uploader.UploadHandler');
		$kind = wpl_request::getVar('kind', 0);
		$property_id = wpl_request::getVar('pid');
        
        // Get blog ID of property
        $blog_id = wpl_property::get_blog_id($property_id);
        
		$params = array();
		$params['accept_ext'] = wpl_flex::get_field_options(567);

		$extensions = wpl_global::filter_extensions(explode(',',$params['accept_ext']['ext_file']));

		/** the list is built into a regex, so quote it; an ext_file of '.*' matched everything **/
		$extensionsStr = implode('|', array_map('preg_quote', $extensions));

		/** an empty list must reject everything rather than compile to /\.()$/ **/
		if($extensionsStr === '') return;
		$file_size = intval($params['accept_ext']['file_size']);
		if(empty($file_size)) {
			$file_size = 10000;
		}
		$custom_op = array(
            'upload_dir' => wpl_global::get_upload_base_path($blog_id),
            'upload_url' => wpl_global::get_upload_base_url($blog_id),
            'accept_file_types' => '/\.('.$extensionsStr.')$/i',
            'max_file_size' => $file_size * 1000 ,
            'min_file_size' => 1,
            'max_number_of_files' => null
		);

		$upload_handler = new wpl_UploadHandler($custom_op);
		$response = json_decode($upload_handler->json_response ?? '');
		
		if(isset($response->files[0]->error)) return;		
		$attachment_categories = wpl_items::get_item_categories('addon_video', $kind);
		
		// get item category with first index
		$item_cat = reset($attachment_categories)->category_name;
		$index = floatval(wpl_items::get_maximum_index($property_id, 'video', $kind, $item_cat))+1.00;
		
		$item = array('parent_id'=>$property_id,'parent_kind'=>$kind,'item_type'=>'video',
				'item_cat'=>$item_cat,'item_name'=>$response->files[0]->name,'creation_date'=>gmdate("Y-m-d H:i:s"),'index'=>$index);
		
		wpl_items::save($item);
	}
}