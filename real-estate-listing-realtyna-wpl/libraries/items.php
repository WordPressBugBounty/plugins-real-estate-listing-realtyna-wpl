<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

/**
 * Items Library
 * @author Howard R <howard@realtyna.com>
 * @since WPL1.0.0
 * @date 07/18/2013
 * @package WPL
 */
class wpl_items
{
    /**
     * Gets items
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param string $item_type
     * @param int $parent_kind
     * @param string $category
     * @param int $enabled
     * @param string $condition
     * @param boolean $return_records
     * @return array
     */
	public static function get_items($parent_id, $item_type = '', $parent_kind = 0, $category = '', $enabled = 1, $condition = '', $return_records = false)
	{
		$source = '';
		if($parent_kind == 0) {
			$source = wpl_property::get_property_source($parent_id);
		}
		if(wpl_settings::is_mls_on_the_fly() && $parent_kind == 0 && (empty($source) || $source == 'RF')) {
			$property = wpl_rf_property::getInstance()->get_property_raw_data($parent_id);
			if(empty($property['realty_feed_raw_data'])) {
				return [];
			}
			$show_items = apply_filters('wpl_items/get_items/mof/show_items', true, $property);
			if(!$show_items) {
				return [];
			}
			$media = $property['realty_feed_raw_data']->Media ?? [];
			$records = [];
			if(!empty($media)) {
				$order = 0;
				foreach ($media as $media_item) {
					if(!empty($media_item['PrivateYn'])) {
						continue;
					}
					$order++;
					$item_key = $media_item['Order'] ?? $order;
					$records[] = (object)[
						'id' => $media_item['MediaKey'],
						'parent_kind' => $parent_kind,
						'parent_id' => $parent_id,
						'item_type' => 'gallery',
						'item_cat' => 'external',
						'item_name' => 'external_image-' . $item_key,
						'creation_date' => gmdate('Y-m-d H:i:s'),
						'edit_date' => gmdate('Y-m-d H:i:s'),
						'enabled' => 1,
						'item_extra1' => null,
						'item_extra2' => null,
						'item_extra3' => $media_item['MediaURL'],
						'item_extra4' => 'rf',
						'item_extra5' => $media_item['Thumbnail'],
						'params' => null,
						'index' => $item_key,
					];
				}
			}
			if(empty($item_type) || $item_type == 'attachment') {
				$documents = $property['realty_feed_raw_data']->MediaDocuments ?? [];
				foreach ($documents as $document_key => $document_item) {
					if(empty($document_item['MediaURL'])) {
						continue;
					}
					$file_name = basename((string)parse_url($document_item['MediaURL'], PHP_URL_PATH));
					$records[] = (object)[
						'id' => $document_item['MediaKey'] ?? $file_name,
						'parent_kind' => $parent_kind,
						'parent_id' => $parent_id,
						'item_type' => 'attachment',
						'item_cat' => 'external',
						'item_name' => $file_name,
						'creation_date' => gmdate('Y-m-d H:i:s'),
						'edit_date' => gmdate('Y-m-d H:i:s'),
						'enabled' => 1,
						'item_extra1' => $document_item['ShortDescription'] ?? $document_item['LongDescription'] ?? $document_item['MediaSourceFileName'] ?? '',
						'item_extra2' => $document_item['LongDescription'] ?? '',
						'item_extra3' => $document_item['MediaURL'],
						'item_extra4' => 'rf',
						'item_extra5' => null,
						'params' => null,
						'index' => $document_item['Order'] ?? $document_key,
					];
				}
			}
			if(empty($item_type) || $item_type == 'rooms') {
				$rooms = $property['realty_feed_raw_data']->PropertyRooms ?? [];
				if (!empty($rooms)) {
					_wpl_import('libraries.room_types');
					foreach ($rooms as $item_key => $room_item) {
						$room_data = wpl_room_types::get_room_type($room_item['RoomType']);
						if(!$room_data) $room_type_id = wpl_room_types::save_room_type($room_item['RoomType']);
						else $room_type_id = $room_data['id'];
						$dimensions = explode('x', $room_item['RoomDimensions']);
						$records[] = (object)[
							'id' => $room_item['RoomKey'],
							'parent_kind' => $parent_kind,
							'parent_id' => $parent_id,
							'item_type' => 'rooms',
							'item_cat' => $room_type_id,
							'item_name' => $room_item['RoomType'],
							'creation_date' => gmdate('Y-m-d H:i:s'),
							'edit_date' => gmdate('Y-m-d H:i:s'),
							'enabled' => 1,
							'item_extra1' => trim($dimensions[0] ?? ''),
							'item_extra2' => trim($dimensions[1] ?? ''),
							'item_extra3' => $room_item['RoomLevel'],
							'item_extra4' => 'rf',
							'index' => $item_key,
						];
					}
				}
			}

			usort($records, function($a, $b) {
				if ($a->index > $b->index) {
					return 1;
				} elseif ($a->index < $b->index) {
					return -1;
				}
				return 0;
			});
			// to show thumbnail url for thumbnails
			add_filter('wpl_activities/listing_gallery/image_thumbnail_url', function($image_thumbnail_url, $image) {
			    if($image['raw']['item_extra4'] == 'rf' && !empty($image['raw']['item_extra5'])) {
			        $image_thumbnail_url = $image['raw']['item_extra5'];
			    }
			    return $image_thumbnail_url;
			}, 99, 2);

		} else {
			/** first validation **/
			if(trim($parent_id ?? '') == '') return NULL;

			if(trim($condition ?? '') == '')
			{
				$condition = wpl_db::prepare(" AND `parent_id` = %d AND `parent_kind` = %d", $parent_id, $parent_kind);

				if(trim($item_type ?? '') != '') $condition .= wpl_db::prepare(" AND `item_type` = %s", $item_type);
				if(trim($category ?? '') != '') $condition .= wpl_db::prepare(" AND `item_cat` = %s", $category);
				if(trim($enabled ?? '') != '') $condition .= wpl_db::prepare(" AND `enabled` >= %s", $enabled);

				$condition .= " ORDER BY `index` ASC";
			}

			$records = wpl_db::select("SELECT * FROM `#__wpl_items` WHERE 1 ".$condition);
		}


		
		if(trim($item_type ?? '') != '' or $return_records) return $records;
		
		$items = array();
		foreach($records as $record)
		{
			$items[$record->item_type][] = $record;
		}
		
		return $items;
	}
	
