<?php
//  require_once dirname(__DIR__) . '/vendor/autoload.php';
    require_once dirname(__DIR__) . '/core/oidc_user_api.php';

//  use Jumbojett\OpenIDConnectClient;

// Check if this is the initial browser redirect from the IdP or our background fetch()
$t_is_ajax = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] )
    && strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] ) === 'xmlhttprequest';

if( !$t_is_ajax ) {
    // 1. Paint the loading screen immediately while preserving ?code=...&state=... in the URL
    MantisOIDCPlugin::render_progress_page('… authenticating …', $_SERVER['REQUEST_URI'], 'ajax');
    exit;
}

// 2. Background fetch() request: run the actual OIDC exchange & MantisBT login
header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store, no-cache, must-revalidate' );

try {
    plugin_register('MantisOIDC');

    // retrieve the data for the desired page a user wants to access. it is here at the beginning because a successful login will start a new (maybe empty) session
    $get_stash = $_SESSION["plugin_MantisOIDC_get_param_stash"] ?? [];

    $oidc = MantisOIDCPlugin::newOidcClient('redirect');
    $oidc->authenticate();

    $access_token = $oidc->getAccessToken();
    $data = $oidc->introspectToken($access_token);

    $user_id = MantisOIDC_get_or_create_user_id( $oidc, $data );

    // check user
    $login_success = (
        false !== $user_id
        && user_is_enabled( $user_id )
        && user_is_login_request_allowed( $user_id )
        && !user_is_anonymous( $user_id )
    );

    // user is not able to access MantisBT. Show error message
    if(false === $login_success) {
/*
        layout_login_page_begin();
        echo '<div class="col-md-offset-3 col-md-6 col-sm-10 col-sm-offset-1">
                <div class="login-container">
                  <div class="space-12 hidden-480"></div>'.
                  layout_login_page_logo().
                 '<div class="space-24 hidden-480"></div>    
                 <div class="alert alert-danger"><p>' . sprintf(plugin_lang_get( 'user_not_available' ), string_html_specialchars( config_get_global( 'webmaster_email' ) ) ) . '</p></div>             
               </div>
              </div>';

        layout_login_page_end();
*/
        echo json_encode( array(
          'error' => sprintf(
            plugin_lang_get('user_not_available'),
            string_html_specialchars(config_get_global('webmaster_email'))
          )
        ));
        exit;
    }


    user_increment_login_count( $user_id );

    user_reset_failed_login_count_to_zero( $user_id );
    user_reset_lost_password_in_progress_count_to_zero( $user_id );

    # set the cookies
    auth_set_cookies( $user_id, false );
    auth_set_tokens( $user_id );

    // Obtain the redirect url
    // Example: state=view.php?id=2222
    $redirect_url = ''; // config_get('path'); // '../../..';

    // add get-params if the user was about to access a certain page
    if(!empty($get_stash) && isset($get_stash["return"])) {

        // some redirects (e.g. bug_report_page.php) are missing the leading slash
        // add it if missing
        if(substr($get_stash["return"], 0, 1) != '/') {
            $redirect_url .= "/";
        }

        $redirect_url .= $get_stash["return"];
    } else {
        $redirect_url .= 'index.php';
    }

    // remove forward-slash from the end (could happen when accessing manage overview page) remove it to prevent a broken URL
    // sanitize because Mantis sometimes provides a raw-encoded string (e.g. for manage_overview_page) that needs to be decoded before

    $redirect_url = string_sanitize_url(rtrim($redirect_url, "/"));
    echo json_encode( array(
        'redirect' => $redirect_url
    ) );
} catch( Exception $e ) {
    http_response_code( 400 );
    echo json_encode( array(
      'error' => $e->getMessage(),
      'file' => $e->getFile(),
      'line' => $e->getLine()
    ) );
}
exit;
?>
