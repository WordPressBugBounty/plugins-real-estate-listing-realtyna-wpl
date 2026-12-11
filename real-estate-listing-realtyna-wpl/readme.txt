=== Realtyna Organic IDX plugin + WPL Real Estate ===
Contributors: realtyna
Donate link: https://realtyna.com/
Tags: RESO Web API, IDX, MLS, Real Estate, Realty
Requires at least: 6.2
Tested up to: 7.0
Stable tag: 5.6.2
Requires PHP: 7.4
Version: 5.6.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/license-list.html#GPLv2

Your comprehensive solution for creating dynamic and feature-rich real estate websites on WordPress. Designed to cater to the diverse needs of real estate professionals, WPL offers unparalleled flexibility and scalability, empowering you to manage property listings, integrate MLS data, and enhance user engagement seamlessly.

== Key Features ==
*   Flexible Property Listings: Effortlessly add, modify, and showcase property listings with customizable fields tailored to your specific requirements.
*   Advanced Search Functionality: Provide users with intuitive search options, enabling them to filter properties based on various criteria for a personalized browsing experience.
*   MLS Integration with MLS On The Fly™: Stay ahead with MLS On The Fly™, Realtyna’s latest technology that revolutionizes MLS integration. Starting April 1, 2025, WPL Basic is fully compatible with MLS On The Fly™, allowing you to display real-time MLS listings directly on your website without the need for extensive data storage. This integration offers lightning-fast performance, reduces hosting burdens, and ensures your listings are always up-to-date.
Supported MLS Providers: [https://realtyna.com/mls-providers](https://realtyna.com/mls-providers)
MLS On The Fly: [https://realtyna.com/mls-on-the-fly](https://realtyna.com/mls-on-the-fly)
Docs: [https://docs.realtyfeed.com](https://docs.realtyfeed.com)
*   Scalable Add-ons: Enhance your website’s functionality with a range of add-ons, including demographic packages, Listhub integration, and native mobile apps, ensuring your platform evolves alongside your business needs.
*   Theme Compatibility: WPL seamlessly integrates with various themes, offering both native and compatible options to maintain your site’s aesthetic appeal while delivering robust functionality.

== Why Choose Realtyna WPL Real Estate? ==
By integrating WPL with MLS On The Fly™, you position your website at the forefront of real estate technology. Experience reduced hosting costs, faster load times, and real-time data synchronization, providing your clients with an unparalleled property search experience.
Elevate your real estate website with the Realtyna WPL Real Estate plugin and harness the power of MLS On The Fly™ for a streamlined, efficient, and cutting-edge property listing platform.


= How can I ask about custom developments? =

Feel free to contact us: [https://support.realtyna.com/index.php?/Default/Tickets/Submit](https://support.realtyna.com/index.php?/Default/Tickets/Submit)

= How can I report issues? =

Submit a support ticket on Realtyna ticketing system: [https://support.realtyna.com/index.php?/Default/Tickets/Submit](https://support.realtyna.com/index.php?/Default/Tickets/Submit)

== Screenshots ==

1. Add/Edit listing
2. Property Data Structure
3. Agent Profile
4. List view
5. Map view
6. Property Details
7. Agent listing

== Changelog ==
= 5.6.2 =
- Security: Fixed a stored XSS in the listing description. A user who could add listings (for example through the public registration and the Default membership) could save script or shortcodes in the description, and edits to an already confirmed listing went live straight away. Descriptions and other textarea fields written by users without the unfiltered_html capability are now cleaned when saved and when shown, and their shortcodes are not run
- Security: Fixed reflected XSS in the search widget: price, area, number, select, property type, user type, calendar and location values from the URL are now cast or escaped
- Security: Text, number, email and location field values are escaped when listings and profiles are shown, and the cached listing renders are rebuilt after updating
- Security: Escaped gallery image descriptions, map info windows, room sizes, pagination links and the Open Graph URL
- Security: Values submitted through the contact agent, contact profile, send to friend, request a visit and price request forms are escaped in notification emails
- Security: Elementor, Divi and WPBakery widget settings can no longer break out of the WPL shortcode
- Security: The I/O API's print_r and XML output formats escape listing data
- Security: Fixed a reflected XSS in the listing page map script. The current page URL was printed into a JavaScript string with an escaper that keeps single quotes, so a crafted link with a quote in its path could run script in the visitor's browser. Page URLs printed into scripts are now JavaScript-escaped everywhere (wpl_esc::current_url() and the new wpl_esc::js_url())
- Security: Logged-in pages now send a WPL nonce with every same-origin AJAX request (X-WPL-Nonce header) and file upload, and wpl_controller::assert_backend_nonce() lets controllers reject cross-site requests (CSRF); the add-on admin controllers use it
- Security: Bound the remaining request values that reached SQL: the wpllang parameter, setting names, the flex field default value, the params activity table name (now WPL tables only, administrators only) and the X-Real-IP header
- Security: Media and room actions now use the listing's own kind, so they can no longer change the items of the user with the same ID; non-admins can only edit the fields the wizard shows them
- Security: The listing render endpoint checks listing access and only shows active listings, the profile contact form only mails publicly shown users, and user searches ignore permission and CRM columns
- Security: wpl_format no longer accepts paths that could include other PHP files under views/activities
- Security: The I/O API rejects empty keys and compares keys in constant time
- Security: The benchmarker escapes the page URL and can no longer be run by requesting its file directly
- Fixed: Featured and hot listing limits were skipped when the flag was sent as a non-integer value
- Fixed: The map info window logged a database error when asked for a listing that doesn't exist
- Improved: PDF and print flyer pages send "X-Robots-Tag: noindex" so they stay out of search results

= 5.6.1 =
- Security: Fixed an arbitrary file deletion (CVE-2026-125852). Deleting a gallery image, attachment or video, and purging a listing, used the listing ID from the request in the file path, so a user who could edit one listing could pass an ID such as "5/../../" and delete files or folders outside it. Only a numeric listing ID is used now, and media deletion always uses the listing's own folder
- Fixed: Location autocomplete, the map search box and nearby places switch to the legacy Google widgets automatically when "Places API (New)" isn't enabled on the API key, instead of showing no suggestions or results

= 5.6.0 =
- Security: Deleting a gallery image, attachment or video accepted a file name containing "../", so a user who could edit one listing could delete files outside its folder; only a bare file name is accepted now. The listing type icon delete is constrained the same way
- Security: An external gallery image link could carry a quote and inject script into the property page head through the og:image and twitter:image tags (stored XSS); the tags are now escaped and links are cleaned when saved
- Security: A video embed code was printed on the property page as entered, so a self-registered user could store script on their own listing (stored XSS); embed codes are now limited to iframe/video markup for users without the unfiltered_html capability, and cleaned on output as well. Extend the allowed markup with the wpl_items/sanitize_embed/allowed_html filter
- Security: Saving a video embed with an existing item ID could overwrite any media item of any listing; the item must now be an embed of the listing being edited
- Security: The generic listing item save no longer creates gallery, video or attachment items, which skipped the checks of their own handlers
- Security: Escaped URL fields, the map info window, the print view, the PDF gallery and the nearby places info window
- Fixed: Google removed the Drawing library from the Maps JavaScript API; WPL now ships its own replacement, so draw-on-map search keeps working without pinning an old API version
- Fixed: Nearby places on the property page used PlacesService.search, which no longer exists in the Maps API
- Fixed: Marker clusters used the deprecated google.maps.event.addDomListener
- Fixed: Dropping a file on the listing wizard uploaded it to the gallery, attachments and videos at once; each uploader now only takes files dropped on its own section
- Fixed: Videos showed a black player in the listing wizard and on the property page; they now show the thumbnail or the first frame
- Fixed: State names no longer replace words inside a street or city name, for example "Mt House" becoming "Montana House"
- Fixed: Similar Listings no longer filters on an empty property type or a zero price
- Fixed: MLS On The Fly(tm): property type 0 or -1 is no longer sent to the API as a condition
- Added: Location autocomplete, the map search box and nearby places use the Places API (New) widgets when available. They need "Places API (New)" enabled on the Google API key; add_filter('wpl_googlemaps_legacy_places', '__return_true') keeps the legacy widgets
- Added: MLS On The Fly(tm): search listings by open house date with sf_openhouse=today, tomorrow, 7days, or range with sf_openhouse_start and sf_openhouse_end (YYYY-MM-DD)
- Added: MLS On The Fly(tm): a street address search also matches the listing when the MLS writes the street direction, street type or state differently
- Added: MLS On The Fly(tm): the dashboard statistics count the Realty Feed listings by listing type and property type
- Added: A filter to override how Request a Visit is sent (wpl_functions_controller/request_a_visit_submit/send)
- Improved: Listing pages past the 10,000th result, or with a page size larger than the configured ones, return a 404 before any search runs, so crawlers can't trigger MLS API calls for them. Change the cap with the wpl_service_sef/listing_pagination/max_results filter
- Improved: Paginated and filtered listing pages get their own canonical URL instead of the SEO plugin pointing all of them to the first page; members pages no longer get the WPL main page as canonical
- Improved: MLS On The Fly(tm): the Open House tag is only fetched for listing cards whose Open House ribbon is enabled, and open house requests are cached more effectively
- Improved: Default field and category names, and the property page detail-box titles, are translatable in every language; Spanish translations updated

= 5.5.0 =
- Security: Watch Changes no longer creates or logs in accounts for guests; watching a listing now requires a logged-in user
- Security: Listing owner checks no longer match guests against unowned listings (user ID 0)
- Fixed: Property details no longer come back empty when a listing has no row in the secondary properties table
- Fixed: Sitemap entries without a finalize date no longer output an empty last-modified value
- Fixed: Listings owned by a user with an ID above 32767 were silently saved under user 32767; the user_id column of the properties table was a SMALLINT and is now an INT
- Fixed: The REST API saved state, city and zip code names straight into their location ID columns; they are now resolved to location IDs and the names are stored alongside them
- Fixed: Yes/No fields holding a text value such as "Yes", "True" or "No" were displayed incorrectly; text values are now recognised and anything else is shown as-is
- Fixed: PHP errors on Realty Feed listings missing coordinates, an ID or a price, and when an RF listing had no saved local copy
- Fixed: Agents given the Property Wizard or Profile Wizard access in the User Manager, and users with a custom WordPress role, could open the wizard but every save, upload and finalize was refused; the wizard now checks the same WPL access as the page
- Fixed: The listing wizard reports failed uploads, saves and finalize attempts instead of leaving a spinner running, a field disabled or a false "finalized" message; a new listing's price box starts empty instead of 0.00, and location and meta fields save again
- Improved: No duplicate canonical tag on WPL pages when an SEO plugin (Yoast, AIOSEO, Rank Math, SEOPress, The SEO Framework) is active
- Improved: Search autocomplete starts after 3 characters; change it with the wpl_search_widget/autocomplete_min_length filter
- Improved: Listing and profile paging parameters are validated
- Improved: Divi modules handle an unset Kind and modules saved with the kind name instead of its ID
- Improved: The WPL dashboard explains when a user has access to no sections instead of showing an empty page
- Improved: The Google Maps activity no longer shows the camera control
- Improved: The refresh action button and user expiry dates in the admin are now styled to match the rest of the interface
- Improved: PHP 8.2 compatibility fixes

= 5.4.2 =
- Security: The search widget location AJAX endpoint reflected the widget id, location level and current location id from the request straight into its HTML, allowing a crafted link to run script in a visitor's session (reflected XSS); these values are now constrained to integers
- Security: The listing editor's location endpoint reflected the location level and field id the same way, and is now constrained as well
- Security: AJAX responses now escape HTML characters when encoding JSON, so no response can carry live markup even when served with the default content type
- Fixed: Property links returned a 404 when the WPL main page was not a standard WordPress page, a page builder template for example; the rewrite rules now address such a page by its ID instead of its slug. Re-save Settings > Permalinks once after updating for this to take effect
- Fixed: When no WPL main page is configured, WPL no longer registers an empty rewrite rule that can never match a request
- Fixed: A failed database migration no longer marks WPL as upgraded, so the migration files that did not run yet are picked up on the next request instead of being skipped for good and leaving the database half migrated
- Fixed: The migration pointer is only seeded on the first upgrade, so a retry resumes where it stopped instead of replaying every migration from the start
- Fixed: The dashboard statistics charts counted MLS On The Fly(tm) results as stored properties; they now count only properties held by WPL, the MLS add-on and the Importer add-on
- Fixed: The parameters dialog appended new rows below the Save button, and adding or removing a row affected every parameters dialog open on the page; rows now stay above the button and each dialog is handled on its own
- Fixed: The recipient "Add" buttons on the notification advanced tab were written as self-closing anchors and are now valid markup
- Added: Realtyna brand style layer for the WPL admin screens. It is additive and restyles only - no markup, class name or behavior changes - and the public side is untouched. It can be switched off with add_filter('wpl/brand_style/enabled', '__return_false')
- Added: Pressing Enter in the listing manager search panel now runs the search
- Added: Filtering the data structure with no matching field now shows a "No fields found" message with a Clear filter button instead of a bare table head
- Improved: The filter fields on the activity manager, notification and user manager screens carry a search icon
- Improved: The search widget dropdowns in the block editor are marked as WPL dropdowns, so another plugin's Chosen stylesheet can no longer restyle them
- Improved: The migration log that was written to the uploads folder on every upgrade has been removed
- Improved: Minimum supported WordPress version is now 6.2

= 5.4.1 =
- Security: The permission check behind the agent-level admin endpoints did not enforce the role it named, leaving those endpoints open to any visitor
- Security: The inline field editors on the listing and user wizards accepted any database table and column from the request, and are now limited to the fields those forms render
- Security: Listing images, attachments, videos, rooms and inline fields can now only be changed by users who have access to that listing
- Security: Reassigning, cloning and setting additional agents on a listing now check access to that specific listing
- Security: WPL admin pages are registered with WordPress capabilities instead of role names, so the pages meant for administrators are limited to them
- Security: The listing manager sort and paging parameters are now bound before they reach the query
- Security: Uploads are restricted to an allowlist of media types, replacing a blocklist that missed several executable extensions
- Security: Uploaded file names are sanitised, so a crafted name can no longer be written outside the item folder
- Security: Membership renewal, expiry and agent reassignment are restricted to administrators
- Security: The access level lookup is now a bound query
- Security: PRO Add-on: the public agents and users REST endpoints bind their filter parameters, which were previously placed into the query as given
- Security: PRO Add-on: the multi-agents REST endpoint no longer accepts a listing id from the query string in place of the one in the route
- Security: PRO Add-on: the Zapier trigger endpoints escape their filter parameters
- Security: PRO Add-on: payment endpoints confirm a transaction belongs to the current user, and a transaction can no longer be raised against another user's account
- Security: PRO Add-on: the Stripe webhook and password reset queries are bound
- Fixed: The map was missing for some visitors, most often on Android, because the crawler check compared the visitor's browser against search engine names such as "Google" instead of the crawler user agents themselves
- Improved: Upload fields fall back to the image and video defaults when their configured extension list is empty or unusable

= 5.4.0 =
- Security: Restricted the IDX AJAX endpoints to administrators and limited dispatch to a known list of functions
- Security: Required the site's IDX token before the IDX REST API import and update routes run
- Security: Listing images downloaded during an IDX import are now stored under an extension derived from the verified image content
- Security: Added nonce verification to the Organic IDX wizard AJAX endpoints to block cross-site request forgery
- Security: Restricted the IDX payment status check to administrators
- Security: Escaped the min/max number search field, which reflected a URL parameter into the page unescaped
- Security: IDX listing images are now downloaded through wp_safe_remote_get so a crafted URL cannot reach the local network
- Security: Removed the benchmarker self-update, which downloaded and executed PHP from a remote server
- Security: The reCAPTCHA site key is no longer passed through a translation function
- Security: Public profile visibility now honors the configured access level for administrators
- Security: Escaped output across admin screens, search widgets, map scripts and listing templates
- Fixed: MySQL 8 compatibility for membership expiry, listing expiry notices and custom date fields, which failed with "Incorrect DATETIME value" on strict servers
- Fixed: Map clusters never split into individual markers however far you zoomed in
- Fixed: Stale cluster icons left behind after the map reloaded, showing the same listings twice
- Fixed: Google Maps drawing library is only requested when the APS addon needs it, and pinned to a version that still provides it, resolving the DrawingManager console error
- Fixed: Location text search ignored single character numeric terms such as street numbers
- Fixed: Area search min/max fields showed the configured range as if it were an entered value
- Fixed: Duplicate robots meta output on property pages when Yoast SEO or Rank Math is active
- Fixed: First language tab is now visible by default on multi-language textarea fields
- Improved: Replaced utf8_decode/utf8_encode, which are removed in current PHP versions
- Improved: Chart.js and imagesLoaded now load from the bundled copy and WordPress core instead of a CDN
- Improved: Outgoing requests and geocoding now use the WordPress HTTP API
- Improved: Migration and benchmarker files are written to the uploads folder, so they survive plugin updates
- Improved: Removed bundled copies of libraries already included in WordPress
- Improved: Correct plural forms for rooms, bedrooms and bathrooms, and corrected text domains
- Improved: Minimum supported WordPress version is now 5.3

= 5.3.0 =
- Added: Useful filters
- Fixed: Removed deprecated mobile_application
- Fixed: MOF issues

= 5.2.0 =
- Added: New `mmnumber` search field type with text, selectbox, and min/max selectbox display modes
- Added: `andfeature` query format for AND-logic feature matching in search queries
- Added: Auto-purge cron for RF-sourced properties not synced within 30 days
- Added: State name/abbreviation expansion in location text search (matches both full and abbreviated US state names)
- Added: PropertyRooms import from RF feed for MLS On The Fly™ listings
- Added: WebP image support for user profile photo uploads
- Improved: OpenHouse date parsing with timezone-aware DateTime, past-event filtering, and cached results
- Improved: Skip MLS ID generation for RF-imported listings via `$generate_mls_id` parameter
- Improved: Broadened shortcode detection in SEF to cover all registered shortcodes
- Improved: Suppress display of private RF listings (`PrivateYn`)
- Improved: Registered `boolean` type in checkbox search widget and `multiselect` in select widget
- Fixed: Broken PHP expression in listing contact form template causing attribute output failure
- Fixed: Double `itemprop` attribute on address microdata element
- Fixed: Fatal errors when property/user columns are absent (null-safe fallback added)
- Fixed: PHP warnings on corrupt or non-image files in EXIF reader
- Fixed: Unintended parent event bubbling on remove-parameter buttons in params activity
- Fixed: Price field min/max inputs rendering outside labeled wrapper in single-currency mode
- Fixed: Undefined index notice for `secondary_email` in agent info template
- Fixed: Premature output from `apply_filters('the_content', ...)` on description field
- Fixed: Sanitized pagination and sort parameters in users query to prevent SQL injection

= 5.1.1 =
- Fixed: OpenHouse issue for MLS On The Fly™ listings
- Fixed: Saving customized UI in settings

= 5.1.0 =
- Added: Add cron to update openhouse tags
- Fixed: Showing county/city list in search widget for MLS On The Fly™ listings
- Fixed: Disable geocoding for MLS On The Fly™ listings

= 5.0.13 =
- Added: cache some queries
- Added: useful hooks
- Fixed: RankMath image issue
- Fixed: Multi-language issue
- Fixed: update X icons
- Fixed: issue with braintree payment

= 5.0.12 =
- Fixed: location search issue

= 5.0.11 =
- Added: SEO improvement
- Fixed: font issue
- Fixed: distance issue for neighborhoods

= 5.0.10 =
- Added: hook for sef service
- Fixed: search issue

= 5.0.9 =
- Fixed: marker icon issue for MOF
- Improved: suggestion speed

= 5.0.8 =
- Added: filters for flex
- Fixed: pagination in print feature

= 5.0.7 =
- Fixed: Known issues

= 5.0.6 =
- Fixed: Known issues

= 5.0.5 =
- Fixed complex issue on property wizard page
- Fixed search issue with sf_multiplelocationtextsearch

= 5.0.4 =
- Fixed: Known issues

= 5.0.3 =
- Fixed listings manager buttons issue

= 5.0.2 =
- Added: some hooks for customizations
- Removed: some warning errors

= 5.0.1 =
- Fixed: Known issues

= 5.0.0 =
- Added: MLS On The Fly™
- Fixed: Known issues

= 4.14.9 =
- Fixed: Known issues

= 4.14.5 =
- Added: Edit button for property details page
- Added: Direct query to RF via sf_on_the_fly
- Added: Filters to customize suggestions
- Added: Actions to customize ajax requests
- Fixed: List of locations for MLS On The Fly™ in search widgets

= 4.14.3 =
- Fixed: Known issues

= 4.14.0 =
- Added: MLS On The Fly™ [PRO]
- Added: Upload field type in flex
- Added: More filters
- Fixed: jQuery issue, no need to install "Enable jQuery Migrate Helper"
- Fixed: PDF image issue for multi-language sites [PRO]
- Fixed: Removed async: false for ajax requests
- Fixed: Reported issues

= 4.13.14 =
- Added: Filters for OG tags
- Added: Filters for geocoding
- Fixed: Update addon issue with PHP 8 [PRO]
- Fixed: Adding existing user to IDX
- Fixed: Reported issues

= 4.13.13 =
- Added: More filters for page builders
- Removed: ZipArchive requirement
- Fixed: image lazy-load issue
- Fixed: Language issue
- Fixed: known issues

= 4.13.10 =
- Added: More filters
- Added: Default value for select type in flex
- Added: advancedlocationtextsearch_v2 filter
- Improved: Search location
- Fixed: UTF8 encode issue
- Fixed: Nearby functionality [PRO]
- Fixed: known issues

= 4.13.5 =
- Added Nullable boolean type
- Added Google key validation
- Fixed PHP 8.2 Compatibility

= 4.13.1 =
* Fixed Search Widget Issue
* Fixed Google Map Issue
* Fixed Divi Theme compatibility issues
* Fixed some JS & JQuery issues
* Improved PDF viewer [PRO]

= 4.13.0 =
* Added PHP 8.x Compatibility
* Added Category Manager to the Listing Types
* Added Colors to the Property Types & Listing Types
* Added settings to keep SEO patterns on the Page title when purging the WPL Cache
* Added Log settings to prevent the logs from being large
* Added Unlimited Map Markers on the Google Map [PRO]
* Fixed conflicts with the Yoast Plugin
* Fixed conflicts with the AIOSEO Plugin
* Fixed some incompatibilities with the RankMath SEO Plugin
* Fixed some Google Map issues
* Fixed some incompatibilities with Page Builders
* Fixed some issues with Gutenberg Editor
* Fixed some JS & JQuery issues
* Fixed some issues with the language files
* Fixed some Issues with PDF Generator [PRO]
* Fixed RSS Issue [PRO]
* Improved DB & Query Optimization
* Improved Built-in SEO Values
* Improved Mobile View
* Improved compatiblity with the Avada Theme

= 4.12.1 =
* Fixed Memory Usage Issue in Search Widget

= 4.12.0 =
* Fixed Some Bugs
* Fixed Some Incompatibility Issues with PHP 8.x
* Fixed Google Map Issues
* Fixed TinyMCE Issues
* Fixed Unit Switcher Issues
* Fixed An Incompatibility Issue with WPML Plugin
* Fixed Session Issue with REST-API
* Improved Some UI Styles
* Added Expired Property Tag in Listing Manager
* Added Ability to Revet Expired Property in Listing Manager
* Added BenchMarker Feature