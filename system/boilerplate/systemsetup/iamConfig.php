<?php
// use this file to interface correctly with your enterprise setup.
// this provides paths that you commonly need to change and end points
// to ensure a smooth integration with you universal login system
global $IAM;
global $HAXCMS;
$session_data = isset($_SESSION) ? $_SESSION : NULL;
// Only start a session when this request needs one: the login, OAuth callback
// and logout scripts (IAM_INTERNALS), a browser that already holds a session
// cookie, or an Apache-level login (REMOTE_USER / PHP_AUTH_USER) to record.
// Anonymous readers of open sites and vanity domains get no session, so their
// responses carry no Set-Cookie and the HAXcms page cache can store them.
$__iam_needs_session = defined('IAM_INTERNALS')
  || (isset($_COOKIE[session_name()]) && $_COOKIE[session_name()] !== '')
  || (isset($_SERVER['REMOTE_USER']) && $_SERVER['REMOTE_USER'] !== '')
  || (isset($_SERVER['PHP_AUTH_USER']) && $_SERVER['PHP_AUTH_USER'] !== '');
if ($__iam_needs_session && session_status() !== PHP_SESSION_ACTIVE) {
  // Harden the session cookie: HttpOnly, SameSite=Lax (Lax is required so the
  // top-level redirect back from the IdP still carries the session), Secure
  // over HTTPS, and strict mode so unknown/attacker-chosen IDs are rejected.
  $__iam_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_set_cookie_params(array(
    'lifetime' => 0,
    'path' => '/',
    'secure' => $__iam_https,
    'httponly' => true,
    'samesite' => 'Lax',
  ));
  session_start();
}
unset($__iam_needs_session);
// Restore session data.
if (!empty($session_data) && session_status() === PHP_SESSION_ACTIVE) {
  $_SESSION += $session_data;
}
// support for local control of these values off file system
if (file_exists('/var/IAMCONFIG.php')) {
   include_once '/var/IAMCONFIG.php';
}
else {
  define('IAM_PROTOCOL', 'https://');
  define('IAM_BASE_DOMAIN', 'hax.WHATEVER.edu');
  define('IAM_EMPOWERED', 'iam');
  define('IAM_PRIVATE', 'courses');
  define('IAM_OPEN', 'oer');
}
$IAM->HAXcmsInit($HAXCMS);
// --------------------------------------------------------------------------
// Plugins, for everyone on this instance (README, Plugins). Nobody can see or
// change this from their own space. A plugin that needs a key stays hidden
// until its key is here. To use it, take the comment marks off and edit; or
// put the same lines in /var/IAMCONFIG.php, but not in both.
// if ($HAXCMS) {
//   $HAXCMS->config->pluginOverrides = array(
//     // the plugins site owners can turn on; without this list: log and nasa
//     'sitePlugins' => array('log', 'nasa', 'youtube'),
//     'settings' => array(
//       'youtube' => array('apiKey' => 'KEY'),
//     ),
//   );
//   // the mail server plugins send with (README, Mail)
//   $HAXCMS->config->mail = array(
//     'host' => 'smtp.example.edu',
//     'username' => 'hax',
//     'password' => 'PASSWORD',
//     'fromAddress' => 'hax@example.edu',
//     'fromName' => 'HAX',
//   );
// }
$IAM->enterprise->iamUrl = IAM_PROTOCOL . IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN . '/';
// logout.php destroys the local session + cookies, then redirects to the IdP logout.
$IAM->enterprise->logout = '/logout.php';
$IAM->enterprise->login = '/login.php';
// --------------------------------------------------------------------------
// Azure AD / OIDC bridge (issue #3070, _contracts/azure_json_schema.md).
// If _iamConfig/azure.json exists AND AzureOIDC::isEnabled() returns true,
// we treat $_SESSION['HAXIAM_USER'] set by oauth-callback.php as the
// authoritative source for $_SESSION['HAXIAM_USER'] below, AND logout.php
// redirects to the real tenant logout URL after clearing local state. The legacy REMOTE_USER / PHP_AUTH_USER fallback block a
// few lines down stays untouched so Shibboleth / Apache-module installs
// keep working unchanged.
// Load the AzureOIDC class so class_exists() can find it. composer.json
// now has an autoload classmap for system/lib/, but vendor/ may not be
// installed yet on a fresh checkout — include the class file explicitly
// so the bridge works with OR without composer.
if (!class_exists('AzureOIDC') && file_exists(IAM_ROOT . '/system/lib/AzureOIDC.php')) {
  include_once IAM_ROOT . '/system/lib/AzureOIDC.php';
}
$azure_enabled_bridge = false;
if (
  file_exists(IAM_ROOT . '/_iamConfig/azure.json') &&
  class_exists('AzureOIDC')
) {
  try {
    // Use IAM_ROOT (defined in system/lib/IAM.php, included just before
    // this file) so the path resolves correctly whether this boilerplate
    // runs from its source location (system/boilerplate/systemsetup/) OR
    // from the install copy (_iamConfig/iamConfig.php). A __DIR__-relative
    // path breaks once the file is copied because __DIR__ changes.
    $__azure_oidc = AzureOIDC::load(IAM_ROOT . '/_iamConfig/azure.json');
    if ($__azure_oidc->isEnabled()) {
      $azure_enabled_bridge = true;
      // logout stays /logout.php, which redirects to $__azure_oidc->getLogoutUrl()
      // after clearing the local session and cookies.
    }
  } catch (Throwable $__azure_bridge_err) {
    // Fail closed: silently fall through to the legacy REMOTE_USER path.
    $azure_enabled_bridge = false;
  }
}
unset($__azure_oidc, $__azure_bridge_err);
// --------------------------------------------------------------------------
// CDN so all paths resolve on front end from 1 place. The docroot's cdn/
// folder holds two links to the same core: core (used here) and 1.x.x (kept
// for published sites that name it). Browsers that visited while built files
// went out with no Cache-Control and a faked 2009 Last-Modified hold those
// copies as fresh for years under 1.x.x/; core/ was never cached that way.
// Deploys at this path are handled by the build ID in build.js
// (haxtheweb/issues#2961), so the path itself never needs to change again.
if ($HAXCMS) {
  $HAXCMS->cdn = IAM_PROTOCOL . IAM_BASE_DOMAIN . '/cdn/core/';
  #$HAXCMS->cdn = "https://cdn.webcomponents.psu.edu/cdn/";
  #$HAXCMS->cdn = "https://media.aanda.psu.edu/sites/all/libraries/webcomponents/";  
  // Only the iam (editing) host can edit. Site pages on every other host
  // (open, private, and vanity domains, which Apache marks with
  // HAXSITE_BASE_URL) tell the front end they are "published", so readers
  // never load the connection-settings script: no uncached PHP request per
  // view, and no 404 on vanity domains where no API exists. Needs a HAXcms
  // core with HAXCMS::$frontEndContext; older cores ignore this.
  if (property_exists($HAXCMS, 'frontEndContext')) {
    $__iam_editing_host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN;
    if (isset($_SERVER['HAXSITE_BASE_URL']) || !$__iam_editing_host) {
      $HAXCMS->frontEndContext = 'published';
    }
    unset($__iam_editing_host);
  }
}

