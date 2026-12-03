<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

_wpl_import('libraries.pagination');
_wpl_import('libraries.property');
_wpl_import('libraries.render');
_wpl_import('libraries.items');
_wpl_import('libraries.activities');
_wpl_import('libraries.settings');
_wpl_import('libraries.sort_options');

abstract class wpl_property_listing_controller_abstract extends wpl_controller
{
    public $tpl_path = 'views.frontend.property_listing.tmpl';
    public $tpl;
    public $wpl_properties;

    /**
     * @var wpl_property
     */
    public $model;
    public $kind;
    public $return_listings = false;
    public $message;
    public $method;
    public $settings;
    public $page_number;
    public $limit;
    public $start;
    public $orderby;
    public $order;
    public $property_css_class;
    public $property_css_class_switcher;
    public $property_listview;
    public $switcher_type;
    public $listing_columns;
    public $listing_picture_mouseover;
    public $wpl_listing_sort_type;
    public $listings_rss_enabled;
    public $print_results_page;
    public $wplpagination;
    public $pagination;
    public $wplcalccount;
    public $total_pages;
    public $wplraw;
    public $error_code;
    public $favorite_btn;
    public $map_activity;
    public $show_agent_name;
    public $show_office_name;
    public $label_agent_name;
    public $label_office_name;
    public $show_signature;
    public $affiliate_id;
    public $save_search_button;

    public $microdata;
    public $itemscope;
    public $itemprop_name;
    public $itemprop_value;
    public $itemprop_floorSize;
    public $itemprop_price;
    public $itemprop_url;
    public $itemprop_address;
    public $itemprop_description;
    public $itemprop_additionalProperty;
    public $itemprop_addressLocality;
    public $itemprop_numberOfRooms;
    public $itemtype_PropertyValue;
    public $itemtype_Apartment;
    public $itemtype_SingleFamilyResidence;
    public $itemtype_Place;
    public $itemtype_PostalAddress;
    public $itemtype_offer;
    public $itemtype_QuantitativeValue;

