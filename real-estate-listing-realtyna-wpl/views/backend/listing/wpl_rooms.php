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

		wpl_request::setVar('pid', $pid);
		wpl_request::setVar('kind', (int) wpl_property::get_property_kind($pid));

		if($function == 'save_room') $this->save_room();
		elseif($function == 'delete_room') $this->delete_room();
	}
	
	public function save_room()
	{
		$pid = wpl_request::getVar('pid');
		$kind = wpl_request::getVar('kind');
		$room_name = wpl_request::getVar('room_name');
		$room_type_id = wpl_request::getVar('room_type_id');
		$x = wpl_request::getVar('x_param');
		$y = wpl_request::getVar('y_param');
		$index = floatval(wpl_items::get_maximum_index($pid, 'rooms', $kind))+1.00;
        
		$item = array('parent_id'=>$pid, 'parent_kind'=>$kind, 'item_type'=>'rooms', 'item_cat'=>$room_type_id, 'item_name'=>$room_name, 
					  'creation_date'=>gmdate("Y-m-d H:i:s"), 'index'=>$index, 'item_extra1'=>$x, 'item_extra2'=>$y);
		
		$id = wpl_items::save($item);
		
		$res = (int) $id;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = $id;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
	}
	
	public function delete_room()
	{
		$pid = $this->assert_can_edit_property(wpl_request::getVar('pid'));
        $item_id = (int) wpl_request::getVar('item_id');
        
		$owned = $item_id > 0 ? wpl_db::select(wpl_db::prepare("SELECT `id` FROM `#__wpl_items` WHERE `id` = %d AND `parent_id` = %d AND `parent_kind` = %d AND `item_type` = 'rooms'", $item_id, $pid, (int) wpl_property::get_property_kind($pid)), 'loadResult') : false;
        
		/** deleting the room **/
		if($owned) $result = wpl_items::delete($item_id);
		else $result = false;
		
		$res = (int) $result;
		$message = $res ? wpl_esc::return_html_t('Deleted.') : wpl_esc::return_html_t('Error Occured.');
		$data = $item_id;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
	}
}