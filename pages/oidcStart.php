<?php
    plugin_register('MantisOIDC');

    if( !isset( $_GET['go'] ) ) {
      MantisOIDCPlugin::render_progress_page(
        'Contacting identity provider …',
        plugin_page('oidcStart', true).'&go',
        'redirect'
      );
      exit;
    }

    $oidc = MantisOIDCPlugin::newOidcClient('redirect');
    $oidc->authenticate();
?>