    public function display($instance = array())
    {
        // Check Access
        if(!wpl_users::check_access('propertylisting'))
        {
            // Import Message tpl
            if(wpl_users::is_administrator()) $this->message = sprintf(wpl_esc::return_html_t("You don't have access to this menu! %s KB article might be helpful."), '<a href="https://support.realtyna.com/index.php?/Default/Knowledgebase/Article/View/618/">'.wpl_esc::return_html_t('this').'</a>');
            else
            {
                $this->message = wpl_esc::return_html_t("You don't have access to see properties! Please login or register first.");
                $this->error_code = 401;
            }

            return parent::render($this->tpl_path, 'message', false, true);
        }

        $this->tpl = wpl_request::getVar('tpl', 'default');
        $this->method = wpl_request::getVar('wplmethod');

        // Global Settings
        $this->settings = wpl_settings::get_settings();

        // Listing Settings
        $this->page_number = wpl_request::getVar('wplpage', 1, '', true);
        $this->limit = wpl_request::getVar('limit', $this->settings['default_page_size']);
		$this->page_number = intval($this->page_number);
		$this->limit = intval($this->limit);
		if($this->limit <= 0) {
			$this->limit = 10;
		}
        $this->start = max(0, intval(wpl_request::getVar('start', ($this->page_number-1) * $this->limit, '', true)));
        $this->orderby = wpl_request::getVar('wplorderby', $this->settings['default_orderby'], '', true);
        $this->order = wpl_request::getVar('wplorder', $this->settings['default_order'], '', true);

        // Set Property CSS class
        $this->property_css_class = wpl_request::getVar('wplpcc');
        if(!$this->property_css_class) $this->property_css_class = wpl_request::getVar('wplpcc', 'grid_box', 'COOKIE');

        $this->property_css_class_switcher = wpl_request::getVar('wplpcc_switcher', '1');
        $this->property_listview = wpl_request::getVar('wplplv', '1'); #Show listview or not

        // only icon or icon+text
        $this->switcher_type = $this->settings['wpl_listing_switcher_type'] ?? 'icon';

        // listing Columns Count
        $listing_columns = wpl_global::get_setting('wpl_ui_customizer_property_listing_columns');
        $listing_columns_default = trim($listing_columns ?? "") ? $listing_columns : '3';
        $this->listing_columns = wpl_request::getVar('wplcolumns', $listing_columns_default);

        // Disable or Enable Mouseover effect
        $this->listing_picture_mouseover = $this->settings['wpl_listing_picture_mouseover'] ?? 1;

        // Sort Option Type
        $this->wpl_listing_sort_type = $this->settings['wpl_listing_sort_type'] ?? 'list';

        // RSS Feed Setting
        $this->listings_rss_enabled = $this->settings['listings_rss_enabled'] ?? 0;

        // Print Results Page
        $this->print_results_page = $this->settings['pdf_results_page_status'] ?? 0;

        // Save Search Button
        $this->save_search_button = $this->settings['ss_button_status'] ?? 1;

        // Is Map Activity Enabled or Not
        $this->map_activity = wpl_activity::get_activities('plisting_position1', 1, '', 'loadObject', 'googlemap');

        // Microdata
        $this->microdata = $this->settings['microdata'] ?? 0;
        $this->itemscope = ($this->microdata) ? 'itemscope' : '';

        $this->itemprop_name = ($this->microdata) ? 'itemprop="name"' : '';
        $this->itemprop_value = ($this->microdata) ? 'itemprop="value"' : '';
        $this->itemprop_floorSize = ($this->microdata) ? 'itemprop="floorSize"' : '';
        $this->itemprop_price = ($this->microdata) ? 'itemprop="price"' : '';
        $this->itemprop_url = ($this->microdata) ? 'itemprop="url"' : '';
        $this->itemprop_address = ($this->microdata) ? 'itemprop="address"' : '';
        $this->itemprop_description = ($this->microdata) ? 'itemprop="description"' : '';
        $this->itemprop_additionalProperty = ($this->microdata) ? 'itemprop="additionalProperty"' : '';
        $this->itemprop_addressLocality = ($this->microdata) ? 'itemprop="addressLocality"' : '';
        $this->itemprop_numberOfRooms = ($this->microdata) ? 'itemprop="numberOfRooms"' : '';

        $this->itemtype_PropertyValue = ($this->microdata) ? 'itemtype="http://schema.org/PropertyValue"' : '';
        $this->itemtype_Apartment = ($this->microdata) ? 'itemtype="http://schema.org/Apartment"' : '';
        $this->itemtype_SingleFamilyResidence = ($this->microdata) ? 'itemtype="http://schema.org/SingleFamilyResidence"' : '';
        $this->itemtype_Place = ($this->microdata) ? 'itemtype="http://schema.org/Place"' : '';
        $this->itemtype_PostalAddress = ($this->microdata) ? 'itemtype="http://schema.org/PostalAddress"' : '';
        $this->itemtype_offer = ($this->microdata) ? 'itemtype="http://schema.org/offer"' : '';
        $this->itemtype_QuantitativeValue = ($this->microdata) ? 'itemtype="http://schema.org/QuantitativeValue"' : '';

        // Agent and office name for mls compliance
        $this->show_agent_name = $this->settings['show_agent_name'] ?? 0;
        $this->show_office_name = $this->settings['show_listing_brokerage'] ?? 0;

        $this->label_agent_name = $this->settings['label_agent_name'] ?? "";
        $this->label_office_name = $this->settings['label_listing_brokerage'] ?? "";

        // Favorite btn show or hide
        $this->favorite_btn = $this->settings['wpl_ui_customizer_property_listing_favorite_btn'] ?? 1;

        // Realtyna Signature and Affiliate
        $this->show_signature = $this->settings['realtyna_signature'] ?? 1;
        $this->affiliate_id = ( trim($this->settings['realtyna_affiliate_id'] ?? '' ) ) ? $this->settings['realtyna_affiliate_id'] : 4;

        // Detect Kind
        $this->kind = wpl_request::getVar('kind', 0);
        if(!$this->kind) $this->kind = wpl_request::getVar('sf_select_kind', 0);

        if(!in_array($this->kind, wpl_flex::get_valid_kinds()))
        {
            // Import Message TPL
            $this->message = wpl_esc::return_html_t('Invalid Request!');
            return parent::render($this->tpl_path, 'message', false, true);
        }

        // Pagination Types
        $this->wplpagination = wpl_request::getVar('wplpagination', 'normal', '', true);
        wpl_request::setVar('wplpagination', $this->wplpagination);

        // Property Listing Model
        $this->model = new wpl_property;

        // Set page if start var passed
        $this->page_number = ($this->start/$this->limit)+1;
        wpl_request::setVar('wplpage', $this->page_number);

        $where = array('sf_select_confirmed'=>1, 'sf_select_finalized'=>1, 'sf_select_deleted'=>0, 'sf_select_expired'=>0, 'sf_select_kind'=>$this->kind);

        // Add search conditions to the where
        $vars = array_merge(wpl_request::get('POST'), wpl_request::get('GET'));
        $where = array_merge($vars, $where);

        // View Restrictions
        $current_user = wpl_users::get_wpl_user();

        $lrestrict = $current_user->maccess_lrestrict_plisting ?? '';
        $ptrestrict = $current_user->maccess_ptrestrict_plisting ?? '';

        if($lrestrict)
        {
            $rlistings = trim($current_user->maccess_listings_plisting ?? '', ',');
            $where['sf_restrict_listing'] = $rlistings;
        }

        if($ptrestrict)
        {
            $rproperty_types = trim($current_user->maccess_property_types_plisting ?? '', ',');
            $where['sf_restrict_property_type'] = $rproperty_types;
        }

		$where = apply_filters('wpl_property_listing_controller_abstract/where', $where, $instance, $this);

        // Start Search
        $this->model->start($this->start, $this->limit, $this->orderby, $this->order, $where, $this->kind);

        if($this->method == 'get_markers' and $this->model->isSourceRf()) {
			$this->model->getRfProperty()->setMarkerColumns();
		}
        // Past the result cap (AJAX page changes, markers and shortcode pages that the early SEF check doesn't see):
        // skip the search so no MLS API call is made
        $max_results = $this->return_listings ? 0 : wpl_pagination::max_listing_results();
        $out_of_range = ($max_results > 0 and $this->start >= $max_results);

        // Run the Search
        if($out_of_range) $properties = array();
        else
        {
            $this->model->query();
            do_action('wpl_property_listing_controller_abstract/before_search', $this);
            $properties = $this->model->search();
        }

        // Finish Search
        $this->wplcalccount = $out_of_range ? 0 : wpl_request::getVar('wplcalccount', 1, '', true); // 0 = don't run a count query either
        if($this->wplcalccount == 0)
        {
            $this->model->total = ($this->page_number -1) * $this->limit + count($properties);
            if(count($properties) == $this->limit) $this->model->total += 1;
        }

        wpl_session::set('wpl_calc_count', $this->wplcalccount);

        $this->model->finish($this->wplcalccount);

        // validation for page_number
        $this->total_pages = ceil($this->model->total / $this->limit);
        if($this->page_number <= 0 or ($this->page_number > $this->total_pages)) $this->model->start = 0;

        // Page past the last page of results (e.g. a listing shortcode on a page the early SEF check doesn't cover):
        // tell crawlers it doesn't exist, if headers can still be sent
        if(!$this->return_listings and ($out_of_range or ($this->wplcalccount and $this->page_number > 1 and $this->page_number > $this->total_pages)) and !headers_sent())
        {
            status_header(404);
            header('X-Robots-Tag: noindex, nofollow', true);
        }

        // Update WPL Session
        if(!$this->return_listings)
        {
            // Save Search in SESSION
            wpl_session::set('wpl_listing_criteria_' . $this->kind, $this->model->where);
            wpl_session::set('wpl_listing_orderby_' . $this->kind, $this->orderby);
            wpl_session::set('wpl_listing_order_' . $this->kind, $this->order);
            wpl_session::set('wpl_listing_total_' . $this->kind, $this->model->total);

            // Search URL
            $search_url = wpl_global::remove_qs_var('wpl_format', wpl_global::get_full_url());
            wpl_session::set('wpl_last_search_url_' . $this->kind, $search_url);

            // Market Reports Addon
            if(wpl_global::check_addon('market_reports'))
            {
                // Include Library
                _wpl_import('libraries.addon_market_reports');

                // Log the Search
                $mr = new wpl_addon_market_reports();
                $mr->search($where);
            }
        }

        // We have to disable the cache if some of the units changed by unit switcher feature or something else
        $force = false;
        $cookies = wpl_request::get('COOKIE');
        if(isset($cookies['wpl_unit1']) or isset($cookies['wpl_unit2']) or isset($cookies['wpl_unit3']) or isset($cookies['wpl_unit4'])) $force = true;

        $wpl_properties = array();
        $wpl_property_ids = array();


		$properties = apply_filters('wpl_property_listing_controller_abstract/before_render', $properties, $this);

        foreach($properties as $property)
        {

            if($this->wplraw and $this->method == 'get_markers') {
                if($this->model->isSourceRf()) {
                    $wpl_properties[$property->id] = (array) $property;
                } else {
                    $wpl_property_ids[] = $property->id;
                }

            }
            else
            {
                $wpl_properties[$property->id] = $this->model->full_render($property->id, $this->model->listing_fields, $property, array(), $force);

				if(empty($wpl_properties[$property->id]) && wpl_global::zap_search_enabled()) {
					wpl_db::insert('wpl_zap_listings_changes', ['pid' => $property->id, 'status' => 'delete']);
					unset($wpl_properties[$property->id]);
					continue;
				}

                // Add Include In Listings Stat
                wpl_property::add_property_stats_item($property->id, 'inc_in_listings_numb');

            }
        }

        if($this->wplraw and $this->method == 'get_markers' && !$this->model->isSourceRf())
        {
			$raw_properties = wpl_db::select("SELECT id, kind, listing, property_type, price, price_unit, googlemap_lt, googlemap_ln FROM `#__wpl_properties` WHERE `id` IN (" . implode(',', $wpl_property_ids) . ")", 'loadAssocList');

            foreach($raw_properties as $raw_property) $wpl_properties[$raw_property['id']] = ['raw' => $raw_property];
        }

        // Define Current Index
        $wpl_properties['current'] = array();

        // Apply Filters (This filter must place after all process)
        @extract(wpl_filters::apply('property_listing_after_render', array('wpl_properties'=>$wpl_properties)));

        // Don't link pages past the 10,000-result cap (they return 404); the total shown is still the full count
        $this->pagination = wpl_pagination::get_pagination($this->model->total, $this->limit, true, $this->wplraw, wpl_pagination::max_listing_results());
        $this->wpl_properties = $wpl_properties;

        if($this->wplraw and $this->method == 'get_markers')
        {
            if($this->model->isSourceRf()) {
				$markers = ['markers' => wpl_rf_property::render_markers($wpl_properties), 'total' => $this->model->total];
				$this->response($markers);
            }

            $markers = array('markers'=>$this->model->render_markers($wpl_properties, true), 'total'=>$this->model->total);
            $this->response($markers);
        }
        elseif($this->wplraw and $this->method == 'get_listings')
        {
            if($this->return_listings) return $wpl_properties;
            else
            {
                $this->response($wpl_properties ?? '');
            }
        }

        // Import TPL
        $this->tpl = wpl_flex::get_kind_tpl($this->tpl_path, $this->tpl, $this->kind);
        return parent::render($this->tpl_path, $this->tpl, false, true);
    }
}