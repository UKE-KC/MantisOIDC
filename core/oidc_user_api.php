<?php
/**
 * Look up the Mantis user for an authenticated OIDC identity and, if the
 * user does not exist yet and auto-creation is enabled, create it
 * (comparable to Mantis' auto-creation on first LDAP login).
*/
function MantisOIDC_get_or_create_user_id($p_oidc, $p_data) {

  // the IdP must confirm that the token is valid and carries a username
  if (empty($p_data->active) || empty($p_data->username)) {
    return false;
  }

  $userName = $p_data->username;
  $userID = user_get_id_by_name($userName);

  if (false !== $userID) {
    return $userID;
  }

  if (!plugin_config_get('autoCreateUsers', ON)) {
    return false;
  }

  // introspection usually has no profile data, so ask the userinfo endpoint
  $email = trim((string)$p_oidc->requestUserInfo('email'));
  $realName = trim((string)$p_oidc->requestUserInfo('name'));

  // user_create() raises a fatal Mantis error on bad values, so pre-check them
  if ($email !== '' && !email_is_valid($email)) {
    $email = '';
  }
  if ($realName !== '' && !user_is_realname_unique($userName, $realName)) {
    $realName = '';
  }

  if (!user_is_name_valid($userName) || !user_is_name_unique($userName)) {
    return false;
  }

  user_create(
    $userName,
    auth_generate_random_password() , // never used for OIDC logins
    $email,
    config_get('default_new_account_access_level') ,
    false, // protected
    true, // enabled
    $realName
  );

  return user_get_id_by_name($userName);
}
// .

