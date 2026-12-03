<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

class wpl_rf_property
{
	const CACHE_TTL = 300;

	const RF_ENTITY_CACHE_TTL = 21600;

	/** Most ListingKeys the sf_openhouse search is limited to **/
	const OPENHOUSE_SEARCH_MAX_KEYS = 150;

	public $total = 0;
	public $searched = false;
	public $query = [];
	public $columns = null;
	private static $instance = null;
	private static $cached = [];

	private static $nearest_open_dates = [];

	/** Kind => whether its listing cards show the Open House tag **/
	private static $openhouse_ribbon = [];

	/** Set while search() runs, the one query whose listings are shown as cards **/
	private $tag_open_houses = false;

	public static function getInstance()
	{
		if (!static::$instance) {
			static::$instance = new wpl_rf_property();
		}
		return static::$instance;
	}

	public function setMarkerColumns()
	{
		$this->columns = apply_filters('wpl_rf_property/setMarkerColumns', [
			'ListingId',
			'ListingKey',
			'ListPrice',
			'Latitude',
			'Longitude',
			'PropertyType',
			'StandardStatus',
		]);
	}

	private function map_listing($listing)
	{
		$cacheKey = "map_listing-$listing";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$query = "SELECT `id` FROM `#__wpl_listing_types` WHERE `parent` <> '0' AND ( id = '" . $listing . "' or `name` = '" . $listing . "')";
			$listing_id = wpl_db::select($query, 'loadResult');
		} else {
			$listing_id = $found;
		}