// don't set an enterprise user if we don't have one but check our two logical locations.
// Invariant #6 from _contracts/azure_json_schema.md: when Azure is enabled,
// $_SESSION['HAXIAM_USER'] is set by oauth-callback.php after ID-token validation,
// and we deliberately DO NOT overwrite it from REMOTE_USER. Otherwise the legacy
// REMOTE_USER / PHP_AUTH_USER fallback applies (Shibboleth / Apache module).
if (!isset($_SESSION['HAXIAM_USER']) || $_SESSION['HAXIAM_USER'] == '') {
  // When Azure OIDC is enabled, fail closed instead of importing REMOTE_USER
  // / PHP_AUTH_USER — the contract (invariant #6) promises that an enabled
  // Azure provider is the sole auth source. A stale REMOTE_USER from a
  // Shibboleth/Apache module must NOT authenticate a different identity.
  if ($azure_enabled_bridge) {
    // Azure is enabled but no OIDC session — don't fall back; the downstream
    // routing will redirect to login.php which kicks the Azure authorize flow.
  }
  else if (isset($_SERVER['REMOTE_USER']) && IAM::isValidUserName($_SERVER['REMOTE_USER'])) {
    // Security (M3): rotate the session ID on the unauthenticated->authenticated
    // transition so a session ID fixed before login can't persist into the
    // authenticated session (mirrors oauth-callback.php's session_regenerate_id).
    session_regenerate_id(true);
    $_SESSION['HAXIAM_USER'] = $_SERVER['REMOTE_USER'];
  }
  else if (isset($_SERVER['PHP_AUTH_USER']) && IAM::isValidUserName($_SERVER['PHP_AUTH_USER'])) {
    session_regenerate_id(true);
    $_SESSION['HAXIAM_USER'] = $_SERVER['PHP_AUTH_USER'];
  }
}
// find the site if it exists
// ensure that the user matches the address piece selected
$pieces = explode('/', $_SERVER['REQUEST_URI']);  
// get rid of the blank piece
array_shift($pieces);
$siteownername = array_shift($pieces);
// /sites/ we don't care about
array_shift($pieces);
// site name would be here if it exists
$sitename = array_shift($pieces);
// try to load a site
if ($sitename) {
  $site = $HAXCMS->loadSite($sitename);
}
// we have a site, and privacy setting is active, 
// and we have a host that is currently on the open domain
// force a redirect to the site for privacy settings
if (
  isset($site) &&
  isset($site->manifest->metadata->site->settings->private) && $site->manifest->metadata->site->settings->private &&
  isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_OPEN . '.' . IAM_BASE_DOMAIN
) {
  header("Location: " . IAM_PROTOCOL . IAM_PRIVATE . '.' . IAM_BASE_DOMAIN . $_SERVER['REQUEST_URI']);
}
// we have a site, and privacy setting is NOT active, 
// and we have a host that is currently on the private domain
// force a redirect to the site for consistency reasons
else if (
  isset($site) &&
  (!isset($site->manifest->metadata->site->settings->private) || !$site->manifest->metadata->site->settings->private) &&
  isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_PRIVATE . '.' . IAM_BASE_DOMAIN
) {
  header("Location: " . IAM_PROTOCOL . IAM_OPEN . '.' . IAM_BASE_DOMAIN . $_SERVER['REQUEST_URI']);
}
// we have a user
else if (isset($_SESSION['HAXIAM_USER']) && $_SESSION['HAXIAM_USER'] != '') {
  // we are in a site
  // and it is our site
  // and we are NOT on the IAM address
  // redirect them over to the editing address, tho this only resolves PRIVATE domain over to editing domain
  if (
    isset($site) && 
    $siteownername != '' && $_SESSION['HAXIAM_USER'] == $siteownername &&
    isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] != IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN
  ) {
      header("Location: " . IAM_PROTOCOL . IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN . $_SERVER['REQUEST_URI']);
  }
  // we are in a site
  // and it is our site
  // and we are on the IAM address
  if (
    isset($site) && 
    $siteownername != '' && $_SESSION['HAXIAM_USER'] == $siteownername &&
    isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN
  ) {
    $IAM->enterprise->userVar = $_SESSION['HAXIAM_USER'];
    // Security (H1 rotation / M3 parity): issue the refresh token through the
    // core helper so HAXiam gets a rotating family/jti refresh token and the
    // centralized Secure/SameSite/HttpOnly cookie flags, matching normal login.
    // Falls back to the legacy raw setcookie only if the helper is unavailable
    // on an older core.
    if (method_exists($HAXCMS, 'getRefreshToken') && method_exists($HAXCMS, 'setRefreshTokenCookie')) {
      $HAXCMS->setRefreshTokenCookie($HAXCMS->getRefreshToken($IAM->enterprise->userVar));
    }
    else if (method_exists($HAXCMS, 'getRefreshToken')) {
      // Security (H3): set Secure when on TLS so the bearer token isn't sent
      // over plain HTTP (matches oauth-callback.php).
      $_isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
      setcookie('haxcms_refresh_token', $HAXCMS->getRefreshToken($IAM->enterprise->userVar), $_expires = 0, $_path = '/', $_domain = '', $_secure = $_isSecure, $_httponly = true);
    }
  }
  // we don't have a siteownername via URL, we need to redirect to the user's site space
  else if ($siteownername == '') {
      header("Location: " . IAM_PROTOCOL . IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN . '/' . $_SESSION['HAXIAM_USER']);
  }
  // we aren't logging in
  // and names don't match
  // and we don't have a site
  // and it's on iam
  // redirect to iam for the user
  else if(
    $siteownername != 'login.php' &&
    $_SESSION['HAXIAM_USER'] != $siteownername &&
    !isset($site) &&
    isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN
  ) {
	  header("Location: " . IAM_PROTOCOL . IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN . '/' . $_SESSION['HAXIAM_USER']);
  }
  // not accessing login
  // user exists but is not current user from URL
  // but we have a site
  // has a host, but host is on iam
  // redirect to open
  // which if it is private, it will loop back to line 58, force location over to private
  // which then will NOT match this case
  else if(
    $siteownername != 'login.php' &&
    $_SESSION['HAXIAM_USER'] != $siteownername &&
    isset($site) &&
    isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN
  ) {
	  header("Location: " . IAM_PROTOCOL . IAM_OPEN . '.' . IAM_BASE_DOMAIN . $_SERVER['REQUEST_URI']);
  }
  // we don't have a site, but we have a user name
  // this means they are going to hit the login / main cms
  else if (
    !isset($site)
  ) {
    $IAM->enterprise->userVar = $_SESSION['HAXIAM_USER'];
    // Security (H1 rotation / M3 parity): issue via the core helper so HAXiam
    // gets a rotating family/jti refresh token + centralized cookie flags.
    if (method_exists($HAXCMS, 'getRefreshToken') && method_exists($HAXCMS, 'setRefreshTokenCookie')) {
      $HAXCMS->setRefreshTokenCookie($HAXCMS->getRefreshToken($IAM->enterprise->userVar));
    }
    else if (method_exists($HAXCMS, 'getRefreshToken')) {
      // Security (H3): set Secure when on TLS so the bearer token isn't sent
      // over plain HTTP (matches oauth-callback.php).
      $_isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
      setcookie('haxcms_refresh_token', $HAXCMS->getRefreshToken($IAM->enterprise->userVar), $_expires = 0, $_path = '/', $_domain = '', $_secure = $_isSecure, $_httponly = true);
    }
  }
  // we do have a user and if we end up getting here it means the other tests all passed
  // bind user name to the enterprise variable
  $HAXCMS->userData->userName = $_SESSION['HAXIAM_USER'];
  $HAXCMS->userData->userPicture = '';
  // hide logout / special button
  $HAXCMS->siteListing->slot = '';
  $HAXCMS->siteListing->attr = 'hide-login hide-global-settings hide-camera';
}
// not logged in but trying to access iam based address
else if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] == IAM_EMPOWERED . '.' . IAM_BASE_DOMAIN) {
  // if we don't have a  site, the user should be redirected to login
  if (!isset($site)) {
	  header("Location: " . IAM_PROTOCOL . IAM_BASE_DOMAIN . $IAM->enterprise->login);
  }
  // if we do have a site, we should redirect to the open side of that domain
  else {
    header("Location: " . IAM_PROTOCOL . IAM_OPEN . '.' . IAM_BASE_DOMAIN . $_SERVER['REQUEST_URI']);
  }
}