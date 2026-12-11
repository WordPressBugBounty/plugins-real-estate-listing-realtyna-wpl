<?php

$q = " `rendered`=''";
if(wpl_global::check_multilingual_status()) $q = wpl_settings::get_multilingual_query(array('rendered'));

wpl_db::q("UPDATE `#__wpl_properties` SET ".$q, 'UPDATE');
