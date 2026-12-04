<?php
//  require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/core/oidc_user_api.php';

//  use Jumbojett\OpenIDConnectClient;
// Check if this is the initial browser redirect from the IdP or our background fetch()
$t_is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!$t_is_ajax) {
  // 1. Paint the loading screen immediately while preserving ?code=...&state=... in the URL
  MantisOIDCPlugin::render_progress_page('… authenticating …', $_SERVER['REQUEST_URI'], 'ajax');
  exit;
}

// 2. Background fetch() request: run the actual OIDC exchange & MantisBT login
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
  plugin_register('MantisOIDC');

  $stash = $_SESSION["plugin_MantisOIDC_get_param_stash"] ?? [];

  $oidc = MantisOIDCPlugin::newOidcClient('redirect');
  $oidc->authenticate();
  $data = $oidc->introspectToken($oidc->getAccessToken());
  $userID = MantisOIDC_get_or_create_user_id($oidc, $data);

  // check user
  if (
    false == $userID ||
    ! user_is_enabled($userID) ||
    ! user_is_login_request_allowed($userID) ||
    user_is_anonymous($userID)
  ) {
    /*
      layout_login_page_begin();
      echo '<div class="col-md-offset-3 col-md-6 col-sm-10 col-sm-offset-1">
        <div class="login-container">
          <div class="space-12 hidden-480"></div>'
          .layout_login_page_logo().
          '<div class="space-24 hidden-480"></div>    
          <div class="alert alert-danger"><p>' . sprintf(plugin_lang_get( 'user_not_available' ), string_html_specialchars( config_get_global( 'webmaster_email' ) ) ) . '</p></div>             
        </div>
      </div>';
      layout_login_page_end();
    */
    echo json_encode(array(
      'error' => sprintf(
        plugin_lang_get('user_not_available'),
        string_html_specialchars(config_get_global('webmaster_email'))
      )
    ));
    exit;
  }

  user_increment_login_count($userID);
  user_reset_failed_login_count_to_zero($userID);
  user_reset_lost_password_in_progress_count_to_zero($userID);

  # set the cookies
  auth_set_cookies($userID, false);
  auth_set_tokens($userID);

  // add get-params if the user was about to access a certain page
  if (!empty($stash) && isset($stash["return"])) {
    $redirectUrl = $stash["return"];
    if (substr($redirectUrl, 0, 1) != '/') {
      $redirectUrl = "/".$redirectUrl;
    }
  }
  else {
    $redirectUrl = get_config('path').'/index.php';
  }
  $redirectUrl = string_sanitize_url(rtrim($redirectUrl, "/"));
  echo json_encode(array(
    'redirect' => $redirectUrl
  ));
}
catch(Exception $e) {
  http_response_code(400);
  echo json_encode(array(
    'error' => $e->getMessage() ,
    'file' => $e->getFile() ,
    'line' => $e->getLine()
  ));
}
exit;
?>