    /**
     * Saves an item. For adding new item and updating existing items
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $values
     * @param int $item_id
     * @return int
     */
	public static function save($values = array(), $item_id = NULL)
	{
		/** first validation **/
		if(!is_array($values) or count($values) == 0) return false;
		
		if($item_id) $result = wpl_items::update($item_id, $values);
		else $result = wpl_items::insert($values);
		
		return $result;
	}

    /**
     * Cleans a video embed code down to iframe/video markup
     *
     * Embed codes are written by listing owners (including self-registered users) and printed
     * on the public property page, so anything else - script tags, event handlers, javascript:
     * URLs - is stripped. Sites that need more can extend the list with the filter below.
     *
     * @author Realtyna <info@realtyna.com>
     * @static
     * @param string $html
     * @return string
     */
	public static function sanitize_embed($html)
	{
		$media_attrs = array('src'=>true, 'width'=>true, 'height'=>true, 'title'=>true, 'class'=>true, 'style'=>true, 'id'=>true);
		$allowed = array(
			'iframe' => $media_attrs + array('frameborder'=>true, 'allow'=>true, 'allowfullscreen'=>true, 'loading'=>true, 'referrerpolicy'=>true, 'scrolling'=>true, 'name'=>true),
			'video' => $media_attrs + array('controls'=>true, 'poster'=>true, 'preload'=>true, 'muted'=>true, 'loop'=>true, 'playsinline'=>true),
			'source' => array('src'=>true, 'type'=>true),
			'div' => array('class'=>true, 'style'=>true, 'id'=>true),
			'p' => array('class'=>true, 'style'=>true),
			'span' => array('class'=>true, 'style'=>true),
			'a' => array('href'=>true, 'title'=>true, 'target'=>true, 'rel'=>true),
		);
		$allowed = apply_filters('wpl_items/sanitize_embed/allowed_html', $allowed);

		return wp_kses((string) $html, $allowed, array('http', 'https'));
	}