		if ($listing_id) {
			wp_cache_set($cacheKey, $listing_id, 'wpl_rf_property', static::CACHE_TTL);
			return $listing_id;
		}
		return wpl_listing_types::insert_listing_type(1, $listing);
	}

	private function map_property_type($property_type)
	{
		$property_type = apply_filters('wpl_rf_property/map_property_type', $property_type);
		$cacheKey = "map_property_type-$property_type";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$query = "SELECT `id` FROM `#__wpl_property_types` WHERE `parent` <> '0' AND ( id = '" . $property_type . "' or `name` = '" . $property_type . "')";
			$property_type_id = wpl_db::select($query, 'loadResult');
		} else {
			$property_type_id = $found;
		}

		if ($property_type_id) {
			wp_cache_set($cacheKey, $property_type_id, 'wpl_rf_property', static::CACHE_TTL);
			return $property_type_id;
		}
		return wpl_property_types::insert_property_type(1, $property_type);
	}

	public function map_select_type($fieldId, $metaValue)
	{
		$cacheKey = "map_select_type-$fieldId";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$options = wpl_flex::get_field_options($fieldId);
		} else {
			$options = $found;
		}

		if (empty($options['params'])) {
			$options['params'] = [
				['key' => 1, 'value' => $metaValue, 'enabled' => 1]
			];
			wpl_flex::update('wpl_dbst', $fieldId, 'options', json_encode($options));
			return 1;
		}
		$maxId = 0;
		foreach ($options['params'] as $item) {
			if ($metaValue == $item['value']) {
				wp_cache_set($cacheKey, $options, 'wpl_rf_property', static::CACHE_TTL);
				return $item['key'];
			}
			$maxId = max($maxId, $item['key']) + 1;
		}
		$options['params'][] = ['key' => $maxId, 'value' => $metaValue, 'enabled' => 1];
		wpl_flex::update('wpl_dbst', $fieldId, 'options', json_encode($options));
		wp_cache_delete($cacheKey, 'wpl_rf_property');
		return $maxId;
	}

	private function map_feature_type($fieldId, $metaValue)
	{
		if (!is_array($metaValue)) {
			$metaValue = [$metaValue];
		}

		$cacheKey = "map_feature_type-$fieldId";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$options = wpl_flex::get_field_options($fieldId);
		} else {
			$options = $found;
		}
		if (empty($options)) {
			$options = [];
		}
		$storedValues = empty($options['values']) ? [] : $options['values'];
		$keys = [];
		$changed = false;
		foreach ($metaValue as $value) {
			$value = trim($value ?? '');
			if (empty($value)) {
				continue;
			}
			if (empty($storedValues)) {
				$storedValues = [
					['key' => 1, 'value' => $value, 'enabled' => 1]
				];
				$keys[] = 1;
				$changed = true;
				continue;
			}
			$maxId = 0;
			$found = false;
			foreach ($storedValues as $item) {
				if ($value == $item['value']) {
					$keys[] = $item['key'];
					$found = true;
					break;
				}
				$maxId = max($maxId, $item['key']) + 1;
			}
			if (!$found) {
				$storedValues[] = ['key' => $maxId, 'value' => $value, 'enabled' => 1];
				$keys[] = $maxId;
				$changed = true;
			}
		}
		if ($changed) {
			$options['values'] = $storedValues;
			wpl_flex::update('wpl_dbst', $fieldId, 'options', json_encode($options));
			wp_cache_delete($cacheKey, 'wpl_rf_property');
		} else {
			wp_cache_set($cacheKey, $options, 'wpl_rf_property', static::CACHE_TTL);
		}

		return implode(',', $keys);
	}

	private function get_property_type_name($property_type_id)
	{
		$query = "SELECT `name` FROM `#__wpl_property_types` WHERE id = '" . $property_type_id . "'";
		return wpl_db::select($query, 'loadResult');
	}

	private function get_listing_type_name($listing_type_id)
	{
		$query = "SELECT `name` FROM `#__wpl_listing_types` WHERE id = '" . $listing_type_id . "'";
		return wpl_db::select($query, 'loadResult');
	}

	private static function normalizeLatLong($latLong)
	{
		$factor = pow(10, 6);
		return intval($latLong * $factor) / $factor;
	}

	public static function render_markers($wpl_properties)
	{
		$rf_markers = [];
		$listings = wpl_global::return_in_id_array(wpl_global::get_listings());
		$geo_points = [];
		$index = 0;
		$multiple_marker_icon = wpl_global::get_setting('multiple_marker_icon');
		if (trim($multiple_marker_icon ?? '') == '') $multiple_marker_icon = 'multiple.png';
		$advanced_markers_json = wpl_global::get_setting('advanced_markers');
		$advanced_markers = json_decode($advanced_markers_json ?? '', true);
		if (!is_array($advanced_markers)) $advanced_markers = array();
		$advanced_markers_status = false;
		if (isset($advanced_markers['status']) and $advanced_markers['status']) $advanced_markers_status = true;

		$icons = wpl_global::get_property_type_icons();

		foreach ($wpl_properties as $key => $wpl_property) {
			if ($key == 'current' and !count($wpl_property)) continue;
			if (empty($wpl_property['googlemap_lt'])) {
				continue;
			}
			$lat = static::normalizeLatLong($wpl_property['googlemap_lt']);
			$long = static::normalizeLatLong($wpl_property['googlemap_ln']);
			$lat_long = $lat . ',' . $long;
			if (isset($geo_points[$lat_long])) {
				$j = $geo_points[$lat_long];
				$rf_markers[$j]['pids'] .= ',' . $wpl_property['id'];
				$rf_markers[$j]['gmap_icon'] = $multiple_marker_icon;
				if ($advanced_markers_status) $rf_markers[$j]['advanced_marker'] = '<img src="' . wpl_global::get_wpl_asset_url('img/listing_types/gicon/' . $multiple_marker_icon) . '">';
				continue;
			}
			$rf_marker = [
				'id' => $wpl_property['id'],
				'googlemap_lt' => $lat,
				'googlemap_ln' => $long,
				'title' => wpl_render::render_price($wpl_property['price'], $wpl_property['price_unit'], '', wpl_global::wpl_minimize_price($wpl_property['price'])),
				'pids' => $wpl_property['id'] . '',
				'gmap_icon' => $listings[$wpl_property['listing']]['gicon'] ?? 'default.png',
			];
			if ($advanced_markers_status) {
				$color = (isset($advanced_markers['listing_types'][$wpl_property['listing']])) ? $advanced_markers['listing_types'][$wpl_property['listing']] : '#333333';
				$icon = (isset($advanced_markers['property_types'][$wpl_property['property_type']])) ? $advanced_markers['property_types'][$wpl_property['property_type']] : 'residential.svg';
				$icon_url = '';
				foreach ($icons as $icon_item) {
					if ($icon_item['icon'] == $icon) {
						$icon_url = $icon_item['url'];
						break;
					}
				}

				$rich_marker = '<div class="wpl-richmarker-wp" style="color: ' . $color . ';">';
				$rich_marker .= '<div class="wpl-richmarker-icon"><img src="' . $icon_url . '"></div>';
				$rich_marker .= '</div>';

				$rf_marker['advanced_marker'] = $rich_marker;
			}
			$rf_markers[$index] = apply_filters('wpl_property/render_markers', $rf_marker, $wpl_property);
			$geo_points[$lat_long] = $index;
			$index++;
		}
		return apply_filters('wpl_property/render_markers/all', array_values($rf_markers), $wpl_properties);
	}

	public function createQuery($where, $needle_str = 'sf_')
	{
		$this->query = $this->getQuery($where, $needle_str);
	}

	private function getQuery($where, $needle_str = 'sf_')
	{
		unset($where['sf_select_confirmed']);
		unset($where['sf_select_finalized']);
		unset($where['sf_select_deleted']);
		unset($where['sf_select_expired']);
		unset($where['sf_select_kind']);

		$path = __DIR__ . DS . 'create_query';
		$files = wpl_folder::files($path, '.php$');

		$find_files = [];
		$query = [];
		if (!empty($where['sf_tmin_googlemap_lt']) and ($where['sf_polygonsearch'] ?? '') != '1') {
			$where['sf_polygonsearch'] = 1;
			$where['sf_polygonsearchpoints'] = '[' . implode(';', [
					$where['sf_tmin_googlemap_lt'] . ',' . $where['sf_tmin_googlemap_ln'],
					$where['sf_tmax_googlemap_lt'] . ',' . $where['sf_tmin_googlemap_ln'],
					$where['sf_tmax_googlemap_lt'] . ',' . $where['sf_tmax_googlemap_ln'],
					$where['sf_tmin_googlemap_lt'] . ',' . $where['sf_tmax_googlemap_ln'],
					$where['sf_tmin_googlemap_lt'] . ',' . $where['sf_tmin_googlemap_ln'],
				]) . ';]';
			unset($where['sf_tmin_googlemap_lt']);
			unset($where['sf_tmax_googlemap_lt']);
			unset($where['sf_tmin_googlemap_ln']);
			unset($where['sf_tmax_googlemap_ln']);
		}
		$where = apply_filters('wpl_rf_property/createQuery/where', $where);
		$vars = $where;
		foreach ($where as $key => $value) {
			if (strpos($key ?? '', $needle_str) === false) continue;
			$value = trim($value ?? '');
			if (strlen($value) == 0) {
				continue;
			}

			if ($key == 'sf_on_the_fly') {
				// to fix escaping quotes in URL
				$value = implode("", explode("\\", $value));
				$value = stripslashes(trim($value));
				$query[] = [
					'key' => 'raw',
					'value' => "($value)",
					'compare' => '=',
				];
				continue;
			}

			$ex = explode('_', $key);

			$format = $ex[1];
			$table_column = str_replace($needle_str . $format . '_', '', $key);
			$field_values = [];

			$field_id = wpl_flex::get_dbst_id($table_column);
			$field_type = wpl_flex::get_dbst_key('type', $field_id);

			if ($this->endsWith($key, '_property_type')) {
				if (strpos($value, ',') !== false) {
					$values = explode(',', $value);
					$correct_values = [];
					foreach ($values as $value_item) {
						if (intval($value_item)) {
							$correct_values[] = $this->get_property_type_name($value_item);
						} else {
							$correct_values[] = $value_item;
						}

					}
					// Drop 0 / -1 / unknown IDs so they don't reach the API as "PropertyType eq 0"
					$correct_values = array_filter($correct_values, function ($item) {
						$item = trim((string) $item);
						return $item !== '' && $item !== '0' && $item !== '-1';
					});
					$value = implode(',', $correct_values);
				} else {
					if (intval($value)) {
						$value = $this->get_property_type_name($value);
					}
				}

				// No usable property type (0, -1 or an ID with no name): skip the condition
				$value = trim((string) $value);
				if ($value === '' || $value === '0' || $value === '-1') {
					continue;
				}
			} elseif ($this->endsWith($key, '_listing')) {
				if (($value == 9 || $value == 10)) {
					$orQuery = [
						'relation' => $value == 10 ? 'OR' : 'AND',
					];
					$property_types = ['Residential Lease', 'Commercial Lease', 'Rental'];
					foreach ($property_types as $property_type) {
						$orQuery[] = [
							'key' => 'property_type',
							'value' => $property_type,
							'compare' => $value == 10 ? '=' : '!=',
						];
					}
					if ($value == 10) {
						$orQuery[] = [
							'key' => 'listing',
							'value' => 'For Lease',
							'compare' => '=',
						];
						$orQuery[] = [
							'key' => 'listing',
							'value' => 'For Rent',
							'compare' => '=',
						];
					}

					if ($value == 9) {
						$orQuery[] = [
							'key' => 'listing',
							'value' => 'For Sale',
							'compare' => '=',
						];
					}

					$query[] = $orQuery;
				}
				continue;
			} elseif ($format == 'feature') {
				$field_options = wpl_flex::get_field_options($field_id);
				foreach ($field_options['values'] as $field_option) {
					$field_values[$field_option['key']] = $field_option['value'];
				}
			} elseif ($format != 'text') {
				$flex_field_options = wpl_flex::get_field_options($field_id);

				// feature
				if (!empty($flex_field_options['values'])) {
					$values = explode(',', $value);
					$correct_values = [];
					foreach ($flex_field_options['values'] as $value_item) {
						foreach ($values as $value_selected_item) {
							if ($value_item['key'] == $value_selected_item) {
								$correct_values[] = $value_item['value'];
							}
						}
					}
					if (!empty($correct_values)) {
						$value = implode(',', $correct_values);
					}

				}

				// select
				if (!empty($flex_field_options['params'])) {
					$values = explode(',', $value);
					$correct_values = [];
					foreach ($flex_field_options['params'] as $value_item) {
						foreach ($values as $value_selected_item) {
							if ($value_item['key'] == $value_selected_item) {
								$correct_values[] = $value_item['value'];
							}
						}
					}
					if (!empty($correct_values)) {
						$value = implode(',', $correct_values);
					}
				}
			}


			$done_this = false;
			$created_query = apply_filters("wpl_rf_property/createQuery/$format", [], $table_column, $value, $vars);
			if (!empty($created_query)) {
				$query[] = $created_query;
				continue;
			}

			/** using detected files **/
			if (isset($find_files[$format])) {
				include($path . DS . $find_files[$format]);
				continue;
			}

			foreach ($files as $file) {
				include($path . DS . $file);

				if ($done_this) {
					/** add to detected files **/
					$find_files[$format] = $file;
					break;
				}
			}
		}

		return apply_filters('wpl_rf_property/createQuery/query', $query, $where);
	}

	static function startsWith($haystack, $needle)
	{
		$length = strlen($needle);
		return substr($haystack, 0, $length) === $needle;
	}

	static function endsWith($haystack, $needle)
	{
		$length = strlen($needle);
		if (!$length) {
			return true;
		}
		return substr($haystack, -$length) === $needle;
	}

	public function load_meta_mapping($mapping)
	{
		$fields = [];
		foreach ($mapping as $metaKey => $metaValue) {
			if (static::startsWith($metaKey, 'wpl_') === false) {
				continue;
			}
			$metaKey = substr($metaKey, 4);
			$fields[$metaKey] = $metaValue;
		}

		$flexCacheKey = "load_meta_mapping";
		$found = wp_cache_get($flexCacheKey, 'wpl_rf_property');
		if (!$found) {
			$existColumns = wpl_db::select("SELECT table_column FROM `#__wpl_dbst` WHERE table_column in ('" . implode("','", array_keys($fields)) . "')", 'loadColumn');
			wp_cache_set($flexCacheKey, $existColumns, 'wpl_rf_property', static::CACHE_TTL);
		} else {
			$existColumns = $found;
		}

		$existColumns = array_merge($existColumns, ['kind', 'pic_numb', 'confirmed', 'finalized', 'deleted', 'user_id', 'expired', 'source']);

		$namedColumns = [
			'field_2111' => 'Office Name',
			'field_2112' => 'Agent Name',
		];

		$cacheKey = "load_meta_mapping-categories";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$db_categories = wpl_flex::get_categories(0);
			wp_cache_set($cacheKey, $db_categories, 'wpl_rf_property', static::CACHE_TTL);
		} else {
			$db_categories = $found;
		}

		$categories = [];
		foreach ($db_categories as $db_category) {
			$categories[$db_category->name] = $db_category->id;
		}

		foreach ($fields as $field => $fieldOptions) {
			if (in_array($field, $existColumns) || $field == 'zip_id' || static::endsWith($field, '_si') || static::endsWith($field, '_unit')) {
				continue;
			}
			if (static::startsWith($field, 'location') && static::endsWith($field, '_name')) {
				continue;
			}
			$fieldName = ucwords(str_replace('_', ' ', $field));
			if (!empty($namedColumns[$field])) {
				$fieldName = $namedColumns[$field];
			}
			$category = 1;
			if (!empty($fieldOptions['category'])) {
				$categoryName = $fieldOptions['category'];
				if (empty($categories[$categoryName])) {
					$query = "INSERT INTO `#__wpl_dbcat` (`name`,`prefix`,`kind`) VALUES ('{$categoryName}','RF','0')";
					$categories[$categoryName] = wpl_db::q($query, 'insert');
					wp_cache_delete($cacheKey, 'wpl_rf_property');
				}
				$category = $categories[$categoryName];
			}
			// to make sure another process didn't create it
			if (wpl_flex::get_dbst_id($field, 0)) {
				continue;
			}
			$type = 'text';
			if (!empty($fieldOptions['return_type'])) {
				if ($fieldOptions['return_type'] == 'array') {
					$type = 'feature';
				} else {
					$type = $fieldOptions['return_type'];
				}
			}

			$data = [
				'id' => wpl_flex::get_new_dbst_id(),
				'category' => $category,
				'type' => $type,
				'kind' => 0,
				'table_name' => 'wpl_properties',
				'table_column' => $field,
				'name' => $fieldName,
				'pshow' => 1,
				'pdf' => 1,
				'is_fly' => 1,
			];
			wpl_db::insert('wpl_dbst', $data);
			wp_cache_delete($flexCacheKey, 'wpl_rf_property');
		}
		return $mapping;
	}

	public function rf_after_mapping($posts)
	{
		$cacheKey = "rf_after_mapping";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!$found) {
			$fields = wpl_db::select("SELECT id, table_column, `type` from `#__wpl_dbst` where kind = 0 and `type` in ('select', 'feature', 'listings', 'property_types')", 'loadAssocList');
			wp_cache_set($cacheKey, $fields, 'wpl_rf_property', static::CACHE_TTL);
		} else {
			$fields = $found;
		}

		$specialFields = [];
		foreach ($fields as $field) {
			$specialFields[$field['table_column']] = $field;
		}
		foreach ($posts as &$post) {
			if (empty($post->meta_data)) {
				continue;
			}
			foreach ($post->meta_data as $metaKey => $metaValue) {
				if (strpos($metaKey, 'wpl_') !== 0) {
					continue;
				}
				$newKey = substr($metaKey, 4); // remove wpl_ prefix
				if (in_array($newKey, array_keys($specialFields))) {

					$field = $specialFields[$newKey];
					if ($field['type'] == 'listings') {
						$post->meta_data[$newKey] = $this->map_listing($post->meta_data[$metaKey]);
						continue;
					} else if ($field['type'] == 'property_types') {
						$post->meta_data[$newKey] = $this->map_property_type($post->meta_data[$metaKey]);
						continue;
					} else if (
						$field['type'] == 'select' && (
							is_array($post->meta_data[$metaKey])
								? !empty($post->meta_data[$metaKey])
								: strlen((string) ($post->meta_data[$metaKey] ?? '')) > 0
						)
					) {
						$post->meta_data[$newKey] = $this->map_select_type($field['id'], is_array($post->meta_data[$metaKey]) ? array_shift($post->meta_data[$metaKey]) :$post->meta_data[$metaKey]);
						continue;
					} else if ($field['type'] == 'feature') {
						if (is_string($post->meta_data[$metaKey])) {
							$post->meta_data[$metaKey] = explode(',', $post->meta_data[$metaKey]);
						}
						$post->meta_data[$newKey] = $this->map_feature_type($field['id'], $post->meta_data[$metaKey]);

						if (strlen($post->meta_data[$newKey] ?? '') > 0) {
							$post->meta_data[$newKey . '_options'] = $post->meta_data[$newKey];
							$post->meta_data[$newKey] = 1;
						} else {
							$post->meta_data[$newKey] = 0;
						}
						continue;
					}
				}
				if (is_array($post->meta_data[$metaKey])) {
					$post->meta_data[$newKey] = implode(', ', $post->meta_data[$metaKey]);
				} else {
					$post->meta_data[$newKey] = $post->meta_data[$metaKey];
				}
			}
			$post->meta_data['zip_id'] = $post->meta_data['zip_id'] ?? null;
			$post->meta_data['sp_openhouse'] = $post->meta_data['sp_openhouse'] ?? null;
			$post->meta_data['sp_forclosure'] = $post->meta_data['sp_forclosure'] ?? null;
			$post->meta_data['sp_featured'] = $post->meta_data['sp_featured'] ?? null;
			$post->meta_data['sp_hot'] = $post->meta_data['sp_hot'] ?? null;
			$post->meta_data['meta_keywords'] = $post->meta_data['meta_keywords'] ?? '';
			$post->meta_data['show_internet'] = $post->meta_data['show_internet'] ?? 1;
			$post->meta_data['kind'] = $post->meta_data['kind'] ?? 0;
			$post->meta_data['finalized'] = 1;
			$post->meta_data['confirmed'] = 1;
			$post->meta_data['deleted'] = 0;
			$post->meta_data['expired'] = 0;
			if (empty($post->meta_data['kind'])) {
				$post->meta_data['kind'] = 0;
			}
		}
		unset($post);

		$this->apply_openhouse_tag($posts);

		$saved_properties = $this->preload_saved_properties($posts);

		foreach ($posts as &$post) {
			if (empty($post->meta_data)) {
				continue;
			}
			$mls_id = $post->meta_data['mls_id'];
			$ref_id = $post->meta_data['ref_id'];
			$source = $post->meta_data['source'];
			$kind = $post->meta_data['kind'];
			$rfData = (array)$post->meta_data['realty_feed_raw_data'];

			$lookup_key = static::saved_property_key($kind, $mls_id, $source);
			$saved_property = $saved_properties[$lookup_key] ?? null;
			if (empty($saved_property)) {
				$default_user_id = wpl_settings::get('rf_default_user');

				if (empty($default_user_id)) {
					$default_user_id = 0;
				}

				$property_id = wpl_property::create_property_default(1, $kind, false);

				$property = [
					'kind' => $kind,
					'mls_id' => $mls_id,
					'user_id' => $default_user_id,
					'ref_id' => $ref_id,
					'source' => $source,
					'deleted' => 0,
					'expired' => 0,
					'confirmed' => 1,
					'finalized' => 1,
					'last_sync_date' => gmdate('Y-m-d H:i:s'),
				];

				$property = apply_filters('wpl_rf_property/rf_after_mapping/property', $property, $rfData, $property_id);

				wpl_db::update('wpl_properties', $property, 'id', $property_id);
				// for multisites
				if (wpl_global::is_multisite()) {
					wpl_db::update('wpl_properties', ['source_blog_id' => wpl_global::get_current_blog_id(),], 'id', $property_id);
				}
				$property['id'] = $property_id;
				$saved_properties[$lookup_key] = $property;
			} else {
				$property_id = $saved_property['id'];
				$this->update_existing_property($property_id, $saved_property, $ref_id, $rfData);
			}
			$post->meta_data['_wpl_id'] = intval($property_id);
			$post->meta_data['id'] = intval($property_id);
			$post->meta_data['show_address'] = $post->meta_data['show_address'] ?? 1;
			if (empty($rfData['UnparsedAddress'])) {
				$post->meta_data['show_address'] = 0;
			}
		}
		unset($post);

		return $posts;
	}

	/**
	 * Key used to index preloaded `#__wpl_properties` rows.
	 *
	 * Normalised to match how MySQL compared these columns in the per-listing
	 * query this replaced: `kind` is numeric, and the default collation makes
	 * `mls_id` / `source` case- and trailing-space-insensitive. Without that, a
	 * row stored as 'ABC123' would not be found under a feed value of 'abc123'
	 * and the listing would be recreated as a duplicate.
	 */
	private static function saved_property_key($kind, $mls_id, $source)
	{
		return intval($kind)
			. '|' . strtolower(rtrim((string)$mls_id))
			. '|' . strtolower(rtrim((string)$source));
	}

	private function preload_saved_properties($posts)
	{
		$groups = [];
		foreach ($posts as $post) {
			if (empty($post->meta_data)) {
				continue;
			}
			$mls_id = $post->meta_data['mls_id'] ?? null;
			$kind = $post->meta_data['kind'] ?? 0;
			$source = $post->meta_data['source'] ?? '';

			$group_key = intval($kind) . '|' . strtolower(rtrim((string)$source));
			if (!isset($groups[$group_key])) {
				$groups[$group_key] = ['kind' => $kind, 'source' => $source, 'mls_ids' => []];
			}
			// Keyed to de-duplicate repeated mls_ids within the batch.
			$groups[$group_key]['mls_ids'][(string)$mls_id] = $mls_id;
		}

		$saved = [];
		foreach ($groups as $group) {
			$kind = intval($group['kind']);
			$source = wpl_db::escape($group['source']);

			/** chunked so the statement stays a sane size on marker requests **/
			foreach (array_chunk($group['mls_ids'], 500) as $chunk) {
				$escaped = [];
				foreach ($chunk as $mls_id) {
					$escaped[] = "'" . wpl_db::escape($mls_id) . "'";
				}

				$query = "SELECT * FROM `#__wpl_properties` WHERE kind = '" . $kind
					. "' AND `source` = '" . $source
					. "' AND mls_id IN (" . implode(',', $escaped) . ")"
					. " ORDER BY id ASC";
				$rows = wpl_db::select($query, 'loadAssocList');
				if (empty($rows)) {
					continue;
				}

				foreach ($rows as $row) {
					$key = static::saved_property_key($kind, $row['mls_id'], $group['source']);
					// The per-listing query used loadAssoc, i.e. the first match.
					// Keep that when duplicates exist.
					if (!isset($saved[$key])) {
						$saved[$key] = $row;
					}
				}
			}
		}

		return $saved;
	}

	public function getOpenDates($refId)
	{
		if (empty($refId)) {
			return [];
		}
		$cacheKey = "wpl-openhouse-$refId";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (!empty($found) && !empty($found['timestamp'])) {
			if (time() - $found['timestamp'] < 7200) {
				return $found['result'];
			}
		}
		try {
			$items = $this->doRfRequest('OpenHouse', [
				['method' => 'where', 'field' => 'ListingKey', 'operator' => 'eq', 'value' => $refId],
				['method' => 'where', 'field' => 'OpenHouseDate', 'operator' => 'ge', 'value' => gmdate('Y-m-d', strtotime('-1 day'))],
			]);

			$openDates = $this->build_open_dates($items);
			wp_cache_set($cacheKey, ['result' => $openDates, 'timestamp' => time()], 'wpl_rf_property', 7200);
			return $openDates;
		} catch (Exception $e) {
			return [];
		}
	}

	/**
	 * Turns RealtyFeed OpenHouse rows into WPL opendates items, dropping the ones already over.
	 *
	 * @param array $items OpenHouse rows of a single listing
	 * @return array
	 */
	private function build_open_dates($items)
	{
		usort($items, function ($a, $b) {
			$dateA = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $a->OpenHouseStartTime);
			$dateB = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $b->OpenHouseStartTime);
			return $dateA <=> $dateB;
		});
		$openDates = [];
		$timezone = new DateTimeZone(wp_timezone_string());
		$now = new DateTime('now', $timezone);

		$dateFormatArr = explode(':', wpl_global::get_setting('main_date_format') ?? '');
		$dateFormat = trim($dateFormatArr[0]) !== '' ? $dateFormatArr[0] : 'Y-m-d';
		$timeFormat = get_option('time_format') ?: 'H:i';

		$dateFormat = apply_filters('wpl_rf_property/getOpenDates/date_format', $dateFormat);
		$timeFormat = apply_filters('wpl_rf_property/getOpenDates/time_format', $timeFormat);

		foreach ($items as $key => $open_row) {
			$itemDateStart = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $open_row->OpenHouseStartTime);
			$itemDateEnd = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $open_row->OpenHouseEndTime);
			if (!$itemDateStart or !$itemDateEnd) {
				continue;
			}

			if ($itemDateEnd->getTimestamp() < $now->getTimestamp()) {
				continue;
			}
			$itemDateStart->setTimeZone($timezone);
			$openHouseStartTime = $itemDateStart->format($timeFormat);
			$date = $itemDateStart->format($dateFormat);

			$itemDateEnd->setTimeZone($timezone);
			$openHouseEndTime = $itemDateEnd->format($timeFormat);
			$openDate = (object)[
				'item_extra3' => '',
				'item_name' => $date,
				'item_extra2' => 'Start time: ' . $openHouseStartTime . ' - ' . 'End time: ' . $openHouseEndTime,
				'start_timestamp' => $itemDateStart->getTimestamp(),
				'end_timestamp' => $itemDateEnd->getTimestamp(),
				'id' => 0 - $key,
				'raw' => $open_row,
			];
			$openDates[] = apply_filters('wpl_rf_property/getOpenDates/openDate', $openDate, $open_row);
		}

		return $openDates;
	}

	/**
	 * Sets sp_openhouse on MLS On The Fly listings from their RealtyFeed open houses.
	 *
	 * The MOF mapping has no source for sp_openhouse, so it reached the listing as null and the
	 * Open House tag never showed, although the detail page listed the dates, since that page
	 * asks RealtyFeed for them itself. Asking per listing here would be one HTTP call per card,
	 * so the whole page is asked for at once, and the answer primes the cache getOpenDates()
	 * reads so the detail page does not ask again.
	 *
	 * A value the mapping does supply is left alone.
	 *
	 * Only listing cards show the tag, so only search() asks for this (see $tag_open_houses), and
	 * only for listing kinds whose Open House tag is shown as a ribbon. Every other MOF query
	 * (totals, markers, single listings, imports) skips it, as each would otherwise cost an
	 * OpenHouse request for a tag nobody sees.
	 *
	 * @param array $posts
	 * @return void
	 */
	private function apply_openhouse_tag(&$posts)
	{
		if (!$this->tag_open_houses) {
			return;
		}

		$refIds = [];
		foreach ($posts as $post) {
			if (empty($post->meta_data) or !empty($post->meta_data['sp_openhouse'])) {
				continue;
			}
			if (!static::openhouse_ribbon_enabled($post->meta_data['kind'] ?? 0)) {
				continue;
			}
			$refId = $post->meta_data['ref_id'] ?? '';
			if ($refId !== '' and $refId !== null) {
				$refIds[(string)$refId] = true;
			}
		}

		if (empty($refIds)) {
			return;
		}

		$openDates = $this->preload_open_dates(array_keys($refIds));

		foreach ($openDates as $refId => $dates) {
			if (!empty($dates)) {
				static::$nearest_open_dates[(string)$refId] = reset($dates);
			}
		}

		foreach ($posts as &$post) {
			if (empty($post->meta_data) or !empty($post->meta_data['sp_openhouse'])) {
				continue;
			}
			$refId = (string)($post->meta_data['ref_id'] ?? '');
			if (!empty($openDates[$refId])) {
				$post->meta_data['sp_openhouse'] = 1;
			}
		}
		unset($post);
	}

	/**
	 * Whether listing cards of a kind show the Open House tag, which they do only when the
	 * sp_openhouse tag field is enabled with its ribbon on (see wpl_activity_main_listing_gallery::tags()).
	 *
	 * @param int $kind
	 * @return boolean
	 */
	private static function openhouse_ribbon_enabled($kind)
	{
		$kind = (int)$kind;
		if (!isset(static::$openhouse_ribbon[$kind])) {
			$enabled = false;
			foreach (wpl_flex::get_tag_fields($kind) as $tag) {
				if (($tag->table_column ?? '') !== 'sp_openhouse') {
					continue;
				}
				$options = json_decode($tag->options ?? '', true);
				if (!empty($options['ribbon'])) {
					$enabled = true;
					break;
				}
			}
			static::$openhouse_ribbon[$kind] = apply_filters('wpl_rf_property/openhouse_tag/enabled', $enabled, $kind);
		}

		return static::$openhouse_ribbon[$kind];
	}

	public function openhouse_tag_html($html, $tag, $property)
	{
		if (($tag->table_column ?? '') !== 'sp_openhouse' or ($property['source'] ?? '') !== 'RF') {
			return $html;
		}

		$refId = (string)($property['ref_id'] ?? '');
		if ($refId === '') {
			return $html;
		}

		$openDate = static::$nearest_open_dates[$refId] ?? null;
		if (!$openDate) {
			$openDates = $this->getOpenDates($refId);
			$openDate = $openDates ? reset($openDates) : null;
		}
		if (!$openDate) {
			return $html;
		}

		if (!empty($openDate->start_timestamp) and !empty($openDate->end_timestamp)) {
			$timezone = new DateTimeZone(wp_timezone_string());
			$start = (new DateTime('@' . $openDate->start_timestamp))->setTimezone($timezone);
			$end = (new DateTime('@' . $openDate->end_timestamp))->setTimezone($timezone);
			$withinWeek = new DateTime('+7 days', $timezone);

			$startFormat = $start <= $withinWeek ? 'D \f\r\o\m g:i A' : 'M j \f\r\o\m g:i A';
			$when = $start->format($startFormat) . ' to ' . $end->format('g:i A');
		} else {
			$when = $openDate->item_name;
		}

		$label = wpl_esc::return_html_t($tag->name) . ': ' . esc_html($when);
		$label = apply_filters('wpl_rf_property/openhouse_tag/label', $label, $openDate, $tag, $property);

		return '<div class="wpl-listing-tag ' . $tag->table_column . '">' . $label . '</div>';
	}

	/**
	 * Open dates of several listings: from the cache when it holds all of them, otherwise one
	 * request for the whole set.
	 *
	 * The request always names the whole set, sorted, rather than only the listings missing from
	 * the cache. Each listing's cache entry expires on its own clock, so asking for just the
	 * missing ones gave a different ListingKey list on almost every view of the same page, and
	 * MOF's own response cache, keyed on the exact filter, could never answer it.
	 *
	 * @param array $refIds ListingKey values
	 * @return array Open dates keyed by ListingKey; listings without any map to an empty array
	 */
	private function preload_open_dates($refIds)
	{
		$refIds = array_values(array_unique(array_map('strval', $refIds)));
		sort($refIds, SORT_STRING);

		$result = [];
		$allCached = true;
		foreach ($refIds as $refId) {
			$found = wp_cache_get("wpl-openhouse-$refId", 'wpl_rf_property');
			if (!empty($found) && !empty($found['timestamp']) && time() - $found['timestamp'] < 7200) {
				$result[$refId] = $found['result'];
			} else {
				$allCached = false;
			}
		}

		if ($allCached) {
			return $result;
		}

		/** A listing rarely has more than a handful of upcoming open houses **/
		$top = min(200, count($refIds) * 10);

		try {
			$items = $this->doRfRequest('OpenHouse', [
				['method' => 'in', 'field' => 'ListingKey', 'operator' => 'in', 'value' => $refIds],
				['method' => 'where', 'field' => 'OpenHouseDate', 'operator' => 'ge', 'value' => gmdate('Y-m-d', strtotime('-1 day'))],
			], [], ['ALL'], $top);
		} catch (Exception $e) {
			return $result;
		}

		$grouped = array_fill_keys($refIds, []);
		foreach ($items as $item) {
			$key = (string)($item->ListingKey ?? '');
			if (isset($grouped[$key])) {
				$grouped[$key][] = $item;
			}
		}

		/** A full page may have cut some listings' rows off, so its answers are not safe to cache **/
		$complete = count($items) < $top;

		foreach ($grouped as $refId => $rows) {
			$openDates = $this->build_open_dates($rows);
			$result[$refId] = $openDates;

			if ($complete) {
				wp_cache_set("wpl-openhouse-$refId", ['result' => $openDates, 'timestamp' => time()], 'wpl_rf_property', 7200);
			}
		}

		return $result;
	}

	/**
	 * ListingKeys with an open house within a date window, soonest first, for the sf_openhouse search.
	 *
	 * @param string $startDate Window start, Y-m-d
	 * @param string $endDate Window end, Y-m-d
	 * @return string[]|null Unique ListingKeys, or null when the request failed
	 */
	public function get_openhouse_listing_keys($startDate, $endDate)
	{
		$cacheKey = 'wpl_rf_oh_keys_' . md5($startDate . '|' . $endDate);
		$cached = get_transient($cacheKey);
		if (is_array($cached)) {
			return $cached;
		}

		$max = (int)apply_filters('wpl_rf_property/openhouse_search/max_keys', static::OPENHOUSE_SEARCH_MAX_KEYS);
		$keys = [];

		try {
			$rf = \Realtyna\MlsOnTheFly\Boot\App::get(\Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RF::class);
			$pageSize = 200;

			for ($page = 0; $page < 10; $page++) {
				$RFQuery = new \Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RFQuery();
				$RFQuery->set_entity('OpenHouse');
				$RFQuery->set_select(['ListingKey', 'OpenHouseDate']);
				$RFQuery->set_top($pageSize);
				$RFQuery->set_skip($page * $pageSize);
				$RFQuery->set_order(['OpenHouseDate', 'asc']);
				$RFQuery->add_filter('where', 'OpenHouseDate', 'ge', $startDate);
				$RFQuery->add_filter('where', 'OpenHouseDate', 'le', $endDate);

				$response = $rf->get($RFQuery, [
					'expand' => false,
					'ignore_global_filter' => true,
					'ignore_featured_properties' => true,
					'count' => false,
				]);
				if (!$response or !$response->success) {
					return null;
				}
				if (empty($response->items)) {
					break;
				}

				foreach ($response->items as $item) {
					$key = (string)($item->ListingKey ?? '');
					if ($key !== '') {
						$keys[$key] = true;
					}
					if (count($keys) >= $max) {
						break 2;
					}
				}

				if (count($response->items) < $pageSize) {
					break;
				}
			}
		} catch (Exception $e) {
			return null;
		} catch (Error $e) {
			return null;
		}

		$keys = array_keys($keys);
		set_transient($cacheKey, $keys, 600);

		return $keys;
	}

	public function fetch_agent_info($property)
	{
		if (!empty($property['list_office_mls_id']) && empty($property['field_2111'])) {
			$property['RF_Office'] = $this->getOffice($property['list_office_mls_id']);
			if (!empty($property['RF_Office'])) {
				$property['field_2111'] = $property['RF_Office']['OfficeName'];
			}
		}
		if (!empty($property['list_agent_mls_id']) && empty($property['field_2112'])) {
			$property['RF_Agent'] = $this->getAgent($property['list_agent_mls_id']);
			if (!empty($property['RF_Agent'])) {
				$property['field_2112'] = $property['RF_Agent']['MemberFullName'];
			}

		}

		return $property;
	}

	public function doRfRequest($entity, $where, $orders = [], $select = ['ALL'], $top = null)
	{
		$rf = \Realtyna\MlsOnTheFly\Boot\App::get(\Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RF::class);
		$RFQuery = new \Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RFQuery();
		$RFQuery->set_entity($entity);
		$RFQuery->set_select($select);
		if (!empty($top) && $top > 0) {
			$RFQuery->set_top($top);
		}

		foreach ($where as $whereItem) {
			$RFQuery->add_filter($whereItem['method'], $whereItem['field'], $whereItem['operator'], $whereItem['value']);
		}
		if (!empty($orders)) {
			foreach ($orders as $order) {
				$RFQuery->set_order($order);
			}
		}

		$args = [];

		if ($entity != 'Property') {
			$args = [
				'expand' => false,
				'ignore_global_filter' => true,
				'ignore_featured_properties' => true,
				'count' => false,
			];
		}

		$RFResponse = $rf->get($RFQuery, $args);
		return $RFResponse->items;
	}

	public function getAgent($agentMlsId)
	{
		if (empty($agentMlsId)) {
			return [];
		}
		$cached = $this->getCachedRfEntity('member', $agentMlsId);
		if ($cached !== null) {
			return $cached;
		}
		try {
			$items = $this->doRfRequest('Member', [
				['method' => 'where', 'field' => 'MemberMlsId', 'operator' => 'eq', 'value' => $agentMlsId]
			], [], ['ALL'], 1);
			$agent = empty($items) ? [] : (array)$items[0];
			$this->setCachedRfEntity('member', $agentMlsId, $agent);
			return $agent;
		} catch (Exception $e) {
			return [];
		}
	}

	public function getOffice($officeMlsId)
	{
		if (empty($officeMlsId)) {
			return [];
		}
		$return = apply_filters('wpl_rf_property/getOffice', null, $officeMlsId, $this);
		if ($return !== null) {
			return $return;
		}
		$cached = $this->getCachedRfEntity('office', $officeMlsId);
		if ($cached !== null) {
			return $cached;
		}
		try {
			$items = $this->doRfRequest('Office', [
				['method' => 'where', 'field' => 'OfficeMlsId', 'operator' => 'eq', 'value' => $officeMlsId]
			], [], ['ALL'], 1);
			$office = empty($items) ? [] : (array)$items[0];
			$this->setCachedRfEntity('office', $officeMlsId, $office);
			return $office;
		} catch (Exception $e) {
			return [];
		}
	}

	/**
	 * Read a cached Member/Office record.
	 *
	 * Follows getOpenDates()'s idiom: the stored timestamp is checked as well as
	 * the object-cache TTL, so the window holds even where the backend ignores it.
	 * "Not found" is cached too - an unmatched id would otherwise re-query on
	 * every listing view.
	 *
	 * @return array|null Null when nothing usable is cached.
	 */
	private function getCachedRfEntity($type, $id)
	{
		$found = wp_cache_get("wpl-rf-$type-$id", 'wpl_rf_property');
		if (!empty($found) && !empty($found['timestamp'])) {
			if (time() - $found['timestamp'] < $this->rfEntityCacheTtl()) {
				return $found['result'];
			}
		}

		return null;
	}

	private function setCachedRfEntity($type, $id, $result)
	{
		wp_cache_set(
			"wpl-rf-$type-$id",
			['result' => $result, 'timestamp' => time()],
			'wpl_rf_property',
			$this->rfEntityCacheTtl()
		);
	}

	private function rfEntityCacheTtl()
	{
		return (int)apply_filters('wpl_rf_property/rf_entity_cache_ttl', static::RF_ENTITY_CACHE_TTL);
	}

	public function parse_post_meta($post_id, $return_array = false)
	{
		if (is_object($post_id)) {
			$row = $post_id->meta_data;
			$rawData = $row['realty_feed_raw_data'];
			$row['googlemap_lt'] = $rawData->Latitude ?? null;
			$row['googlemap_ln'] = $rawData->Longitude ?? null;
			$row['mls_id'] = $rawData->ListingId;
			$row['ref_id'] = $rawData->ListingKey;
			$row['price'] = $rawData->ListPrice;
			$row['price_si'] = $rawData->ListPrice;
			$row['price_unit'] = 260;
			$row['kind'] = 0;
			$saved_property = wpl_db::select("SELECT * FROM `#__wpl_properties` WHERE kind = '0' and mls_id = '{$rawData->ListingId}' and `source` = 'RF'", 'loadAssoc');
			if (!$saved_property) {
				$default_user_id = wpl_settings::get('rf_default_user');

				if (empty($default_user_id)) {
					$default_user_id = 0;
				}

				$property_id = wpl_property::create_property_default(1, 0, false);

				$property = [
					'kind' => 0,
					'mls_id' => $row['mls_id'],
					'user_id' => $default_user_id,
					'ref_id' => $row['ref_id'],
					'source' => 'RF',
					'deleted' => 0,
					'expired' => 0,
					'confirmed' => 1,
					'finalized' => 1,
					'last_sync_date' => gmdate('Y-m-d H:i:s'),
				];

				$property = apply_filters('wpl_rf_property/rf_after_mapping/property', $property, (object)$row, $property_id);

				wpl_db::update('wpl_properties', $property, 'id', $property_id);
			} else {
				$property_id = $saved_property['id'];
				$this->update_existing_property($property_id, $saved_property, $row['ref_id'], $row);
			}
			$row['_wpl_id'] = $property_id;
			$row['id'] = $property_id;
			$row = apply_filters('wpl_rf_property/parse_post_meta', (object)$row, [], $this);
			return $return_array ? (array)$row : $row;
		}
		$meta = get_post_meta($post_id);
		if (empty($meta)) {
			return $return_array ? [] : null;
		}
		$row = new stdClass();
		$row->post_id = $post_id;
		foreach ($meta as $meta_key => $meta_value) {
			if (!empty($meta_value)) {
				if (count($meta_value) == 1) {
					$row->{$meta_key} = $meta_value[0];
				} else {
					$row->{$meta_key} = $meta_value;
				}
			}
		}
		if (empty($row->id)) {
			$row->id = $row->_wpl_id ?? null;
		}
		$row = apply_filters('wpl_rf_property/parse_post_meta', $row, $meta, $this);
		return $return_array ? (array)$row : $row;

	}

	private function update_existing_property($property_id, $saved_property, $ref_id, $rfData)
	{
		if (!empty($ref_id) && (empty($saved_property['ref_id']) || $ref_id != $saved_property['ref_id'])) {
			wpl_db::set('wpl_properties', $property_id, 'ref_id', $ref_id);
			wp_cache_delete("get_cloud_post_id-$property_id", 'wpl_rf_property');
		}
		$update = apply_filters('wpl_rf_property/rf_after_mapping/property/update', [], $saved_property, $rfData);

		$default_user_id = wpl_settings::get('rf_default_user');
		if (empty($update['user_id']) and empty($saved_property['user_id']) and !empty($default_user_id)) {
			$update['user_id'] = $default_user_id;
		}

		if (empty($saved_property['last_sync_date']) ||
			$saved_property['last_sync_date'] == '0000-00-00 00:00:00' ||
			time() >= strtotime($saved_property['last_sync_date']) + 86400
		) {
			$update['last_sync_date'] = gmdate('Y-m-d H:i:s');
		}
		if (!empty($update)) {
			wpl_db::update('wpl_properties', $update, 'id', $property_id);
		}
		return $update;
	}

	public function setting_changed($name, $value, $old_value)
	{
		if ($name == 'rf_default_user' && !empty($old_value)) {
			wpl_db::q("UPDATE `#__wpl_properties` SET user_id = $value WHERE user_id = $old_value and `source` = 'RF'");
		}
	}

	private function rf_query($args)
	{
		add_filter('realtyna_rf_shell_cloud_posts', [$this, 'rf_after_mapping'], 99);
		if (empty($args['post_type'])) {
			$args['post_type'] = 'wpl_property';
		}
		if (!empty($this->columns)) {
			$max_records = 2000;
			$args['posts_per_page'] = intval(wpl_request::getVar('limit', $max_records));
			if ($args['posts_per_page'] < 1 || $args['posts_per_page'] > $max_records) {
				$args['posts_per_page'] = $max_records;
			}
			$args['rf_select_fields'] = $this->columns;
		}
		$args['ignore_sticky_posts'] = true;
		$args = apply_filters('wpl_rf_property/rf_query', $args);
		return new WP_Query($args);
	}

	public function get_cloud_post_id($property_id)
	{
		$cacheKey = "get_cloud_post_id-$property_id";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if ($found) {
			return $found;
		}
		if (wpl_global::is_multisite()) {
			$fs = wpl_sql_parser::getInstance();
			$fs->disable();
		}
		$ref_id = wpl_db::select("SELECT ref_id from `#__wpl_properties` WHERE id = '$property_id'", 'loadResult');
		if (empty($ref_id)) {
			return null;
		}
		$result = wpl_db::select("SELECT post_id from `#__realtyna_rf_mappings` WHERE listing_key = '$ref_id'", 'loadResult');
		wp_cache_set($cacheKey, $result, 'wpl_rf_property', static::CACHE_TTL);
		if (wpl_global::is_multisite()) {
			$fs = wpl_sql_parser::getInstance();
			$fs->enable();
		}
		return $result;
	}

	public function search($orderBy, $order, $start, $limit)
	{
		if (empty($limit)) {
			$limit = 10;
		}

		if ($limit > 500) {
			$limit = 500;
		}
		$orderBy = str_replace('`', '', $orderBy);

		$args = array(
			"post_type" => 'wpl_property',
			"paged" => ($start / $limit),
			"posts_per_page" => $limit,
			'orderby' => str_replace('p.', '', $orderBy),
			'order' => $order,
			'meta_query' => [],
		);
		if (!empty($this->query)) {
			$args['meta_query'] = $this->query;
		}

		/** Marker queries select a few columns and render no cards, so they need no Open House tag **/
		$this->tag_open_houses = empty($this->columns);
		try {
			$result = $this->rf_query($args);
		} finally {
			$this->tag_open_houses = false;
		}
		$this->total = $result->found_posts;
		$this->searched = true;
		$properties = [];
		foreach ($result->posts as $property) {
			$cloud_property = $this->parse_post_meta(!empty($this->columns) ? $property : $property->ID);
			$correct_property = (object)$this->merge_fields($property->_wpl_id, (array)$cloud_property);
			$correct_property->id = $property->_wpl_id;
			$properties[] = $correct_property;
		}
		return $properties;
	}

	public function get_raw_data($orderBy, $order, $start, $limit)
	{
		$rf = \Realtyna\MlsOnTheFly\Boot\App::get(\Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RF::class);
		$args = array(
			"post_type" => 'wpl_property',
			"paged" => ($start / $limit),
			"posts_per_page" => $limit,
			'orderby' => str_replace('p.', '', $orderBy),
			'order' => $order,
			'meta_query' => [],
			'rf_params' => [
				'clusters' => 25
			],
			'inject' => false
		);
		if (!empty($this->query)) {
			$args['meta_query'] = $this->query;
		}
		$query = $this->rf_query($args);
		return $rf->get($query);
	}

	private function merge_fields($property_id, $cloud_data)
	{
		$local = $this->get_local_property($property_id);
		$return = array_merge($cloud_data, $local);
		return apply_filters('wpl_rf_property/merge_fields', $return, $property_id);
	}

	private function get_local_property($propertyId)
	{
		$result = wpl_db::select('select id, user_id from `#__wpl_properties` where id = ' . $propertyId, 'loadAssoc', true);
		if (empty($result)) {
			return [];
		}
		// to remove columns that have no value
		return array_filter($result);
	}

	private function import_missing_listing($property_id)
	{
		$values = wpl_db::get(['mls_id', 'source', 'ref_id'], 'wpl_properties', 'id', $property_id);
		if (empty($values)) {
			return null;
		}
		$mls_id = $values->mls_id;
		$source = $values->source;
		$ref_id = $values->ref_id;
		if (empty($mls_id) || $source != 'RF' || strpos($ref_id ?? '', '_not_found')) {
			return null;
		}
		$args = array(
			"post_type" => 'wpl_property',
			"paged" => 0,
			"posts_per_page" => 1,
			'orderby' => 'mls_id',
			'order' => 'ASC',
			'meta_query' => $this->getQuery(['sf_select_mls_id' => $mls_id]),
		);
		if (!empty($this->query)) {
			$args['meta_query'] = $this->query;
		}
		$result = $this->rf_query($args);
		if (empty($result->found_posts)) {
			wpl_db::set('wpl_properties', 'id', 'ref_id', $ref_id . '_not_found');
			return null;
		}
		return $this->get_cloud_post_id($property_id);
	}

	public function get_property_raw_data($property_id, $output_type = 'loadAssoc')
	{
		$cacheKey = "$property_id-$output_type";
		if (!empty(wpl_rf_property::$cached[$cacheKey])) {
			return wpl_rf_property::$cached[$cacheKey];
		}
		$post_id = $this->get_cloud_post_id($property_id);

		if (empty($post_id)) {
			$post_id = $this->import_missing_listing($property_id);
			if (empty($post_id)) {
				return [];
			}
		}
		$result = $this->parse_post_meta($post_id, true);
		if (empty($result)) {
			$ref_id = wpl_db::select("SELECT ref_id from `#__wpl_properties` WHERE id = '$property_id'", 'loadResult');
			$args = array(
				'name' => $ref_id
			);
			$posts = $this->rf_query($args);
			if (!empty($posts->posts[0])) {
				$result = $this->parse_post_meta($posts->posts[0]->ID, true);
			}
		} else {
			if (empty($result['id'])) {
				$result['id'] = $property_id;
			}
			if (class_exists('wpl_sql_parser')) wpl_sql_parser::getInstance()->disable();
			$saved_property = wpl_db::select("SELECT * FROM `#__wpl_properties` WHERE id = '{$result['id']}' and `source` = 'RF'", 'loadAssoc');
			if (class_exists('wpl_sql_parser')) wpl_sql_parser::getInstance()->enable();
			if (!empty($saved_property)) {
				$update = $this->update_existing_property($property_id, $saved_property, $saved_property['ref_id'], $result);
				foreach ($update as $field => $value) {
					$result[$field] = $value;
				}
			}
		}
		if (!empty($result)) {
			$result = $this->merge_fields($property_id, $result);
		}
		wpl_rf_property::$cached[$cacheKey] = $result;
		return $output_type != 'loadAssoc' ? (object)$result : $result;
	}

	public static function get_location_names($level, $conditions = [])
	{
		$mapped = [
			2 => 'StateOrProvince',
			3 => 'CountyOrParish',
			4 => 'City',
			5 => 'SubdivisionName',
		];
		$mapped = apply_filters('wpl_rf_property/get_location_names/mapped', $mapped);

		if (empty($mapped[$level])) {
			return [];
		}

		$rf = \Realtyna\MlsOnTheFly\Boot\App::get(\Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RF::class);
		$RFQuery = new \Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RFQuery();
		$RFQuery->set_entity('Property');
		$RFQuery->set_top(1000);
		$RFQuery->set_groups([$mapped[$level], 'aggregate($count as ' . $mapped[$level] . 'Count)']);
		if (!empty($conditions)) {
			foreach ($conditions as $table_column => $column_value) {
				if (!is_array($column_value)) {
					$column_value = trim($column_value);
					if (empty($column_value)) {
						continue;
					}
					$column_value = explode(',', $column_value);
				}
				$levelNumber = str_replace('location', '', $table_column);
				$levelNumber = intval(str_replace('_name', '', $levelNumber));
				$RFQuery->add_filter('where', $mapped[$levelNumber], 'eq', implode(', ', $column_value));
			}
		}

		$RFResponse = $rf->get($RFQuery);
		$return = [];
		foreach ($RFResponse->items as $item) {
			$return[] = $item[$mapped[$level]];
		}
		return apply_filters('wpl_rf_property/get_location_names', $return, $level);
	}

	/**
	 * Counts the RealtyFeed listings per listing type or per property type, for the dashboard statistics.
	 * The feed is grouped by PropertyType in one aggregate request (global filters apply); listing type is
	 * derived from PropertyType the same way the wpl_listing meta mapping does it (contains "Lease" => For Rent).
	 * @param string $field listing|property_type
	 * @return array rows of ['count' => int, $field => WPL listing/property type id]
	 */
	public function get_stats($field)
	{
		if (!in_array($field, ['listing', 'property_type'])) {
			return [];
		}

		$cacheKey = "get_stats-$field";
		$found = wp_cache_get($cacheKey, 'wpl_rf_property');
		if (is_array($found)) {
			return $found;
		}

		$rf = \Realtyna\MlsOnTheFly\Boot\App::get(\Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RF::class);
		$RFQuery = new \Realtyna\MlsOnTheFly\Components\CloudPost\SubComponents\RFClient\SDK\RF\RFQuery();
		$RFQuery->set_entity('Property');
		$RFQuery->set_top(1000);
		$RFQuery->set_groups(['PropertyType', 'aggregate($count as PropertyTypeCount)']);

		try {
			$RFResponse = $rf->get($RFQuery);
		} catch (\Throwable $e) {
			return [];
		}

		$counts = [];
		foreach ((array)($RFResponse->items ?? []) as $item) {
			$item = (array)$item;
			$property_type = trim((string)($item['PropertyType'] ?? ''));
			$count = intval($item['PropertyTypeCount'] ?? 0);
			if ($property_type === '' || $count <= 0) {
				continue;
			}

			if ($field == 'listing') {
				$name = stripos($property_type, 'Lease') !== false ? 'For Rent' : 'For Sale';
				$name = apply_filters('wpl_rf_property/get_stats/listing_name', $name, $property_type);
				$id = $this->map_listing($name);
			} else {
				$id = $this->map_property_type($property_type);
			}

			if (!$id) {
				continue;
			}
			$counts[$id] = ($counts[$id] ?? 0) + $count;
		}

		$stats = [];
		foreach ($counts as $id => $count) {
			$stats[] = ['count' => $count, $field => $id];
		}

		$stats = apply_filters('wpl_rf_property/get_stats', $stats, $field);
		wp_cache_set($cacheKey, $stats, 'wpl_rf_property', static::CACHE_TTL);
		return $stats;
	}

	public function get_total($conditions = [])
	{

		$args = array(
			"post_type" => 'wpl_property',
			"posts_per_page" => -1,
			'meta_query' => [],
		);

		if (!empty($conditions)) {
			$args['meta_query'] = [];
			foreach ($conditions as $table_column => $column_value) {
				if (!is_array($column_value)) {
					$column_value = trim($column_value);
					if (empty($column_value)) {
						continue;
					}
					$column_value = explode(',', $column_value);
				}
				$orQuery = [
					'relation' => 'OR',
				];
				foreach ($column_value as $column_value_item) {
					$column_value_item = trim($column_value_item);
					if (empty($column_value_item)) {
						continue;
					}
					$orQuery[] = [
						'key' => $table_column,
						'value' => $column_value_item,
						'compare' => '=',
					];
				}
				if (count($orQuery) == 1) {
					continue;
				}
				$args['meta_query'][] = $orQuery;
			}
		}
		$result = $this->rf_query($args);
		$this->total = $result->found_posts;

		return $this->total;
	}

	public static function auto_purge()
	{
		$last_month = gmdate('Y-m-d H:i:s', time() - 2592000);
		$last_week = gmdate('Y-m-d H:i:s', time() - 604800);
		if (wpl_global::is_multisite()) {
			$fs = wpl_sql_parser::getInstance();
			$fs->disable();
		}
		wpl_db::q(wpl_db::prepare("DELETE FROM `#__wpl_properties` WHERE `source` = 'RF' AND (`last_sync_date` != '0000-00-00 00:00:00' OR `last_modified_time_stamp` < %s) AND `last_sync_date` < %s LIMIT 5000", $last_month, $last_week), 'delete');

		if (wpl_global::is_multisite()) {
			$fs = wpl_sql_parser::getInstance();
			$fs->enable();
		}
	}
}

add_filter('rf_shell_meta_mapping_file', [wpl_rf_property::getInstance(), 'load_meta_mapping'], 99, 3);
add_filter('wpl_property_show_controller_abstract/display/property', [wpl_rf_property::getInstance(), 'fetch_agent_info'], 9);
add_action('wpl_settings/save_setting', [wpl_rf_property::getInstance(), 'setting_changed'], 9, 3);
add_filter('wpl_activity_main_listing_gallery/tags/loop/str_html', [wpl_rf_property::getInstance(), 'openhouse_tag_html'], 9, 3);
