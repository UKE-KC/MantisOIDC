<?php

    require_once 'assets/lib/OpenID-Connect-PHP/vendor/autoload.php';
    use Jumbojett\OpenIDConnectClient;

    plugin_register('MantisOIDC');

    $oidc = new OpenIDConnectClient(
        plugin_config_get('openIDAuthURL' ),
        plugin_config_get('openIDClientID' ),
        plugin_config_get('openIDClientSecret' )
    );

    $oidc->setRedirectUrl(config_get('path') . plugin_page('redirect', true));

    $oidc->authenticate();