    /**
     * Updates one item
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $item_id
     * @param array $values
     * @return int affected rows
     */
	public static function update($item_id, $values = array())
	{
		/** first validation **/
		if(!trim($item_id ?? '') or count($values) == 0) return false;
		
		$affected_rows = wpl_db::update('wpl_items', $values, 'id', $item_id);
		
		/** trigger event **/
		wpl_global::event_handler('item_updated', array('item_id'=>$item_id));
		
		return $affected_rows;
	}
    
    /**
     * Inserts a new item
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $values
     * @return int new item id
     */
	public static function insert($values = array())
	{
		/** first validation **/
		if(count($values) == 0) return false;
		
		$insert_id = wpl_db::insert('wpl_items', $values);
		
		/** trigger event **/
		wpl_global::event_handler('item_added', array('item_id'=>$insert_id));
		
		return $insert_id;
	}
	
    /**
     * Returns one item data
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $item_id
     * @param string $selects
     * @return object
     */
	public static function get($item_id, $selects = '*')
	{
		/** get item **/
		return wpl_db::get($selects, 'wpl_items', 'id', $item_id);
	}
	
    /**
     * Deletes an item record from items table
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $item_id
     * @return boolean
     */
	public static function delete($item_id)
	{
		/** trigger event **/
		wpl_global::event_handler('item_deleted', array('item_id'=>$item_id));
		
		/** delete item **/
		return wpl_db::delete('wpl_items', $item_id);
	}
	
    /**
     * Removes all related items of a property or user
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param int $kind
     * @return boolean
     */
	public static function delete_all_items($parent_id, $kind = 0)
	{
		/** first validation **/
		if(!trim($parent_id ?? '') or trim($kind ?? '') == '') return false;

		$parent_id = (int) $parent_id;
		$kind = (int) $kind;
		
		/** trigger event **/
		wpl_global::event_handler('all_items_deleted', array('parent_id'=>$parent_id, 'kind'=>$kind));
		
		/** delete items **/
		return wpl_db::q(wpl_db::prepare("DELETE FROM `#__wpl_items` WHERE `parent_kind` = %d AND `parent_id` = %d", $kind, $parent_id));
	}
	
    /**
     * Sorts items
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param string $order
     * @param string $column
     * @return void
     */
	public static function sort_items($parent_id, $order, $column = 'item_name', $parent_kind = NULL)
	{
		$order_array = explode(',' , $order);
		$counter = 0;
		
		foreach($order_array as $file_name)
		{
			self::update_file($file_name, $parent_id, array('index'=>(++$counter)), $parent_kind);
		}
	}
	
    /**
     * Deletes a file
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param string $file_name
     * @param int $parent_id
     * @param int $kind
     * @param int $blog_id
     * @return boolean
     */
	public static function delete_file($file_name, $parent_id, $kind = 0, $blog_id = NULL)
	{
		if(!trim($file_name ?? '') or !trim($parent_id ?? '')) return false;

		/** parent_id and kind come from the request too: IDs only **/
		$parent_id = (int) $parent_id;
		$kind = (int) $kind;
		if($parent_id <= 0) return false;

		/** file_name comes from the request: only a bare file name, so "../" cannot reach outside the listing folder **/
		$file_name = (string) $file_name;
		if($file_name !== wp_basename($file_name) or strpbrk($file_name, "/\\\0") !== false or in_array($file_name, array('.', '..'), true)) return false;

		wpl_db::q(wpl_db::prepare("DELETE FROM `#__wpl_items` WHERE `parent_kind` = %d AND `parent_id` = %d AND `item_name` = %s", $kind, $parent_id, $file_name), 'delete');
		
        if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($parent_id);
		$folder = wpl_items::get_path($parent_id, $kind, $blog_id, false);
		
		if(wpl_file::exists($folder . $file_name))
		{
			wpl_file::delete($folder . $file_name);
			if(wpl_file::exists($folder . 'thumbnail' .DS. $file_name)) wpl_file::delete($folder . 'thumbnail' .DS. $file_name);
        }
		
		/** trigger event **/
		wpl_global::event_handler('item_deleted', array('file_name'=>$file_name,'parent_id'=>$parent_id));
        return true;
	}
	
