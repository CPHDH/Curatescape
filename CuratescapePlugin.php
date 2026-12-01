<?php
// Includes
include 'functions.php';

// Constants (General)
define('_PLUGIN_NAME_', 'Curatescape');
define('_PLUGIN_DIR_', dirname(__FILE__));
define('_CURATESCAPE_ITEM_TYPE_NAME_', 'Curatescape Story');
define('_CURATESCAPE_ITEM_TYPE_NAME_PLURAL_', 'Curatescape Stories');
define('_CURATESCAPE_ITEM_TYPE_SETNAME_', _CURATESCAPE_ITEM_TYPE_NAME_.' Item Type Metadata');
// Constants (Cache)
define('_CURATESCAPE_CACHE_DIR_', FILES_DIR . '/curatescape');
define('_JSON_ITEMS_FILE_', _CURATESCAPE_CACHE_DIR_ . '/items.cache.json');
define('_JSON_TOURS_FILE_', _CURATESCAPE_CACHE_DIR_ . '/tours.cache.json');
define('_HTML_DASHBOARD_CONTENT_AUDIT_', _CURATESCAPE_CACHE_DIR_ . '/dashboard-audit.cache.html');
define('_HTML_DASHBOARD_FILE_STATS_', _CURATESCAPE_CACHE_DIR_ . '/dashboard-stats.cache.html');

class CuratescapePlugin extends Omeka_Plugin_AbstractPlugin{
	protected $_hooks = array(
		'admin_dashboard',
		'admin_head',
		'after_delete_item',
		'after_save_file',
		'after_save_item',
		'config_form',
		'config',
		'define_acl',
		'define_routes',
		'initialize',
		'install',
		'upgrade',
		'public_head',
		'public_items_show',
		'uninstall',
	);

	protected $_filters = array(
		'action_contexts',
		'admin_dashboard_stats',
		'admin_navigation_main',
		'all_element_texts_options',
		'body_tag_attributes',
		'display_elements',
		'display_option_description',
		'filterCreatorAsLink' => array('Display', 'Item', 'Dublin Core', 'Creator'),
		'filterDCTitleWithSubtitle' => array('Display', 'Item', 'Dublin Core', 'Title'),
		'filterDisplayTitleWithSubtitle' => array('Display', 'Item', 'display_title'),
		'filterEmptyItemDescription' => array('Display', 'Item', 'Dublin Core', 'Description'),
		'filterItemTypeName' => array('Display', 'Item', 'Item Type Name'),
		'filterItemTypeNameUnderscores' => array('Display', 'Item', 'item_type_name'),
		'filterRichTitleWithSubtitle' => array('Display', 'Item', 'rich_title'),
		'filterSubjectAsLink' => array('Display', 'Item', 'Dublin Core', 'Subject'),
		'items_browse_per_page',
		'item_next',
		'item_previous',
		'item_search_filters',
		'public_navigation_admin_bar',
		'public_navigation_items',
		'public_navigation_main',
		'response_contexts',
		'search_record_types',
		'search_texts_browse_per_page',
	);

	protected $_options = array(
		'curatescape_admin_bar_edit' => 1,
		'curatescape_alt_item_type_name_p' => 'Stories',
		'curatescape_alt_item_type_name' => 'Story',
		'curatescape_alt_tour_name_p' => 'Tours',
		'curatescape_alt_tour_name' => 'Tour',
		'curatescape_app_android' => null,
		'curatescape_app_ios' => null,
		'curatescape_append_secondary_nav' => 0,
		'curatescape_auto_subtitle' => 1,
		'curatescape_byline' => 'before_lede',
		'curatescape_dashboard_audit' => 1,
		'curatescape_dashboard_project_mgmt' => 1,
		'curatescape_dashboard_resources' => 1,
		'curatescape_dashboard_stats' => 1,
		'curatescape_factoids_label' => 'Did you know?',
		'curatescape_filter_text' => 1,
		'curatescape_form_enforcement' => 1,
		'curatescape_form_recommended_only'=> 0,
		'curatescape_format_warnings' => 1,
		'curatescape_inline_factoids' => 1,
		'curatescape_json_cache' => '600',
		'curatescape_json_storage' => '600',
		'curatescape_map_cluster_colors' => null,
		'curatescape_map_clusters' => 0,
		'curatescape_map_fixed_center' => 0,
		'curatescape_map_marker_color' => null,
		'curatescape_map_marker_featured_color' => null,
		'curatescape_map_marker_featured_star' => 0,
		'curatescape_map_custom_label' => null,
		'curatescape_map_custom_url' => null,
		'curatescape_map_mirror_geolocation' => 0,
		'curatescape_map_prefer_eu' => 0,
		'curatescape_map_primary_layer' => 'OFM_LIBERTY',
		'curatescape_map_secondary_layer' => '',
		'curatescape_map_subjects_select' => 0,
		'curatescape_map_cartodb_key' => null,
		'curatescape_map_stadia_key' => null,
		'curatescape_metadata_browse' => 1,
		'curatescape_omit_redundant_elements' => 1,
		'curatescape_plugin_styles' => 1,
		'curatescape_rss' => 1,
		'curatescape_shorten_secondary_nav' => 1,
		'curatescape_smart_banner' => 1,
		'curatescape_subtitle_styles' => 1,
		'curatescape_template' => 1,
		'curatescape_theme_fixes' => 1,
		'curatescape_tour_thumb_style' => 'composite',
	);

