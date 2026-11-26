<?php

/**
 * Look up the Mantis user for an authenticated OIDC identity and, if the
 * user does not exist yet and auto-creation is enabled, create it
 * (comparable to Mantis' auto-creation on first LDAP login).
 *
 * @param Jumbojett\OpenIDConnectClient $p_oidc  authenticated OIDC client
 * @param object                        $p_data  result of introspectToken()
 * @return int|false  Mantis user id, or false if the user does not exist
 *                    and could not or must not be created
 */
function MantisOIDC_get_or_create_user_id( $p_oidc, $p_data ) {

    // the IdP must confirm that the token is valid and carries a username
    if( empty( $p_data->active ) || empty( $p_data->username ) ) {
        return false;
    }

    $t_username = $p_data->username;
    $t_user_id  = user_get_id_by_name( $t_username );

    if( false !== $t_user_id ) {
        return $t_user_id;
    }

    if( !plugin_config_get( 'autoCreateUsers', ON ) ) {
        return false;
    }

    // introspection usually has no profile data, so ask the userinfo endpoint
    $t_email    = trim( (string) $p_oidc->requestUserInfo( 'email' ) );
    $t_realname = trim( (string) $p_oidc->requestUserInfo( 'name' ) );

    // user_create() raises a fatal Mantis error on bad values, so pre-check them
    if( $t_email !== '' && !email_is_valid( $t_email ) ) {
        $t_email = '';
    }
    if( $t_realname !== '' && !user_is_realname_unique( $t_username, $t_realname ) ) {
        $t_realname = '';
    }

    if( !user_is_name_valid( $t_username ) || !user_is_name_unique( $t_username ) ) {
        return false;
    }

    user_create(
        $t_username,
        auth_generate_random_password(),   // never used for OIDC logins
        $t_email,
        config_get( 'default_new_account_access_level' ),
        false,   // protected
        true,    // enabled
        $t_realname
    );

    return user_get_id_by_name( $t_username );
}
// .