    /**
     * Updates a file
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param string $file_name
     * @param int $parent_id
     * @param array $values
     * @return boolean
     */
	public static function update_file($file_name, $parent_id, $values = array(), $parent_kind = NULL)
	{
		/** first validation **/
		if(!trim($file_name ?? '') or !trim($parent_id ?? '') or count($values) == 0) return false;
		
		$q = '';

		foreach($values as $key=>$value) $q .= wpl_db::prepare('%i = %s, ', $key, $value);
		
		$q = trim($q ?? '', ", ");
		$file_name = trim($file_name);
		
		$where = wpl_db::prepare("`parent_id` = %d AND `item_name` = %s", $parent_id, $file_name);
		if(!is_null($parent_kind)) $where .= wpl_db::prepare(" AND `parent_kind` = %d", $parent_kind);

		$affected_rows = wpl_db::q("UPDATE `#__wpl_items` SET ".$q." WHERE ".$where, 'update');
		
		/** trigger event **/
		wpl_global::event_handler('item_updated', array('file_name'=>$file_name,'parent_id'=>$parent_id));
		return $affected_rows;
	}
	
    /**
     * Returns item categories
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param string $item_type
     * @param int $parent_kind
     * @param string $condition
     * @return mixed
     */
	public static function get_item_categories($item_type, $parent_kind = 0, $condition = '')
	{
		if(trim($condition ?? '') == '')
		{
			$condition = "";
			
			if(trim($item_type ?? '') != '') $condition .= wpl_db::prepare(" AND `item_type` = %s", $item_type);
			$condition .= " ORDER BY `index` ASC";
		}
		
		$records = wpl_db::select("SELECT * FROM `#__wpl_item_categories` WHERE 1 ".$condition);
		
		if(trim($item_type ?? '') != '') return $records;
		
		$items = array();
		foreach($records as $record)
		{
			$items[$record->item_type][] = $record;
		}
		
		return $items;
	}

    /**
     * Returns an item category
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param $id
     * @return object
     */
    public static function get_item_category($id)
    {
        return wpl_db::select(wpl_db::prepare("SELECT * FROM `#__wpl_item_categories` WHERE 1 AND `id` = %d", $id), 'loadObject');
    }
	
    /**
     * Returns item directory URL
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param int $kind
     * @param int $blog_id
     * @return string
     */
	public static function get_folder($parent_id, $kind = 0, $blog_id = NULL)
	{
		if($kind == 2)
        {
            if(wpl_global::is_multisite())
            {
                $fs = new wpl_addon_franchise();
                if($fs->is_network_shared('wpl_users')) $blog_id = 1;
            }
            
            return wpl_global::get_upload_base_url($blog_id).'users/'.$parent_id.'/';
        }
		else return wpl_global::get_upload_base_url($blog_id).$parent_id.'/';
	}
	
    /**
     * Returns item directory path. If it's not exist it creates the directory 
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param int $kind
     * @param int $blog_id
     * @return string
     */
	public static function get_path($parent_id, $kind = 0, $blog_id = NULL, $creatIfNotExists = true)
	{
		/** parent_id is a listing or user ID; a string like "5/../../" must never become part of the path **/
		$parent_id = (int) $parent_id;

		if($kind == 2)
        {
            if(wpl_global::is_multisite())
            {
                $fs = new wpl_addon_franchise();
                if($fs->is_network_shared('wpl_users')) $blog_id = 1;
            }
            
            $path = wpl_global::get_upload_base_path($blog_id). 'users' .DS. $parent_id .DS;
        }
		else $path = wpl_global::get_upload_base_path($blog_id). $parent_id .DS;
		
        // Create the path if it doesn't exist
		if($creatIfNotExists && !wpl_folder::exists($path)) wpl_folder::create($path);
		
		return $path;
	}
	
