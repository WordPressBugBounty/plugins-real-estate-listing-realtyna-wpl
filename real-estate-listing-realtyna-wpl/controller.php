<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');
_wpl_import('view_renderer');
/**
 * Main WPL Controller
 * @author Howard <howard@realtyna.com>
 * @since 1.0.0
 * @package WPL
 */
#[AllowDynamicProperties]
class wpl_controller
{
    use ViewRenderer;
    /**
     * @var string 
     */
	public $_wpl_client;
    
    /**
     * @var string
     */
	public $_wpl_folder;
    
    /**
     * @var string
     */
	public $_wpl_class;
    
    /**
     * @var string
     */
	public $_wpl_function;
    
    /**
     * @var array
     */
	public $_wpl_clients = array('b'=>'backend', 'f'=>'frontend', 'c'=>'basics');
    
    /**
     * @var int
     */
    public static $_run = 0;
    
    /**
     * Wrapper class for some views
     * @var boolean
     */
    public $wrapper = 0;
    
    /**
     * Overwrite Parameters
     * @var boolean
     */
    public $parameter_overwrite = false;

    /**
     * @var boolean
     */
    public $query_string = NULL;

    /**
     * @var string
     */
    public $_wpl_file;

    /**
     * Calls WPL views
     * @author Howard <howard@realtyna.com>
     * @param string $method
     * @param array $args
     * @return mixed
     */
	public function __call($method, $args)
	{
		$ex = explode(':', $method);
		
		$this->_wpl_client = array_search($this->_wpl_clients[$ex[0]], $this->_wpl_clients) ? $this->_wpl_clients[$ex[0]] : 'frontend';
		$this->_wpl_folder = $ex[1];
		$this->_wpl_file = 'wpl_main';
		$this->_wpl_class = 'wpl_'.$ex[1].'_controller';
		$_wpl_function = trim($ex[2] ?? '' ) != '' ? $ex[2] : 'display';
		$parameter_overwrite = isset($ex[3]) && $ex[3] == 1 ? true : $this->parameter_overwrite;
		
		_wpl_import('views.'.$this->_wpl_client.'.'.$this->_wpl_folder.'.'.$this->_wpl_file);
        if(!class_exists($this->_wpl_class)) return false;

		$_wpl_obj = new $this->_wpl_class();
		
		/** parameter of shortcode (setted by user) **/
		$instance = (array) $args[0];
        
		/** set the parameters **/
		foreach($instance as $key=>$value) wpl_request::setVar($key, $value, 'method', $parameter_overwrite);
		
		if($this->_wpl_client == 'frontend')
		{
			/** call the function **/
			return $_wpl_obj->$_wpl_function($instance);
		}
		
        if($this->_wpl_client == 'backend') $_wpl_obj->wrapper = 1;
        
        /** call the function **/
		$_wpl_obj->$_wpl_function($instance);
		return true;
	}
	
    /**
     * Renders a layout of WPL view
     * @author Howard <howard@realtyna.com>
     * @param string $path
     * @param string $tpl
     * @param boolean $return_path
     * @param boolean $string_output
     * @return mixed
     */
	public function render($path, $tpl = '', $return_path = false, $string_output = false)
	{
		$_wpl_tpl = trim($tpl ?? "") != '' ? $tpl : wpl_request::getVar('tpl', '', 'GET');
		if(trim($_wpl_tpl ?? '') == '') $_wpl_tpl = 'default';
		
		$path = _wpl_import($path.'.'.$_wpl_tpl, true, true);
		$before_start = str_replace('.php', '_before_start.php', $path ?? '');


		/** return path **/
		if($return_path) return $path;
		
		if($string_output)
		{
			ob_start();
			
			/** including before start file **/
			if(wpl_file::exists($before_start)) $this->showView($before_start);
            
            if($this->wrapper == 1) $this->wrapper($path);
            else $this->showView($path);
            
			return ob_get_clean();
		}
		
		if(!wpl_file::exists($path)) exit("tpl not found!");
		
		/** including before start file **/
		if(wpl_file::exists($before_start)) $this->showView($before_start);
        
        if($this->wrapper == 1) $this->wrapper($path);
		else $this->showView($path);

        return true;
	}
    
    /**
     * Wrapper file for backend views
     * @author Howard <howard@realtyna.com>
     * @param string $path
     */
    public function wrapper($path)
    {
        $this->wrapper++;
        $this->setViewVar('path', $path);
        $this->showView(_wpl_import('views.basics.wrapper.default', true, true));
    }
	
    /**
     * Adds separator between submenus
     * @author Howard <howard@realtyna.com>
     * @return string
     */
	public function wpl_add_separator()
	{
        $separator_str = NULL;
        include _wpl_import('views.basics.separator.default', true, true);
		return $separator_str;
	}
    
    /**
     * For rendering and returning section contents
     * @author Howard <howard@realtyna.com>
     * @param string $include
     * @param boolean $override
     * @param boolean $once
     * @return string
     */
	protected function _wpl_render($include, $override = true, $once = false)
	{
		$path = _wpl_import($include, $override, true);
        
		/** check exists **/
		if(!wpl_file::exists($path)) return NULL;
        
        ob_start();
        
        if(!$once) include $path;
        else include_once $path;
        
        return ob_get_clean();
	}
	