	public function hookInitialize()
	{
		add_translation_source(_PLUGIN_DIR_.'/languages');
		add_shortcode( 'curatescape_app_buttons', array(get_view(),'ShortcodeCuratescapeAppButtons'));
		add_shortcode( 'curatescape_map', array(get_view(),'ShortcodeCuratescapeMap'));
	}

	private function _createCacheDir()
	{
		if (!is_dir(_CURATESCAPE_CACHE_DIR_)) {
			mkdir(_CURATESCAPE_CACHE_DIR_, 0755, true);
		}
		if (!file_exists(_CURATESCAPE_CACHE_DIR_ . '/.htaccess')) {
			file_put_contents(_CURATESCAPE_CACHE_DIR_ . '/.htaccess', "<FilesMatch \"\\.html$\">\n  Require all denied\n</FilesMatch>\n");
		}
	}

	public function hookInstall()
	{
		$this->_createCacheDir();
		require _PLUGIN_DIR_.'/install.php';
	}

	public function hookUpgrade($args)
	{
		$this->_createCacheDir();
		// Note: View helpers aren't available during upgrade, so logic is inline here
		$cacheFiles = array(
			_JSON_ITEMS_FILE_,
			_JSON_TOURS_FILE_,
			_HTML_DASHBOARD_FILE_STATS_,
			_HTML_DASHBOARD_CONTENT_AUDIT_,
		);
		foreach($cacheFiles as $cacheFile){
			if(file_exists($cacheFile) && is_writable($cacheFile)){
				@file_put_contents($cacheFile, null);
			}
		}
	}

	public function hookUninstall()
	{
		require _PLUGIN_DIR_.'/uninstall.php';
	}

	public function hookConfig()
	{
		return get_view()->HookConfig();
	}

	public function hookConfigForm()
	{
		return get_view()->HookConfigForm();
	}

	public function hookAdminDashboard($view)
	{
		return get_view()->HookAdminDashboard($view)->dashboardWidgets();
	}

	public function hookAdminHead($args)
	{
		return get_view()->HookAdminHead($args);
	}

	public function hookPublicHead($args)
	{
		return get_view()->HookPublicHead($args);
	}

	public function hookPublicItemsShow($args)
	{
		return get_view()->HookPublicItemsShow($args);
	}

	public function hookDefineRoutes($args)
	{
		return get_view()->HookDefineRoutes($args);
	}

	public function hookDefineAcl($args)
	{
		return get_view()->HookDefineAcl($args);
	}

	public function hookAfterSaveItem($post)
	{
		return get_view()->HookAfterSaveItem($post);
	}

	public function hookAfterSaveFile($args)
	{
		$cache = get_view()->CuratescapeCache();
		$cache->CacheBustManual(_JSON_ITEMS_FILE_, true);
		$cache->CacheBustManual(_JSON_TOURS_FILE_, true);
		$cache->CacheBustManual(_HTML_DASHBOARD_CONTENT_AUDIT_, true);
	}