    /**
     * Returns maximum index for sorting a new item
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param string $item_type
     * @param int $parent_kind
     * @param mixed $category
     * @param int $enabled
     * @param string $condition
     * @return int
     */
	public static function get_maximum_index($parent_id, $item_type = '', $parent_kind = 0, $category = '', $enabled = NULL, $condition = '')
	{
		/** first validation **/
		if(trim($parent_id ?? '') == '') return NULL;
		
		if(trim($condition ?? '') == '')
		{
			$condition = "";
			$condition .= wpl_db::prepare(" AND `parent_id` = %d AND `parent_kind` = %d", $parent_id, $parent_kind);
			
			if(trim($item_type ?? '') != '') $condition .= wpl_db::prepare(" AND `item_type` = %s", $item_type);
			if(trim($category ?? '') != '') $condition .= wpl_db::prepare(" AND `item_cat` = %s", $category);
			if(trim($enabled ?? '') != '') $condition .= wpl_db::prepare(" AND `enabled` >= %s", $enabled);
		}
		
		$index = wpl_db::select("SELECT MAX(`index`) as max FROM `#__wpl_items` WHERE 1 ".$condition,'loadObject');
		return $index->max;
	}
	
    /**
     * Returns gallery of a property
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $parent_id
     * @param int $parent_kind
     * @param mixed $category
     * @param int $enabled
     * @param int $blog_id
     * @return array
     */
	public static function get_gallery($parent_id, $parent_kind = 0, $category = '', $enabled = 1, $blog_id = NULL)
	{
		$items = wpl_items::get_items($parent_id, 'gallery', $parent_kind , $category, $enabled);
		
        // Get blog ID of property
        if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($parent_id);
            
		/** render items **/
		return wpl_items::render_gallery($items, $blog_id);
	}
	
    /**
     * Renders gallery
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $images
     * @param int $blog_id
     * @return array
     */
	public static function render_gallery($images = array(), $blog_id = NULL)
	{
		// Force to Array
		$images = (array) $images;
		$return = array();
		$i = 0;
		
		foreach($images as $image)
		{
            // Force to Array
			$image = (array) $image;
			
            // Get blog ID of property
            if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($image['parent_id']);
            
			$image_path = self::get_path($image['parent_id'], $image['parent_kind'], $blog_id, false) . $image['item_name'];
			$image_url = self::get_folder($image['parent_id'], $image['parent_kind'], $blog_id) . $image['item_name'];
            
            // External Images
            if(isset($image['item_cat']) and $image['item_cat'] == 'external')
            {
                $image_path = $image['item_extra3'];
                $image_url = $image['item_extra3'];
            }

            // Existance Check
            if(!wpl_file::exists($image_path) and $image['item_cat'] != 'external' and strpos($image_path, '://') === false) continue;
			
			$pathinfo = @pathinfo($image_path);
			
			$return[$i]['item_id'] = $image['id'];
			$return[$i]['path'] = $image_path;
			$return[$i]['url'] = $image_url;

			// perform that filesize should be in internal items
			if($image['item_cat'] == 'internal'){
                $return[$i]['size'] = @filesize($image_path);
            }else{
                $return[$i]['size'] = $image_path;
            }

			$return[$i]['title'] = (string) $image['item_extra1'];
			$return[$i]['description'] = (string) $image['item_extra2'];
			$return[$i]['category'] = $image['item_cat'];
			$return[$i]['ext'] = isset($pathinfo['extension']) ? $pathinfo['extension'] : NULL;
			$return[$i]['raw'] = $image;
			
			$i++;
		}

		// Apply Filters
		@extract(wpl_filters::apply('wpl_render_gallery', array('return'=>$return)));
		
		return $return;
	}
    
