<?php
require_once __DIR__.'/vendor/autoload.php';
use Jumbojett\OpenIDConnectClient;

class MantisOIDCPlugin extends MantisPlugin {

	var $cmv_pages;
	var $current_page;

	function register() {
		$this->name        = 'Mantis OpenID-Connect';
		$this->description = 'Add OIDC authentication to MantisBT. Fork of FSD-Christian-ADM/MantisOIDC.';
		$this->page        = 'config';

		$this->version  = '1.0.1';
		$this->requires = array(
			'MantisCore' => '2.29.0',
		);

		$this->author  = 'odeppe';
		$this->contact = 'o.deppe@uke.de';
		$this->url     = 'https://github.com/UKE-KC/MantisOIDC';
	}

	function init() {
		$this->cmv_pages    = array(
			'login_page.php',
			'login_password_page.php'
		);
		$this->current_page = basename( $_SERVER['PHP_SELF'] );
	}

	function hooks() {
		return array(
			'EVENT_LAYOUT_RESOURCES' => 'resources'
		);
	}

	function config() {
		return array(
			'clientId'     => '',
			'clientSecret' => ''
		);
	}

	function resources() {
        if (!in_array($this->current_page, $this->cmv_pages)) {
            return '';
        }

        if ("true" == plugin_config_get('auto_login', FALSE)) {
            // stash deep link so user can access the desired page after logging in
            $_SESSION["plugin_MantisOIDC_get_param_stash"] = $_GET;
            print_header_redirect(plugin_page('oidcStart', true));
        } else {

        $injected_code = '
                <meta name="oidcStart" content="'.plugin_page('oidcStart').'" />
                <meta name="MantisOIDC_seperator_text" content="'.plugin_lang_get('seperator_text').'" />
                <meta name="MantisOIDC_hide_credentials_login" content="'.plugin_config_get('hide_credentials_login', 'false').'" />                    
                
                <style>
                
                    #plugin_mantisoidc_separator {
                      display: flex;
                      align-items: center;
                      text-align: center;
                      margin-block: 1rem;;
                      color: #889;
                    }
                    
                    #plugin_mantisoidc_separator::before,
                    #plugin_mantisoidc_separator::after {
                      content: "";
                      flex: 1;
                      border-bottom: 1px solid #889;
                    }
                    
                    #plugin_mantisoidc_separator:not(:empty)::before {
                      margin-right: .25em;
                    }
                    
                    #plugin_mantisoidc_separator:not(:empty)::after {
                      margin-left: .25em;
                    }
                
                                
                    #plugin_mantisoidc_login_button {				        
                            background-color: #008aaa;
                            color: white;
                            display:grid;				        
                            padding: 1rem;
                            padding-left: 2rem;
                            border-radius: 5rem;
                            place-items: center;
                            font-size: 110%;				        
                    }
                    
                    #plugin_mantisoidc_login_button::before {				
                        content:"'.plugin_config_get('login_button_text', plugin_lang_get('login_button_default')).'";
                    }
                    
                    #plugin_mantisoidc_login_button:hover {
                        text-decoration: none;
                        background-color: #006888;
                    }
                    
                    
                </style>
               
                <script type="text/javascript" src="'.plugin_file("plugin.js").'"></script>			
            ';


            return $injected_code;

        }

	}

  public static function newOidcClient($p_page) {
    $authUrl = plugin_config_get('openIDAuthURL' );
    $oidc = new OpenIDConnectClient(
        $authUrl, 
        plugin_config_get('openIDClientID' ),
        plugin_config_get('openIDClientSecret' )
    );
    $oidcConfigFile = '/openid-configuration.json';
    $param = json_decode(file_get_contents($oidcConfigFile), true);
    $oidc->providerConfigParam($param);
    $oidc->setRedirectUrl(config_get('path') . plugin_page($p_page, true));
    $oidc->setTokenEndpointAuthMethodsSupported(['client_secret_post']);
    return $oidc;
  }

  public static function render_progress_page( $p_message, $p_url, $p_mode) {
    assert($p_mode == 'ajax' or $p_mode == 'redirect', 'bad mode parameter');
    // Prevent caching of intermediate auth pages
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Content-Type: text/html; charset=utf-8');
    $message = htmlspecialchars($p_message, ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars(config_get('path') . $p_url, ENT_QUOTES, 'UTF-8');
    $js = htmlspecialchars(plugin_file('redirect.js'), ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html>
      <head>
        <title>Signing in...</title>
        <script src="<?php echo $js; ?>"></script>
        <style>
          body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f5f5f5; color: #333; }
          .card { background: #fff; padding: 2rem 3rem; border-radius: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        </style>
      </head>
      <body>
        <div class="card">
          <p id="oidc-status" data-<?php echo $p_mode; ?>-url="<?php echo $url; ?>">
            <?php echo $message; ?>
          </p>
        </div>
      </body>
    </html>
    <?php
    if ('redirect' == $p_mode) {
      // Force PHP/Webserver to send the HTML to the browser immediately
      while( ob_get_level() > 0 ) {
          ob_end_flush();
      }
      flush();
    }
  }
}
?>
