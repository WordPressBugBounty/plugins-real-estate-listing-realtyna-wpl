<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

/**
 * Translatable names of WPL default fields (wpl_dbst) and categories (wpl_dbcat), WPL core and add-ons.
 *
 * These names live in the database (inserted by the .sql migrations) and are printed through
 * wpl_esc::html_t($field->name), so gettext extractors (Poedit, wp i18n make-pot) cannot see them.
 * This file is never included; it only exists so the names are extracted into the POT/PO files.
 * Keep it in sync when a migration adds or renames a field or category.
 */
return;

__('About', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.3.0.sql
__('Addon Calendar', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/calendar/queries.sql
__('Add On Video', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Addon Video', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Address Location', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Address Map', 'real-estate-listing-realtyna-wpl'); // category - assets/migrations/basic/1.0.0.sql
__('Age', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Agent Name', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/mls/upgrades/3.4.5.sql
__('Age of Listing', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Age Of Listing', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Airport', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Alias / Permalink', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.2.0.sql
__('Appliances', 'real-estate-listing-realtyna-wpl'); // category, field - assets/migrations/basic/1.0.0.sql
__('Attachments', 'real-estate-listing-realtyna-wpl'); // category, field - assets/migrations/basic/1.0.0.sql
__('Balcony', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Basement', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Basic Details', 'real-estate-listing-realtyna-wpl'); // category - assets/migrations/basic/1.0.0.sql
__('Basic Info', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Bathrooms', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Beach', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Bedrooms', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Birthday', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Booking', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/booking/queries.sql
__('Building Name', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Built-up Area', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Built Up Area', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Built Year', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Bus Station', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Calendar Addon', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/calendar/queries.sql
__('Cancellation Policy', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Category', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.4.0.sql
__('CC', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('CD Player', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Cinema', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Cleaning Service', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Coffee Shop', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Comment', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Comments', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Company Address', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Company Data', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.3.0.sql
__('Company Logo', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Company Name', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Complex Addon', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/2.5.0.sql
__('Complex Description', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Complex Page Title', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Complex Title', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Construnction Stage', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Contact', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Contact Info', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Contact information', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.3.0.sql
__('Contacts', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.0.0.sql
__('Cooling System', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Date', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Date Added', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Days On Market', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/PRO/migrations/4.11.0.sql
__('Description', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/neighborhoods/queries.sql
__('Description Meta Data', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Details', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Dishes', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Dishwasher', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Edit Date', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Elevator', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Email', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Enabled', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('End Time', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Energy Tag Value', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Events', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.0.0.sql
__('Extra 1', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Extra 2', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Extra 3', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Extra 4', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Extra 5', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Fax', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Featured', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Features', 'real-estate-listing-realtyna-wpl'); // category, field - assets/migrations/basic/1.0.0.sql
__('Fence', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Filter Properties', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/neighborhoods/migrations/2.5.0.sql
__('Finalize Date', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Fireplace', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('First Name', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Floor Number', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Foreclosure', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Franchise Share', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/queries.sql
__('Furnished', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Gallery', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Garden', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Gender', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.3.0.sql
__('Google Map', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Group', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Gymnasium', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Hair Dryer', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Half Bathrooms', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Heating System', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('High Ceiling', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Hospital', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Hot Offer', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Hot Tub', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('House Rules', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('ID', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Image Gallery', 'real-estate-listing-realtyna-wpl'); // category - assets/migrations/basic/1.0.0.sql
__('Importer Addon', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/importer/migrations/1.0.0.sql
__('Internet', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Iron', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Jacuzzi', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Kitchen', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Last Login Date', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Last Name', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Last Update', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Last Visit Date', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Latitude', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('List Date', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.4.0.sql
__('Listing ID', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Listing Setting', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Listings Viewed', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Listing Type', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Location', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Location Text', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.2.0.sql
__('Logins', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Longitude', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Lot Area', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Main Email', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Main View', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Map', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Marital Status', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Max Adults', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Max Children', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Membership', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/membership/queries.sql
__('Message', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Meta Description', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Meta Keywords', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Microwave', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('MLS Addon', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/MLS/migrations/1.1.0.sql
__('MLS Agent ID', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/mls_agents/queries.sql
__('MLS Field', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/neighborhoods/migrations/2.5.0.sql
__('MLS On The Fly™', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/neighborhoods/migrations/2.5.0.sql
__('MLS Value', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/neighborhoods/migrations/2.5.0.sql
__('Mobile', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Modification Timestamp', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Name', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Name and Location', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Neighborhood', 'real-estate-listing-realtyna-wpl'); // category, field - assets/migrations/basic/1.0.0.sql
__('Neighborhoods Addon', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/neighborhoods/upgrades/1.5.0.sql
__('Neighborhood Title', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/neighborhoods/queries.sql
__('Office Email', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Office Id', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Office Logo', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Office Name', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/mls/upgrades/3.4.5.sql
__('Office Phone', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Open House', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Open House Dates', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Open Houses Dates', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/PRO/migrations/1.3.9.sql
__('Order', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Oven', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Page Title', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/neighborhoods/queries.sql
__('Parent', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Park', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Parking', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Patio', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Personal Data', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/2.3.0.sql
__('Pet Policy', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Pet Policy Name', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Pet Policy Term', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Pets', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Phone', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Phone and Email', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Place', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Postal Code', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Price', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Price Type', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Priority', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Profile Picture', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Property Description', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Property Page Title', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Property Title', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.4.5.sql
__('Property Type', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Rating', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Record ID', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/crm_integration/migrations/1.0.0.sql
__('Ref ID', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Refrigerator', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Reminders', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.0.0.sql
__('Request Details', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Requests', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.0.0.sql
__('Request Type', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Roof Deck', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Rooms', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Rooms and Sizes', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Rooms And Sizes', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Satelite', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Satellite', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Saved Searches', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Secondary Email', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Second View', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Security', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Security Deposit', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Setup a Reminder', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Sex', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Share Options', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/queries.sql
__('Shopping Center', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Show Address?', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.5.0.sql
__('Show Marker/Pin?', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/2.6.0.sql
__('Smoking', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/booking/queries.sql
__('Specialties', 'real-estate-listing-realtyna-wpl'); // category - assets/migrations/basic/1.0.0.sql
__('Square Footage', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Start Time', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Status', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Steam', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Storage', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Stove', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Street', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Street Number', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Street Suffix', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/3.3.0.sql
__('Subject', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Suggestion Search', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/APS/queries.sql
__('Swimming Pool', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('System Appliances', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/importer/queries.sql
__('System Features', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/importer/queries.sql
__('System Neighborhoods', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/importer/queries.sql
__('System Users', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/importer/queries.sql
__('Tel', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Telephone', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Text Search', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Third View', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Ticket ID', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Ticket Posts', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.5.0.sql
__('Tickets', 'real-estate-listing-realtyna-wpl'); // category - _ADDONS/CRM/migrations/1.5.0.sql
__('Time', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Title', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('Towels', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/complex/migrations/1.0.0.sql
__('Train Station', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('TV', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Type', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.0.0.sql
__('User', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/RESO/migrations/1.0.0.sql
__('Username', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/CRM/migrations/1.5.0.sql
__('Video', 'real-estate-listing-realtyna-wpl'); // category - assets/migrations/basic/1.0.0.sql
__('View', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Washing Machine', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Website', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Year Built', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/1.0.0.sql
__('Zillow Home Value Widget', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/zillow/upgrades/1.5.0.sql
__('Zillow Rental Value Widget', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/zillow/upgrades/1.5.0.sql
__('Zillow Screen Name', 'real-estate-listing-realtyna-wpl'); // field - _ADDONS/franchise/wp-content/plugins/real-estate-listing-realtyna-wpl/libraries/addon_franchise/assets/addons/zillow/queries.sql
__('Zipcode', 'real-estate-listing-realtyna-wpl'); // field - assets/migrations/basic/3.5.1.sql
