<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

_wpl_import('libraries.flex');
_wpl_import('libraries.property');
_wpl_import('libraries.locations');
_wpl_import('libraries.render');
_wpl_import('libraries.items');

class wpl_listing_controller extends wpl_controller
{
	public $tpl_path = 'views.backend.listing.tmpl';
	public $tpl;

    /**
     * Confirms $table_name/$table_column is a field the property wizard renders
     *
     * Both arrived from the request and were written without any check. wpl_db::set() prefixes the
     * table through wpl_db::_prefix(), where '#__users' resolves to the WordPress users table, so
     * the endpoint could be pointed at wp_users and used to overwrite an administrator's password.
     *
     * @param string $table_name
     * @param string $table_column
     * @param int $property_id
     */
    private function assert_editable_property_field($table_name, $table_column, $property_id)
    {
        $table_name = (string) $table_name;
        $table_column = (string) $table_column;

        $kind = wpl_property::get_property_kind($property_id);

        /** administrators edit the whole record, other users only what the wizard renders **/
        $is_admin = wpl_users::is_administrator();
        $map = $is_admin
            ? wpl_flex::get_kind_field_map($kind)
            : wpl_flex::get_kind_field_map($kind, 'pwizard', 1);

        $allowed = isset($map[$table_name]);

        if($allowed and $is_admin) $allowed = in_array($table_column, (array) wpl_db::columns($table_name), true);
        elseif($allowed) $allowed = in_array($table_column, $map[$table_name], true);

        if(!$allowed)
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('This field cannot be edited here.')));
        }
    }

    private function is_rich_text_column($table_column, $property_id)
    {
        $kind = wpl_property::get_property_kind($property_id);
        $columns = wpl_db::select(wpl_db::prepare("SELECT `table_column` FROM `#__wpl_dbst` WHERE `kind` = %d AND `type` = 'textarea'", $kind), 'loadColumn');

        foreach((array) $columns as $column)
        {
            if($column and ($table_column === $column or strpos((string) $table_column, $column.'_') === 0)) return true;
        }

        return false;
    }

    private function clean_rich_text($value)
    {
        if(!is_string($value) or current_user_can('unfiltered_html')) return $value;
        return wp_slash(strip_shortcodes(wp_kses_post(wp_unslash($value))));
    }

	public function display()
	{
		/** check permission: the same WPL access the wizard page requires **/
		$this->assert_wpl_access('propertywizard');
		$function = wpl_request::getVar('wpl_function');
        
        // Check Nonce
        if(!wpl_security::verify_nonce(wpl_request::getVar('_wpnonce', ''), 'wpl_listing') and !wpl_security::verify_nonce(wpl_request::getVar('_wpnonce', ''), 'wpl_users')) {
			$this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('The security nonce is not valid!')));
		}

		if($function == 'save')
		{
			$table_name = wpl_request::getVar('table_name');
			$table_column = wpl_request::getVar('table_column');
			$value = wpl_request::getVar('value');
			$item_id = wpl_request::getVar('item_id');
			
			$this->save($table_name, $table_column, $value, $item_id);
		}
		elseif($function == 'location_save')
		{
			$table_name = wpl_request::getVar('table_name');
			$table_column = wpl_request::getVar('table_column');
			$value = wpl_request::getVar('value');
			$item_id = wpl_request::getVar('item_id');
			
			$this->location_save($table_name, $table_column, $value, $item_id);
		}
		elseif($function == 'get_locations')
		{
			$location_level = wpl_request::getVar('location_level');
			$parent = wpl_request::getVar('parent');
			$current_location_id = wpl_request::getVar('current_location_id');
            $field_id = wpl_request::getVar('field_id', 41);
			
			$this->get_locations($location_level, $parent, $current_location_id, $field_id);
		}
		elseif($function == 'finalize')
		{
			$item_id = wpl_request::getVar('item_id');
			$mode = wpl_request::getVar('mode');
			$value = wpl_request::getVar('value', 1);
			
			$this->finalize($item_id, $mode, $value);
		}
        elseif($function == 'item_save') $this->item_save();
        elseif($function == 'remove_items') $this->remove_items();
        elseif($function == 'get_parents') $this->get_parents();
        elseif($function == 'set_parent') $this->set_parent();
        elseif($function == 'save_multilingual') $this->save_multilingual();
        elseif($function == 'get_suggestions') $this->get_suggestions();
	}
	
	private function save($table_name, $table_column, $value, $item_id)
	{
		$item_id = $this->assert_can_edit_property($item_id);
		$this->assert_editable_property_field($table_name, $table_column, $item_id);

		$field_type = wpl_global::get_db_field_type($table_name, $table_column);
		if($field_type == 'datetime' or $field_type == 'date') $value = wpl_render::derender_date($value);

		if($table_name == 'wpl_properties' and in_array($table_column, array('sp_featured', 'sp_hot'), true)) $value = (int) $value;

		if($this->is_rich_text_column($table_column, $item_id)) $value = $this->clean_rich_text($value);

        $res = wpl_db::set($table_name, $item_id, $table_column, $value, 'id');

		if($res and $table_name == 'wpl_properties') wpl_events::trigger('edit_property_field', array('id' => $item_id, 'table_column' => $table_column, 'value' => $value));

		$res = (int) $res;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;

		$this->response(array('success'=>$res, 'message'=>$message, 'data'=>$data));
	}
    
    private function save_multilingual()
	{
        $dbst_id = wpl_request::getVar('dbst_id');
        $value = stripslashes(wpl_request::getVar('value', ''));
        $item_id = $this->assert_can_edit_property(wpl_request::getVar('item_id'));
        $lang = wpl_request::getVar('lang');

        $field = wpl_flex::get_field($dbst_id);

        /** dbst_id came from the request, so confirm it belongs to this property's kind **/
        if(!$field or (int) $field->kind !== (int) wpl_property::get_property_kind($item_id))
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('This field cannot be edited here.')));
        }

        if((!wpl_users::is_administrator() and empty($field->pwizard)) or !preg_match('/^[A-Za-z]{2,3}(?:[_-][A-Za-z0-9]{2,12}){0,3}$/D', (string) $lang))
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('This field cannot be edited here.')));
        }

        if($field->type == 'textarea' and !current_user_can('unfiltered_html')) $value = strip_shortcodes(wp_kses_post($value));

        $table_name = $field->table_name;
        $table_column1 = wpl_addon_pro::get_column_lang_name($field->table_column, $lang, false);
        $default_language = wpl_addon_pro::get_default_language();
        
        $table_column2 = NULL;
        if(strtolower($default_language) == strtolower($lang)) $table_column2 = wpl_addon_pro::get_column_lang_name($field->table_column, $lang, true);
        
		wpl_db::set($table_name, $item_id, $table_column1, $value, 'id');
        if($table_column2) wpl_db::set($table_name, $item_id, $table_column2, $value, 'id');

        if($field->type == 'meta_desc') wpl_db::set($table_name, $item_id, 'meta_description_manual', 1, 'id');
        elseif($field->type == 'meta_key') wpl_db::set($table_name, $item_id, 'meta_keywords_manual', 1, 'id');
        
		$res = 1;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);
		
		$this->response($response);
	}
	
	private function location_save($table_name, $table_column, $value, $item_id)
	{
		$item_id = $this->assert_can_edit_property($item_id);
		$this->assert_editable_property_field($table_name, $table_column, $item_id);

		$location_settings = wpl_global::get_settings('3'); # location settings
		
		$location_level = str_replace('_id', '', $table_column ?? '');
		$location_level = substr($location_level, -1);
		
		if($table_column == 'zip_id') $location_level = 'zips';
		
		$location_data = wpl_locations::get_location($value, $location_level);
		$location_name_column = $location_level != 'zips' ? 'location'.$location_level.'_name' : 'zip_name';

		/** clearing a location select sends an empty value, and an id with no row behind it
			returns nothing - so read the name defensively rather than off a null **/
		$location_name = $location_data->name ?? '';

		/** update property location data **/
		if($location_settings['location_method'] == 2 or ($location_settings['location_method'] == 1 and in_array($location_level, array(1, 2)))) $res = wpl_db::update($table_name, array($table_column=>$value, $location_name_column => $location_name), 'id', $item_id);
		else $res = wpl_db::update($table_name, array($location_name_column=>$value), 'id', $item_id);
		
		$res = (int) $res;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
	}
	
	private function get_locations($location_level, $parent, $current_location_id = '', $field_id = 41)
	{
		// Sanitize the request-controlled values that get echoed into the HTML built below.
		// $location_level and $field_id were concatenated raw into attribute values and into
		// the inline onchange handler, and that markup is returned as $response['html'] and
		// injected into the page with .after() by wpl_load_location_select() in
		// libraries/dbst_wizard/locations.php. A payload closing the attribute and the tag
		// would therefore execute in the listing editor's session.
		//
		// Both have a narrow real domain, so they are constrained rather than escaped:
		// $location_level is a numeric level or the literal 'zips' sentinel the wizard sends
		// past zipcode_parent_level, and $field_id is a flex field id. This also keeps
		// $location_level safe for the "#__wpl_location{$level}" table name that
		// wpl_locations::get_locations() builds, and it fixes 'zips' <= 2 style comparisons
		// that PHP 8 evaluates differently from PHP 7.
		//
		// $current_location_id is only compared (==) against a row id below and never
		// echoed, so it is deliberately left alone.
		//
		// Mirrors the fix in views/frontend/property_listing/wpl_ajax.php. Unlike that one,
		// this controller is already behind the 'propertywizard' access check and a nonce check
		// in display(), so this is defence in depth rather than an anonymous entry point.
		$location_level = strtolower((string) $location_level) === 'zips' ? 'zips' : (int) $location_level;
		$field_id = (int) $field_id;

		$location_data = wpl_locations::get_locations($location_level, $parent, '', '', '`name` ASC', '');
		$location_settings = wpl_global::get_settings('3'); # location settings

		$location_field = wpl_flex::get_field($field_id);
		$is_mandatory = in_array(intval($location_field->mandatory), array(1, 2));

		$res = count($location_data) ? 1 : 0;
		if(!is_numeric($parent)) $res = 1;
		
		$message = $res ? wpl_esc::return_html_t('Fetched.') : wpl_esc::return_html_t('Error Occured.');
		$data = $location_data;
		$html = '';
		
		/** website is configured to use location text **/
		if($location_settings['location_method'] == 1 and ($location_level >= 3 or $location_level == 'zips'))
		{
			$html = '<input type="text" name="location'.$location_level.'_name" id="wpl_listing_location'.$location_level.'_select" onchange="wpl_listing_location_change(\''.$field_id.'\', \''.$location_level.'\', this.value);" />';
		}
		/** website is configured to use location database **/
		elseif($location_settings['location_method'] == 2 or ($location_settings['location_method'] == 1 and $location_level <= 2))
		{
			$html = '<select name="location'.$location_level.'_id" id="wpl_listing_location'.$location_level.'_select" onchange="wpl_listing_location_change(\''.$field_id.'\', \''.$location_level.'\', this.value);" class="'.((is_numeric($location_level) and $location_level <= 2) ? 'wpl_location_indicator_selectbox' : '').'">';
			$html .= '<option value="0">'.wpl_esc::return_html_t('Select').'</option>';
			
			foreach($location_data as $location)
			{
				$html .= '<option value="'.$location->id.'" '.($current_location_id == $location->id ? 'selected="selected"' : '').'>'.wpl_esc::return_html_t($location->name).'</option>';
			}
			
			$html .= '</select>';
		}
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data, 'html'=>$html, 'keyword'=>wpl_esc::return_html_t($location_settings['location'.$location_level.'_keyword']), 'mandatory'=>$is_mandatory);

		$this->response($response);
	}
	
	private function finalize($item_id, $mode, $value = 1)
	{
		$item_id = $this->assert_can_edit_property($item_id);

		if($value) wpl_property::finalize($item_id, $mode);
		else wpl_property::unfinalize($item_id);
		
		$res = 1;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
	}
    
    private function item_save()
	{
		$parent_id = $this->assert_can_edit_property(wpl_request::getVar('item_id', 0));

		$kind = (int) wpl_property::get_property_kind($parent_id);
        $item_type = wpl_request::getVar('item_type', '');
        $item_cat = wpl_request::getVar('item_cat', '');

        /** media items have their own handlers with their own checks; this generic save must not create them **/
        if(in_array(strtolower(trim((string) $item_type)), array('gallery', 'video', 'attachment'), true))
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('This item type cannot be saved here.'), 'data'=>NULL));
        }

        $item_name = wpl_request::getVar('value', '');
        $item_extra1 = wpl_request::getVar('item_extra1', '');
        $item_extra2 = wpl_request::getVar('item_extra2', '');
        $item_extra3 = wpl_request::getVar('item_extra3', '');
        
        $item_id = wpl_db::select(wpl_db::prepare("SELECT `id` FROM `#__wpl_items` WHERE `parent_kind` = %d AND `parent_id` = %d AND `item_type` = %s AND `item_cat` = %s", $kind, $parent_id, $item_type, $item_cat), 'loadResult');
        
        $item = array('parent_id'=>$parent_id, 'parent_kind'=>$kind, 'item_type'=>$item_type, 'item_cat'=>$item_cat, 'item_name'=>$item_name, 
					  'creation_date'=>gmdate("Y-m-d H:i:s"), 'index'=>'1.00', 'item_extra1'=>$item_extra1, 'item_extra2'=>$item_extra2, 'item_extra3'=>$item_extra3);
		
		wpl_items::save($item, $item_id);
        
		$res = 1;
		$message = $res ? wpl_esc::return_html_t('Saved.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
	}
    
    private function remove_items()
    {
		$parent_id = $this->assert_can_edit_property(wpl_request::getVar('item_id', 0));

		$kind = (int) wpl_property::get_property_kind($parent_id);
        $item_type = wpl_request::getVar('item_type', '');
        $item_cat = wpl_request::getVar('item_cat', '');

		$where = wpl_db::prepare('`parent_kind` = %d AND `parent_id`= %d', $kind, $parent_id);
		if(trim($item_type ?? '')) {
			$where .= wpl_db::prepare(' AND `item_type` = %s', $item_type);
		}
		if(trim($item_cat ?? '')) {
			$where .= wpl_db::prepare(' AND `item_cat` = %s', $item_cat);
		}
        wpl_db::q('DELETE FROM `#__wpl_items` WHERE ' . $where);
        
		$res = 1;
		$message = $res ? wpl_esc::return_html_t('Items removed.') : wpl_esc::return_html_t('Error Occured.');
		$data = NULL;
		
		$response = array('success'=>$res, 'message'=>$message, 'data'=>$data);

		$this->response($response);
    }
    
    private function get_parents()
    {
        $kind = wpl_request::getVar('kind', 1);
		$term = wpl_request::getVar('term', '');
        $exclude = trim(wpl_request::getVar('exclude', ''), ', ');
		$exclude = wpl_db::prepare_id_list($exclude);
		$like_term = wpl_db::esc_like($term);
        $parents = wpl_property::select_active_properties(wpl_db::prepare("AND (`mls_id` LIKE %s OR `field_312` LIKE %s OR `field_313` LIKE %s) AND `kind` = %d AND `id` NOT IN ($exclude)", $like_term, $like_term, $like_term, $kind), '`id`, `mls_id`');
        $results = array();
        
        foreach($parents as $parent)
        {
            $label = '#'.$parent['mls_id'].' - '.wpl_property::update_property_title([], $parent['id']);
            $results[$parent['id']] = array('id'=>$parent['id'], 'label'=>$label, 'value'=>$parent['mls_id']);
        }

		$this->response($results);
    }
    
    private function set_parent()
    {
        $parent_id = wpl_request::getVar('parent_id', 0);
		$item_id = $this->assert_can_edit_property(wpl_request::getVar('item_id', 0));
        $replace = wpl_request::getVar('replace', 1);
        $key = wpl_request::getVar('key', 'parent');

        /**
         * %i escapes the identifier but does not limit which column it names, and $key came from
         * the request, so this could set user_id, confirmed or sp_featured on the property.
         **/
        if(!in_array($key, array('parent', 'parent_kind'), true))
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('This field cannot be edited here.')));
        }

        $parent_id = (int) $parent_id;
        if($key === 'parent' and $parent_id > 0)
        {
            $parent_raw = wpl_property::get_property_raw_data($parent_id);
            $parent_public = ($parent_raw and $parent_raw['confirmed'] == 1 and $parent_raw['finalized'] == 1 and $parent_raw['deleted'] == 0 and $parent_raw['expired'] == 0);

            if(!$parent_raw or $parent_id === $item_id or (!$parent_public and !wpl_property::can_edit($parent_id)))
            {
                $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('Invalid parent.')));
            }
        }

        // Set Parent
        wpl_db::q(wpl_db::prepare("UPDATE `#__wpl_properties` SET %i = %d WHERE `id` = %d", $key, $parent_id, $item_id));

        if($replace and $key === 'parent' and $parent_id > 0)
        {
            $parent_data = wpl_property::get_property_raw_data($parent_id);
            $forbidden_fields = array('id', 'kind', 'deleted', 'mls_id', 'parent', 'pic_numb',
                'user_id', 'add_date', 'finalized', 'confirmed', 'last_modified_time_stamp', 'sp_featured', 'sp_hot',
                'sp_openhouse', 'sp_forclosure', 'textsearch', 'property_title', 'location_text', 'rendered', 'alias', 'geopoints', 'blog_id');

            $q = '';
            foreach($parent_data as $key=>$value)
            {
                if(in_array($key, $forbidden_fields)) continue;

                $q .= wpl_db::prepare('%i = %s, ', $key, $value);
            }

            $q .= trim($q, ', ');
            wpl_db::q(wpl_db::prepare("UPDATE `#__wpl_properties` as p inner join `#__wpl_properties2` as p2 on p.id = p2.id SET $q WHERE p.`id` = %d", $item_id));

            // Clone Items
            wpl_items::clone_items($parent_id, $item_id);
        }

		$this->response(array('success'=>1));
    }
    
    private function get_suggestions()
    {
        $kind = (int) wpl_request::getVar('kind', 1);
		$term = wpl_request::getVar('term', '');
        $column = (string) wpl_request::getVar('column', '');

        $map = wpl_users::is_administrator() ? wpl_flex::get_kind_field_map($kind) : wpl_flex::get_kind_field_map($kind, 'pwizard', 1);
        $allowed_columns = (array) ($map['wpl_properties'] ?? array());

        if(in_array('location1_id', $allowed_columns, true)) $allowed_columns = array_merge($allowed_columns, array('location1_name', 'location2_name', 'location3_name', 'location4_name', 'location5_name', 'location6_name', 'location7_name', 'zip_name'));

        if(!in_array($column, $allowed_columns, true)) $this->response(array());
        
        $terms = wpl_property::select_active_properties(wpl_db::prepare('AND (%i LIKE %s) AND `kind` = %d GROUP BY %i', $column, wpl_db::esc_like($term), $kind, $column), wpl_db::prepare('`id`, %i', $column), 'loadAssocList', 15, wpl_db::prepare('%i ASC', $column));
        $results = array();
        
        foreach($terms as $term)
        {
            $label = $term[$column];
            $results[$term['id']] = array('id'=>$term['id'], 'label'=>$label, 'value'=>$label);
        }

		$this->response($results);
    }
}