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

		if($function == 'upload') $this->upload();
		elseif($function == 'title_update') wpl_items::update_file(wpl_request::getVar('image'), wpl_request::getVar('pid'), array('item_extra1'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'desc_update') wpl_items::update_file(wpl_request::getVar('image'), wpl_request::getVar('pid'), array('item_extra2'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'cat_update') wpl_items::update_file(wpl_request::getVar('image'), wpl_request::getVar('pid'), array('item_cat'=>wpl_request::getVar('value')), wpl_request::getVar('kind'));
		elseif($function == 'delete_image') wpl_items::delete_file(wpl_request::getVar('image'), wpl_request::getVar('pid'), wpl_request::getVar('kind'));
		elseif($function == 'sort_images') wpl_items::sort_items(wpl_request::getVar('pid'), wpl_request::getVar('order'), 'item_name', wpl_request::getVar('kind'));
		elseif($function == 'change_status') wpl_items::update_file(wpl_request::getVar('image'), wpl_request::getVar('pid'), array('enabled'=>wpl_request::getVar('enabled')), wpl_request::getVar('kind'));
        elseif($function == 'save_external_images') $this->save_external_images();
        elseif($function == 'delete_all_images') $this->delete_all_images();
	}
	
	/**
	 * Answers an upload request with an error, in the shape jQuery File Upload expects
	 *
	 * The uploader reads data.result.files and shows file.error against the file. Sending
	 * nothing at all - which is what the bare returns in upload() used to do - fails the
	 * JSON parse instead, and the wizard then leaves its progress bar on screen with no
	 * message, so a rejected upload is indistinguishable from one that is still running.
	 *
	 * @author Realtyna <info@realtyna.com>
	 * @param string $error
	 * @return void
	 */
	private function upload_error($error)
	{
		$file = new stdClass();
		$file->name = (string) wpl_request::getVar('name', '');
		$file->error = $error;

		echo wp_json_encode(array('files' => array($file)));
		exit;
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
		$params['accept_ext'] = wpl_flex::get_field_options(300);

		$extensions = explode(',',$params['accept_ext']['ext_file']);

		/** the allowlist runs last so a filter cannot put a dangerous extension back **/
		$extensions = wpl_global::filter_extensions(apply_filters('wpl_listing_controller/gallery/upload/accept_ext', $extensions));

		/** the list is built into a regex, so quote it; an ext_file of '.*' matched everything **/
		$extensionsStr = implode('|', array_map('preg_quote', $extensions));

		/** an empty list must reject everything rather than compile to /\.()$/ **/
		if($extensionsStr === '')
		{
			/** answer in the shape the uploader expects; a bare return sent an empty body,
				which the JSON parse rejected and left the progress bar running for ever **/
			$this->upload_error(wpl_esc::return_html_t('No file type is allowed for upload. Check the accepted extensions of this field.'));
		}
		$file_size = intval($params['accept_ext']['file_size']);
		if(empty($file_size)) {
			$file_size = 10000;
		}
		$upload_handler = new wpl_UploadHandler([
			'upload_dir' => wpl_global::get_upload_base_path($blog_id),
			'upload_url' => wpl_global::get_upload_base_url($blog_id),
			'accept_file_types' => '/\.('.$extensionsStr.')$/i',
			'max_file_size' => $file_size*1000,
			'min_file_size' => 1,
			'max_number_of_files' => null
		]);
		$response = json_decode($upload_handler->json_response ?? '');

		/** the handler has already written its own JSON, error included, so this one returns
			bare on purpose - anything echoed here would be appended to a complete body **/
		if(isset($response->files[0]->error)) return;
		$image_categories = wpl_items::get_item_categories('gallery', $kind);
		
		// get item category with first index
		$item_cat = reset($image_categories)->category_name;
		$index = floatval(wpl_items::get_maximum_index($property_id, 'gallery', $kind, $item_cat))+1.00;
		$uploadedFile = $response->files[0];

		$uploadedFile = apply_filters('wpl_listing_controller/gallery/upload/before_save', $uploadedFile, $property_id);

		$item = array('parent_id'=>$property_id, 'parent_kind'=>$kind, 'item_type'=>'gallery',
				'item_cat'=>$item_cat, 'item_name'=>$uploadedFile->name, 'creation_date'=>gmdate("Y-m-d H:i:s"), 'index'=>$index);
		
		wpl_items::save($item);
	}
    
    public function save_external_images()
    {
        $kind = wpl_request::getVar('kind', 0);
        $pid = wpl_request::getVar('pid');
        $links_str = wpl_request::getVar('links', '');
        $type = 'gallery';
        $category = wpl_request::getVar('category', 'external');
        
        $links_str = str_replace(";", '<-->', $links_str);
        $links_str = str_replace(",", '<-->', $links_str);
        $links_str = str_replace("\r\n", '<-->', $links_str);
        $links_str = str_replace("\n", '<-->', $links_str);
        
        $links = explode('<-->', $links_str);
        foreach($links as $link)
        {
            $link = trim($link ?? '', ',; ');
            if(trim($link) == '') continue;

            // Only accept http(s) image URLs; reject javascript:, data:, and other schemes
            $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
            if(!in_array($scheme, array('http', 'https'), true)) continue;

            // The link is printed in src/content attributes; esc_url_raw drops quotes and angle brackets
            $link = esc_url_raw($link, array('http', 'https'));
            if($link === '') continue;

            // get item category with first index
            $index = floatval(wpl_items::get_maximum_index($pid, $type, $kind, $category))+1.00;
            $name = 'external_image'.$index;
        
            $item = array('parent_id'=>$pid, 'parent_kind'=>$kind, 'item_type'=>$type, 'item_cat'=>$category, 'item_name'=>$name, 'creation_date'=>gmdate("Y-m-d H:i:s"), 'index'=>$index, 'item_extra3'=>$link);
            wpl_items::save($item);
        }
		
        exit;
    }
    
    public function delete_all_images()
    {
        $kind = wpl_request::getVar('kind', 0);
        $pid = wpl_request::getVar('pid');
        
        $images = wpl_items::get_items($pid, 'gallery', $kind);
        foreach($images as $image) wpl_items::delete_file($image->item_name, $pid, $kind);
        
        $this->response(array('success'=>1));
    }
}