    /**
     * Renders attachments
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $attachments
     * @param int $blog_id
     * @return array
     */
	public static function render_attachments($attachments = array(), $blog_id = NULL)
	{
        // Force to Array
		$attachments = (array) $attachments;
		$return = array();
		$i = 0;
		
		foreach($attachments as $attachment)
		{
            // Force to Array
			$attachment = (array) $attachment;
			
            // Get blog ID of property
            if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($attachment['parent_id']);
            
			$is_remote = (($attachment['item_extra4'] ?? '') == 'rf' && !empty($attachment['item_extra3']));
			if($is_remote)
			{
				$att_url = $attachment['item_extra3'];
				$att_path = $att_url;
				$pathinfo = @pathinfo((string) parse_url($att_url, PHP_URL_PATH));
				$filesize = 0;
			}
			else
			{
				$att_path = self::get_path($attachment['parent_id'], $attachment['parent_kind'], $blog_id, false) . $attachment['item_name'];
				$att_url = self::get_folder($attachment['parent_id'], $attachment['parent_kind'], $blog_id) . $attachment['item_name'];

				// Existance Check
				if(!wpl_file::exists($att_path) and strpos($att_path, '://') === false) continue;

				$pathinfo = @pathinfo($att_path);
				$filesize = @filesize($att_path);
			}

			$return[$i]['item_id'] = $attachment['id'];
			$return[$i]['name'] = (isset($attachment['item_extra1']) and trim($attachment['item_extra1'] ?? '') != '') ? $attachment['item_extra1'] : $attachment['item_name'];
			$return[$i]['path'] = $att_path;
			$return[$i]['url'] = $att_url;
			$return[$i]['size'] = $filesize;
			$return[$i]['rendered_size'] = $is_remote ? '' : wpl_render::render_file_size($filesize);
			$return[$i]['title'] = (string) $attachment['item_extra1'];
			$return[$i]['description'] = (string) $attachment['item_extra2'];
			$return[$i]['category'] = $attachment['item_cat'];
			$return[$i]['ext'] = ($pathinfo['extension'] ?? '');
			$return[$i]['raw'] = $attachment;
			
			// Attachment Icon
			$icon_url = wpl_global::get_wpl_asset_url('img/extentions/'.($pathinfo['extension'] ?? '').'.png');
			$icon_path = WPL_ABSPATH. 'assets' .DS. 'img' .DS. 'extentions' .DS. ($pathinfo['extension'] ?? '').'.png';
			
			if(!wpl_file::exists($icon_path))
			{
				$icon_url = wpl_global::get_wpl_asset_url('img/extentions/default.png');
				$icon_path = WPL_ABSPATH .DS. 'assets' .DS. 'img' .DS. 'extentions' .DS. 'default.png';
			}
			
			$return[$i]['icon_path'] = $icon_path;
			$return[$i]['icon_url'] = $icon_url;
			
			$i++;
		}

		// Apply Filters
		@extract(wpl_filters::apply('wpl_render_attachments', array('return'=>$return)));
		
		return $return;
	}
	
    /**
     * Renders videos
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $videos
     * @param int $blog_id
     * @return array
     */
	public static function render_videos($videos = array(), $blog_id = NULL)
	{
        // Force to Array
		$videos = (array) $videos;
		$return = array();
		$i = 0;
		
		foreach($videos as $video)
		{
            // Force to Array
			$video = (array) $video;
			
			$return[$i]['item_id'] = $video['id'];
			$return[$i]['category'] = $video['item_cat'];

			if($video['item_extra3'] == 'mls') {
				$video['item_extra3'] = null;
			}
				
			if($video['item_cat'] == 'video')
			{
                // Get blog ID of property
                if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($video['parent_id']);
            
				$video_path = self::get_path($video['parent_id'], $video['parent_kind'], $blog_id, false) . $video['item_name'];
				$video_url = self::get_folder($video['parent_id'], $video['parent_kind'], $blog_id) . $video['item_name'];
				
				// Existance Check
				if(!wpl_file::exists($video_path) and strpos($video_path, '://') === false) continue;
				
				$pathinfo = @pathinfo($video_path);
				
				$return[$i]['path'] = $video_path;
				$return[$i]['url'] = $video_url;
				$return[$i]['date'] = $video['creation_date'];
				$return[$i]['size'] = @filesize($video_path);
				$return[$i]['title'] = (string) $video['item_extra1'];
				$return[$i]['description'] = (string) $video['item_extra2'];
				$return[$i]['thumbnail'] = (string) $video['item_extra3'];
				$return[$i]['ext'] = $pathinfo['extension'];
				$return[$i]['embedUrl'] = $video_url;
			}
			elseif($video['item_cat'] == 'video_embed')
			{
				$return[$i]['path'] = '';
				$return[$i]['date'] = $video['creation_date'];
				$return[$i]['url'] = (string) $video['item_extra2'];
				$return[$i]['size'] = '';
				$return[$i]['title'] = (string) $video['item_name'];
				$return[$i]['description'] = (string) $video['item_extra1'];
				$return[$i]['thumbnail'] = (string) $video['item_extra3'];
				$return[$i]['ext'] = '';
				preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $video['item_extra2'], $matches);
				$embedUrl = $matches[1] ?? '';
				$return[$i]['embedUrl'] = $embedUrl;
			}
			
			$return[$i]['raw'] = $video;
			$i++;
		}