	public function hookAfterDeleteItem($args)
	{
		$cache = get_view()->CuratescapeCache();
		$cache->CacheBustManual(_JSON_ITEMS_FILE_, true);
		$cache->CacheBustManual(_JSON_TOURS_FILE_, true);
		$cache->CacheBustManual(_HTML_DASHBOARD_FILE_STATS_, true);
		$cache->CacheBustManual(_HTML_DASHBOARD_CONTENT_AUDIT_, true);
	}

	public function filterAdminNavigationMain($nav)
	{
		return get_view()->FilterAdminNavigationMain($nav);
	}

	public function filterAdminDashboardStats($stats)
	{
		return get_view()->FilterAdminDashboardStats($stats);
	}

	public function filterResponseContexts($contexts)
	{
		// Note: View helpers aren't available during early bootstrap, so logic is inline here
		if( !plugin_is_active('CuratescapeJSON') ){
			$contexts['mobile-json'] = array(
				'suffix' => 'mjson',
				'headers' => array(
					'Content-Type' => 'application/json',
					'Access-Control-Allow-Origin'=> '*',
				)
			);
		}
		if( !plugin_is_active('SuperRss') ){
			$contexts['rss-plus'] = array(
				'suffix' => 'rss-plus',
				'headers' => array(
					'Content-Type' => 'text/xml',
					'Access-Control-Allow-Origin'=> '*',
				),
			);
			if(get_option('curatescape_rss')){
				$contexts['rss2'] = $contexts['rss-plus'];
			}
		}
		return $contexts;
	}

	public function filterActionContexts($contexts, $args)
	{
		return get_view()->FilterActionContexts($contexts, $args);
	}

	public function filterItemSearchFilters($displayArray)
	{
		return get_view()->FilterItemTypeNameDisplay(null, $displayArray);
	}

	public function filterItemTypeName($text){
		return get_view()->FilterItemTypeNameDisplay($text);
	}

	public function filterItemTypeNameUnderscores($text)
	{
		return get_view()->FilterItemTypeNameDisplay($text);
	}

	public function filterAllElementTextsOptions($options, $args)
	{
		return get_view()->FilterAllElementTextsOptions($options, $args);
	}

	public function filterPublicNavigationAdminBar($nav) 
	{
		return get_view()->FilterPublicNavigationAdminBar($nav);
	}

	public function filterPublicNavigationItems($nav)
	{
		return get_view()->FilterPublicNavigationItems($nav);
	}

	public function filterPublicNavigationMain($nav)
	{
		return get_view()->FilterPublicNavigationMain($nav);
	}

	public function filterItemNext($nextItem)
	{
		return get_view()->FilterItemNextPrevious($nextItem, null);
	}

	public function filterItemPrevious($previousItem)
	{
		return get_view()->FilterItemNextPrevious(null, $previousItem);
	}

	public function filterBodyTagAttributes($attributes)
	{
		return get_view()->FilterBodyTagAttributes($attributes);
	}

	public function filterDisplayElements($elementSets)
	{
		return get_view()->FilterDisplayElements($elementSets);
	}

	public function filterSubjectAsLink($text)
	{
		return get_view()->FilterMetadataBrowseLink($text, 49);
	}

	public function filterCreatorAsLink($text)
	{
		return get_view()->FilterMetadataBrowseLink($text, 39);
	}

	public function filterRichTitleWithSubtitle($text, $args)
	{
		return get_view()->FilterTitleWithSubtitle($text, $args, true);
	}

	public function filterDisplayTitleWithSubtitle($text, $args)
	{
		return get_view()->FilterTitleWithSubtitle($text, $args, false);
	}

	public function filterDCTitleWithSubtitle($text, $args)
	{
		return get_view()->FilterTitleWithSubtitle($text, $args, false);
	}

	public function filterDisplayOptionDescription($option)
	{
		return get_view()->FilterMetaDescription($option);
	}

	public function filterEmptyItemDescription($text, $args)
	{
		return get_view()->FilterEmptyItemDescription($text, $args);
	}

	public function filterItemsBrowsePerPage($perPage){
		return get_view()->FilterPerPage($perPage);
	}

	public function filterSearchTextsBrowsePerPage($perPage){
		return get_view()->FilterPerPage($perPage);
	}

	public function filterSearchRecordTypes($recordTypes)
	{
		return get_view()->FilterSearchRecordTypes($recordTypes);
	}

}
