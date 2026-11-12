<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

if($show == 'advanced_locationtextsearch' and !$done_this)
{
	/** add scripts and style sheet **/
	wp_enqueue_script('jquery-ui-autocomplete');
		
	/** current value **/
	$current_value = stripslashes(wpl_request::getVar('sf_advancedlocationtextsearch', ''));
	$current_column_value = stripslashes(wpl_request::getVar('sf_advancedlocationcolumn', ''));

	/** element id **/
	$element_id = 'sf'.$widget_id.'_advancedlocationtextsearch';
	$element_column_id = 'sf'.$widget_id.'_advancedlocationcolumn';
	
	$html .= '<div style="position: relative" class="wpl_search_widget_location_level_container" id="wpl'.$widget_id.'_search_widget_location_level_container_advanced_location_text">';
	$html .= '<input class="wpl_search_widget_location_textsearch" value="'.esc_attr($current_value).'" name="'.$element_id.'" id="'.$element_id.'" placeholder="'.wpl_esc::return_attr_t($placeholder).'" />';
	$html .= '<input type="hidden" value="'.esc_attr($current_column_value).'" name="'.$element_column_id.'" id="'.$element_column_id.'" />';

	$suggest_fields = wpl_property::get_suggestion_fields($this->kind);
	if(empty($suggest_fields)) {
		$suggest_fields = [];
	} else {
		$suggest_fields = [implode(',', array_keys($suggest_fields))];
	}
	$suggest_fields = json_encode($suggest_fields);

	/**
	 * Characters the visitor must type before suggestions are fetched.
	 *
	 * Each request behind this box asks the suggestion query once per field, and
	 * on an MLS On The Fly site every one of those is an HTTP call to RealtyFeed.
	 * A one or two character term matches almost every listing, so it is both the
	 * most expensive lookup and the least useful one -- three is where the answer
	 * starts to be worth what it costs.
	 *
	 * @param int $min_length
	 * @param int $kind
	 */
	$min_length = (int) apply_filters('wpl_search_widget/autocomplete_min_length', 3, $this->kind);
	$min_length = max(1, $min_length);
	wpl_html::set_footer('<script type="text/javascript">
    var ajaxRequest'.$widget_id.' = null;
	var autocomplete_cache'.$widget_id.' = {};
	(function($){$(function()
    {    
		$.widget( "custom.wpl_catcomplete", $.ui.autocomplete,
		{
			create: function()
			{
				this._super();
				this.widget().menu("option", "items", "> :not(.ui-autocomplete-category)");
			},
			_renderMenu: function(ul, items)
			{
				var that = this, currentCategory = "";
				$.each(items, function(index, item)
				{
				    var li;
				    if(item.title !== currentCategory)
					{
						ul.append( "<li class=\'ui-autocomplete-category\' aria-label=\'" + item.title + "\'>" + item.title + "</li>" );
						currentCategory = item.title;
                    }
                    
                    li = that._renderItemData(ul, item);
                    if(item.title)
                    {
                       li.attr( "aria-label", item.title + " : " + item.value );
                    }
				});
			 }
		});
		let timeout_handler;
		$("#'.$element_id.'").wpl_catcomplete(
		{
			search: function(){},
			open: function(){$(this).removeClass("ui-corner-all").addClass("ui-corner-top");},
			close: function(){$(this).removeClass("ui-corner-top").addClass("ui-corner-all");},
			select: function(event, ui) 
			{
				wplj("#'.$element_id.'").val(ui.item.value);
				wplj("#'.$element_column_id.'").val(ui.item.column);
				wpl_do_search_'.$widget_id.'(true);
			},
			source: function (request, response) {
				if(timeout_handler) {
					clearTimeout(timeout_handler);
				}
				timeout_handler = setTimeout(() => send_request(request, response), 500);
			},
			width: 260,
			matchContains: true,
			minLength: '.$min_length.',
			delay: 100
			});
		});
		
		function send_request(request, response) {
			
				var term = request.term.toUpperCase(), items = [];
				for (var key in autocomplete_cache'.$widget_id.') {
					if (key === term) {
						response(autocomplete_cache'.$widget_id.'[key]);
						return;
					}
				}

				if (ajaxRequest'.$widget_id.') {
					for (const ajaxRequestItem of ajaxRequest'.$widget_id.') {
						ajaxRequestItem.abort();
					}
					ajaxRequest'.$widget_id.' = [];
				} else {
					ajaxRequest'.$widget_id.' = [];
				}
				$(".advanced_suggestion_loading").show();
				const fields = JSON.parse("' . addslashes($suggest_fields) . '");
				const totalItems = {};
				if (fields) {
					for (const fieldIndex in fields) {
						const field = fields[fieldIndex];
						ajaxRequest'.$widget_id.'.push($.ajax({
							type: "GET",
							url: "' . wpl_global::get_wp_site_url() . '?wpl_format=f:property_listing:ajax&wpl_function=advanced_locationtextsearch_autocomplete&field=" + field + "&kind=' . $this->kind . '&term=" + request.term,
							contentType: "application/json; charset=utf-8",
							success: function (msg) {
								let wplContinue = false;
								for (const ajaxRequestItem of ajaxRequest'.$widget_id.') {
									if(ajaxRequestItem.status === undefined) {
										wplContinue = true;
										break;
									}
								}
								totalItems[fieldIndex] = $.parseJSON(msg); 
								const mergedItems = [...(totalItems[0] ?? []), ...(totalItems[1] ?? []), ...(totalItems[2] ?? [])];
								if (!wplContinue) {
									ajaxRequest'.$widget_id.' = [];
									$(".advanced_suggestion_loading").hide();
									autocomplete_cache'.$widget_id.'[request.term.toUpperCase()] = mergedItems;
								}
								response(mergedItems);
							}
						}));
						for (const ajaxRequestItem of ajaxRequest'.$widget_id.') {
							console.log("ajaxRequestItem", ajaxRequestItem.status);
						}
					}
				}
		}
	})(jQuery);
	</script>');

	$html .= '<span style="display: none; position: absolute; right: 5px;" class="advanced_suggestion_loading"><img src="' . wpl_global::get_wpl_asset_url('img/ajax-loader3.gif') . '" /></span>';
	$html .= '</div>';
	$done_this = true;
}