		// Apply Filters
		@extract(wpl_filters::apply('wpl_render_videos', array('return'=>$return)));
		
		return $return;
	}
	
    /**
     * Render gallery of a property based on custom sizes
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param int $property_id
     * @param array $images
     * @param array $custom_sizes
     * @param int $blog_id
     * @return array
     */
	public static function render_gallery_custom_sizes($property_id, $images = NULL, $custom_sizes = array(), $blog_id = NULL)
	{
		$kind = wpl_property::get_property_kind($property_id);
		if(!$images) $images = wpl_items::get_items($property_id, 'gallery', $kind);
		
		// No Image Gallery
		if(!count($images)) return array();
		
        // Get blog ID of property
        if(is_null($blog_id)) $blog_id = wpl_property::get_blog_id($property_id);
            
		$return = array();
		foreach($custom_sizes as $custom_size)
		{
			$custom_size = str_replace('*', '_', $custom_size);
			list($x, $y) = explode('_', $custom_size);
			if(trim($x ?? '') == '' or trim($y ?? '') == '') continue;
			if(!is_numeric($x) or !is_numeric($y)) continue;
			
			$i = 0;
			foreach($images as $image)
			{
                // Force to Array
				$image = (array) $image;
				
				$source_path = self::get_path($image['parent_id'], $image['parent_kind'], $blog_id, false) . $image['item_name'];
				$params = array('image_name'=>$image['item_name'], 'image_source'=>$source_path, 'image_parentid'=>$image['parent_id'], 'image_parentkind'=>$image['parent_kind']);
                
                // Taking care for external images
				if($image['item_cat'] != 'external')
                {
                    $dest_url = wpl_images::create_gallery_image($x, $y, $params, 0, 0);
                    $pathinfo = @pathinfo($dest_url);
                    $dest_path = self::get_path($image['parent_id'], $image['parent_kind'], $blog_id, false) . $pathinfo['basename'];
                }
                else
                {
                    $dest_url = $image['item_extra3'];
                    $pathinfo = @pathinfo($dest_url);
                    $dest_path = $image['item_extra3'];
                }
				
				$return[$custom_size][$i]['item_id'] = $image['id'];
				$return[$custom_size][$i]['custom_size'] = $custom_size;
				$return[$custom_size][$i]['path'] = $dest_path;
				$return[$custom_size][$i]['url'] = $dest_url;
				$return[$custom_size][$i]['size'] = $image['item_cat'] == 'external' ? 0 : @filesize($dest_path);
				$return[$custom_size][$i]['title'] = (string) $image['item_extra1'];
				$return[$custom_size][$i]['description'] = (string) $image['item_extra2'];
				$return[$custom_size][$i]['category'] = $image['item_cat'];
				$return[$custom_size][$i]['ext'] = $pathinfo['extension'];
				$return[$custom_size][$i]['raw'] = $image;
				
				$i++;
			}
		}
		
		return $return;
	}
    
    /**
     * Render Open dates
     * @author Howard R <howard@realtyna.com>
     * @author Edward
     * @static
     * @param array $open_dates
     * @param boolean $valid
     * @return array
     */
    public static function render_opendates($open_dates = [], $valid = true)
	{
		if(empty($open_dates)) {
			return [];
		}
		$opendates = [];
        $now = strtotime('Today');
        $j = 1;

        $possible_d_seperators = array('.', '-', '/');

        $date_format_arr = explode(':', wpl_global::get_setting('main_date_format'));
    	$date_format = $date_format_arr[1];

    	$raw_date_format = str_replace($possible_d_seperators, '', $date_format);

    	if($raw_date_format == 'ddmmyy') $d_seperator = '-';
    	else $d_seperator = '/';

        foreach($open_dates as $open_date)
        {
        	/** item has date format saved within **/
        	if(trim($open_date->item_extra3 ?? '') and $open_date->item_extra3 !== $date_format)
        	{
        		$formatted_date = wpl_render::convert_date($open_date->item_name, $open_date->item_extra3, $date_format);
        	}
        	else
        	{
        		$formatted_date = $open_date->item_name;
        	}

            $time = strtotime(str_replace($possible_d_seperators, $d_seperator, $formatted_date));
            
            if($valid and $now > $time) continue;

            $opendates[$j]['date'] = $formatted_date;
            $opendates[$j]['comment'] = $open_date->item_extra2;
            $opendates[$j]['id'] = $open_date->id;
            $opendates[$j]['origin'] = $open_date;
            $j++;
        }

        // Apply Filters
		@extract(wpl_filters::apply('wpl_render_opendates', array('opendates'=>$opendates)));
        
        return $opendates;
	}
    
    /**
     * Render Rooms
     * @author Howard R <howard@realtyna.com>
     * @static
     * @param array $rooms
     * @return array
     */
    public static function render_rooms($rooms = array())
	{
		$rendered = array();
        $j = 1;
        
        $rooms = is_array($rooms) ? $rooms : array();
        foreach($rooms as $room)
        {
            $rendered[$j]['id'] = $room->id;
            $rendered[$j]['category'] = $room->item_cat;
            $rendered[$j]['name'] = $room->item_name;

            if($room->item_extra1 and $room->item_extra2) $rendered[$j]['size'] = $room->item_extra1.'x'.$room->item_extra2;
			if($room->item_extra3) $rendered[$j]['extra3'] = $room->item_extra3;
			if($room->item_extra4) $rendered[$j]['extra4'] = $room->item_extra4;
            
            $j++;
        }

        // Apply Filters
		@extract(wpl_filters::apply('wpl_render_rooms', array('rendered'=>$rendered)));
        
        return $rendered;
	}

    public static function clone_items($source_id, $destination_id)
    {
        $source_kind = wpl_property::get_property_kind($source_id);
        $destination_kind = wpl_property::get_property_kind($destination_id);

        // Remove Current Items
        wpl_items::delete_all_items($destination_id, $destination_kind);

        $src = wpl_items::get_path($source_id, $source_kind, wpl_property::get_blog_id($source_id), false);
        $dest = wpl_items::get_path($destination_id, $destination_kind, wpl_property::get_blog_id($destination_id));

        // Remove the directory
        wpl_folder::delete($dest);

        // Replace the Folder
        wpl_folder::copy($src, $dest, '', true);

        // Add Item Records
        $items = wpl_items::get_items($source_id, '', $source_kind, '', 0, '', true);
        foreach($items as $item)
        {
			wpl_db::insert('wpl_items', [
				'parent_kind' => $destination_kind,
				'parent_id' => $destination_id,
				'item_type' => $item->item_type,
				'item_cat' => $item->item_cat,
				'item_name' => $item->item_name,
				'creation_date' => $item->creation_date,
				'edit_date' => $item->edit_date,
				'enabled' => $item->enabled,
				'item_extra1' => $item->item_extra1,
				'item_extra2' => $item->item_extra2,
				'item_extra3' => $item->item_extra3,
				'item_extra4' => $item->item_extra4,
				'item_extra5' => $item->item_extra5,
				'params' => $item->params,
				'index' => $item->index,
			]);
        }

        return true;
	}
}