    /**
     * Loads WPL views
     * @author Howard <howard@realtyna.com>
     * @param string $method
     * @return mixed
     */
	protected function load($method)
	{
		$ex = explode(':', $method);
		
		$this->_wpl_client = array_search($this->_wpl_clients[$ex[0]], $this->_wpl_clients) ? $this->_wpl_clients[$ex[0]] : 'frontend';
		$this->_wpl_folder = $ex[1];
		$this->_wpl_file = 'wpl_main';
		$this->_wpl_class = 'wpl_'.$ex[1].'_controller';
		$_wpl_function = trim($ex[2] ?? '') != '' ? $ex[2] : 'display';
		
		_wpl_import('views.'.$this->_wpl_client.'.'.$this->_wpl_folder.'.'.$this->_wpl_file);
		
		$_wpl_obj = new $this->_wpl_class(true);
		return $_wpl_obj->$_wpl_function();
	}
    
    /**
     * For showing data like iframe
     * @author Howard <howard@realtyna.com>
     * @param string $function
     */
	public function _wpl_plugin($function)
	{
		include _wpl_import('views.basics.plugin.iframe', true, true);
		exit;
	}
    
    /**
     * For printing response on the page for AJAX requests
     * @author Howard <howard@realtyna.com>
     * @param array $response
     */
	public function response($response = array())
    {
        // Encode with the HTML-hex flags so any '<', '>', '&', or quote inside the
        // payload is emitted as a \uXXXX escape rather than live markup. This neutralizes
        // reflected/stored XSS even though the response keeps WordPress's default
        // text/html content type. It is non-breaking: consumers that JSON.parse /
        // json_decode the response get the identical decoded value.
        //
        // NOTE: do NOT add a `Content-Type: application/json` header here. Several
        // consumers call this endpoint with no jQuery `dataType` and then run
        // $.parseJSON(msg) on the result (e.g. locationtext_search.php). With text/html
        // they receive a string and parse it; switching to application/json makes jQuery
        // auto-parse to an object and $.parseJSON(object) then fails.
        echo json_encode($response ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        exit;
    }

    public function assert_backend_nonce()
    {
        $nonce = isset($_SERVER['HTTP_X_WPL_NONCE']) ? (string) $_SERVER['HTTP_X_WPL_NONCE'] : (string) wpl_request::getVar('_wplbnonce', '');

        if(!wpl_security::verify_nonce($nonce, 'wpl_backend_ajax'))
        {
            $this->response(array('success'=>0, 'message'=>wpl_esc::return_html_t('The security nonce is not valid!')));
        }
    }

    /**
     * Confirms the current user may act on a property, and returns its id as an int
     *
     * The listing wizard page checks this before rendering, but the AJAX controllers behind it took
     * the property id straight from the request and never checked it, so any user who could reach
     * them was able to edit, upload to, or delete from another user's listing. It lives here
     * because each of those controllers declares its own wpl_listing_controller class.
     *
     * @author David M
     * @param int|string $property_id
     * @param string $access 'edit' or 'delete'
     * @return int
     */
    public function assert_can_edit_property($property_id, $access = 'edit')
    {
        _wpl_import('libraries.property');

        $property_id = (int) $property_id;

        if(!wpl_property::can_edit($property_id, $access))
        {
            $this->response(array(
                'success' => 0,
                'message' => __('You can not edit this property.', 'real-estate-listing-realtyna-wpl')
            ));
        }

        return $property_id;
    }

    /**
     * Confirms the current user holds a WPL access, the way the matching page does
     *
     * These AJAX controllers used to gate on wpl_global::min_access('agent'), a WordPress *role*
     * check, while the pages in front of them gate on a WPL *access flag* - wpl_main.php asks for
     * 'propertywizard', listings/wpl_main.php for 'propertymanager'. WPL grants those flags to any
     * user from the User Manager regardless of their WordPress role, so a subscriber an
     * administrator had deliberately given Propertywizard to could open the wizard and then have
     * every save, upload and finalize refused behind it.
     *
     * That mismatch was dormant until 5.4.2: has_permission() compared 'agent' against the
     * *values* of get_wpl_roles(), where it only appears as a key, so min_access('agent') always
     * collapsed to 'guest' and passed. Fixing that comparison switched the role check on for the
     * first time and locked those users out.
     *
     * min_access() also answers by printing a bare sentence and exiting. That is not JSON, so the
     * wizard's callers fell into their error handlers - which is why a refusal showed up as a
     * price box that had gone dead and a spinner that never stopped, rather than as a message.
     * Answering in JSON here lets the caller say what happened.
     *
     * @author Realtyna <info@realtyna.com>
     * @param string $access WPL access name, e.g. 'propertywizard'
     * @return void
     */
    public function assert_wpl_access($access)
    {
        _wpl_import('libraries.users');

        if(wpl_users::check_access($access)) return;

        $this->response(array(
            'success' => 0,
            'message' => __("Sorry, you currently don't have access to this page!", 'real-estate-listing-realtyna-wpl')
        ));
    }

	public function verifyNonce($nonce, $action) {
        if(!wpl_security::verify_nonce($nonce, $action))  {
            $this->response([
                'success' => 0,
                'message' => __('The security nonce is not valid!', 'real-estate-listing-realtyna-wpl')
            ]);
        }
    }
}