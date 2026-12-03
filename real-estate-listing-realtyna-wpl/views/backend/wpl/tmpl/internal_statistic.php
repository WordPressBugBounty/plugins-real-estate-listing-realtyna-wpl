<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

?>
<div class="side-6 side-statistic1">
    <div class="panel-wp">
        <h3><?php wpl_esc::html_t('Properties by listing types'); ?></h3>
        <div class="panel-body">
        	<?php

                $properties = wpl_property::get_stats('listing');
				
				$data = array();
                $total = 0;
				foreach($properties as $property)
				{
					$listing = wpl_global::get_listings($property['listing']);
					if(is_object($listing))
                    {
                        $data[wpl_esc::return_html_t($listing->name)] = $property['count'];
                        $total += $property['count'];
                    }
				}
				
				$params = array(
					'chart_background'=>'#fafafa',
					'chart_width'=>'100%',
					'chart_height'=>'250px',
					'show_value'=>1,
					'data'=>$data
				);
				
				if(count($data))
                {
                    wpl_esc::e('<div class="wpl-total-properties">'.sprintf(wpl_esc::return_html_t('Total Properties: %s'), $total).'</div>');
                    wpl_global::import_activity('charts:bar', '', $params);
                }
				else wpl_esc::html_t('No data!');
			?>
        </div>
    </div>
</div>
<div class="side-6 side-statistic2">
    <div class="panel-wp">
        <h3><?php wpl_esc::html_t('Properties by property types'); ?></h3>
        <div class="panel-body">
        	<?php
                $properties = wpl_property::get_stats('property_type');
				
				$data = array();
                $total = 0;
				foreach($properties as $property)
				{
					$property_type = wpl_global::get_property_types($property['property_type']);
					if(is_object($property_type))
                    {
                        $data[wpl_esc::return_html_t($property_type->name)] = $property['count'];
                        $total += $property['count'];
                    }
				}
				
				$params = array(
					'chart_background'=>'#fafafa',
					'chart_width'=>'100%',
					'chart_height'=>'250px',
					'show_value'=>1,
					'data'=>$data
				);
				
				if(count($data))
                {
                    wpl_esc::e('<div class="wpl-total-properties">'.sprintf(wpl_esc::return_html_t('Total Properties: %s'), $total).'</div>');
                    wpl_global::import_activity('charts:bar', '', $params);
                }
				else wpl_esc::html_t('No data!');
			?>
        </div>
    </div>
</div>