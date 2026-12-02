<?php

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
            print_header_redirect(plugin_page('oidcStart'));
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
}
