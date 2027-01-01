<?php
// working with git operators
define('IAM_ROOT', str_replace('/system/lib/IAM.php', '', __FILE__));
define('HAXIAM_ACTIVE_CORE', 'HAXcms-1.x.x');
class IAM {
  public $name;
  public $domain;
  public $protocol;
  public $basePath;
  public $coresDir;
  public $enterprise;
  public $publishers;
  /**
   * constructor
   */
  public function __construct() {
    // Get HTTP/HTTPS (the possible values for this vary from server to server)
    $this->protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] && !in_array(strtolower($_SERVER['HTTPS']),array('off','no'))) ? 'https' : 'http';
    $this->domain = (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    // auto generate base path
    $this->basePath = '/';
    $this->coresDir = IAM_ROOT . '/cores';
    $this->enterprise = new stdClass();
  }
  /**
   * Validate a username before it is used as a single path component
   * (users/<name>, users_sites/<name>) or stored as HAXIAM_USER. Rejects
   * empty values, separators, traversal ("..") and leading dots/dashes.
   * '@' is allowed because REMOTE_USER from Shibboleth is commonly an email.
   */
  public static function isValidUserName($name) {
    return is_string($name)
      && strlen($name) <= 128
      && preg_match('/^[A-Za-z0-9][A-Za-z0-9._@-]*$/', $name) === 1
      && strpos($name, '..') === false;
  }
  /**
   * Replicate and establish a new HAXcms manager
   */
  public function liberate($targetDir, $core = HAXIAM_ACTIVE_CORE) {
    // never build filesystem paths from an unvalidated username
    if (!self::isValidUserName($targetDir)) {
      return FALSE;
    }
    // open HAXcms directory
    $dir = opendir($this->coresDir . '/' . $core);
    $userDir = IAM_ROOT . '/users/' . $targetDir;
    $userSitesDir = IAM_ROOT . '/users_sites/' . $targetDir;
    // create a user directory
    @mkdir($userDir, 0755, TRUE);
    @mkdir($userSitesDir, 0755, TRUE);
    // dev ops names
    @mkdir($userSitesDir . '/_sites', 0755, TRUE);
    @mkdir($userSitesDir . '/_archived', 0755, TRUE);
    @mkdir($userSitesDir . '/_published', 0755, TRUE);
    // nicer name symlinks
    @symlink('./_sites', $userSitesDir . '/sites');
    @symlink('./_archived', $userSitesDir . '/archived');
    @symlink('./_published', $userSitesDir . '/published');
    // This has to exist for all the relative paths we're using to correctly resolve
    @symlink('../../cores/' . $core . '/build', $userSitesDir . '/build');
    @symlink('../../cores/' . $core . '/gitlist', $userSitesDir . '/gitlist');
    @symlink('../../cores/' . $core . '/babel', $userSitesDir . '/babel');
    @symlink('../../cores/' . $core . '/haxcms-jwt.php', $userSitesDir . '/haxcms-jwt.php');
    @symlink('../../cores/' . $core . '/system', $userSitesDir . '/system');
    @symlink('../../cores/' . $core . '/.htaccess', $userSitesDir . '/.htaccess');
    // wc-registry.json must resolve relative to the user sites directory so that
    // site pages can preload it on the front-end; without this the browser fetch 404s
    @symlink('../../cores/' . $core . '/wc-registry.json', $userSitesDir . '/wc-registry.json');
    // the dependency graph sits beside the registry; each site links
    // _sites/{site}/wc-registry-graph.json -> ../../wc-registry-graph.json, so it
    // must exist here too or that link dangles and the browser gets a 403/404
    @symlink('../../cores/' . $core . '/wc-registry-graph.json', $userSitesDir . '/wc-registry-graph.json');
    // make a config directory
    @mkdir($userDir . '/_config', 0755, TRUE);
    @copy($userDir . '/system/boilerplate/systemsetup/userData.json', $userDir . '/_config/userData.json');
    @symlink('../../../_iamConfig/config.json', $userDir . '/_config/config.json');
    @symlink('../../../_iamConfig/.htaccess', $userDir . '/_config/.htaccess');
    @symlink('../../../_iamConfig/SALT.txt', $userDir . '/_config/SALT.txt');
    @symlink('../../../_iamConfig/my-custom-elements.js', $userDir . '/_config/my-custom-elements.js');
    @symlink('../../../_iamConfig/HAXcmsConfig.php', $userDir . '/_config/config.php');
    // make links between user sites and user directory
    // these must be relative
    @symlink('../../users_sites/' . $targetDir . '/_sites', $userDir . '/sites');
    @symlink('../../users_sites/' . $targetDir . '/_published', $userDir . '/published');
    @symlink('../../users_sites/' . $targetDir . '/_archived', $userDir . '/archived');
    @symlink('../../users_sites/' . $targetDir . '/gitlist', $userDir . '/gitlist');
    @symlink('../../users_sites/' . $targetDir . '/_sites', $userDir . '/_sites');
    @symlink('../../users_sites/' . $targetDir . '/_published', $userDir . '/_published');
    @symlink('../../users_sites/' . $targetDir . '/_archived', $userDir . '/_archived');
    // see if we can make the directory to start off
    while (FALSE !== ( $file = readdir($dir)) ) {
      if ($file != '.' && $file != '..' && $file != '_config' && $file != '_archived' && $file != '_sites' && $file != '_published' && $file != 'archived' && $file != 'sites' && $file != 'published') {
        @symlink('../../cores/' . $core . '/' . $file, $userDir . '/' . $file);
      }
    }
    closedir($dir);
  }
  /**
   * Callback for event: haxcms-skeleton-dirs
   * Inject shared organization skeleton directory into the directory search order.
   */
  public function injectSharedSkeletonDirectories(&$context) {
    if (!is_object($context)) {
      return;
    }
    if (!isset($context->directories) || !is_array($context->directories)) {
      $context->directories = array();
    }
    $sharedDir = IAM_ROOT . '/_iamConfig/skeletons';
    if (!is_dir($sharedDir)) {
      return;
    }
    $sharedDir = rtrim($sharedDir, '/');
    foreach ($context->directories as $existingDir) {
      if (is_string($existingDir) && rtrim($existingDir, '/') === $sharedDir) {
        return;
      }
    }
    $coreDir = null;
    if (
      isset($context->defaultDirectories) &&
      is_array($context->defaultDirectories) &&
      isset($context->defaultDirectories['core']) &&
      is_string($context->defaultDirectories['core'])
    ) {
      $coreDir = rtrim($context->defaultDirectories['core'], '/');
    }
    $nextDirs = array();
    $inserted = false;
    foreach ($context->directories as $dir) {
      if (
        !$inserted &&
        !is_null($coreDir) &&
        is_string($dir) &&
        rtrim($dir, '/') === $coreDir
      ) {
        $nextDirs[] = $sharedDir;
        $inserted = true;
      }
      $nextDirs[] = $dir;
    }
    if (!$inserted) {
      $nextDirs[] = $sharedDir;
    }
    $context->directories = $nextDirs;
  }
  /**
   * The page of a site someone signs in from, kept while they are at the
   * campus sign-in. Call once the session is open.
   * Security (SEC-REDIRECT): only a page of a site on this HAXiam, never an
   * address: a login link can't send someone to another host.
   */
  public static function rememberReturn($path) {
    unset($_SESSION['HAXIAM_RETURN']);
    if (
      is_string($path) &&
      strlen($path) <= 2000 &&
      preg_match('#^/([^/]+)/sites/[A-Za-z0-9._-]+(/[A-Za-z0-9._~%-]+)*/?$#D', $path, $found) === 1 &&
      self::isValidUserName($found[1]) &&
      preg_match('#(^|/)(\.|%2e){1,2}(/|$)#i', $path) !== 1
    ) {
      $_SESSION['HAXIAM_RETURN'] = $path;
    }
  }
  /**
   * Where someone who just signed in goes: the page they came from, once, or
   * their own space. Under iam, a site that isn't theirs sends them on to its
   * public address.
   */
  public static function takeReturn($user) {
    $path = isset($_SESSION['HAXIAM_RETURN']) && is_string($_SESSION['HAXIAM_RETURN']) ? $_SESSION['HAXIAM_RETURN'] : '';
    unset($_SESSION['HAXIAM_RETURN']);
    if ($path === '') {
      return $user;
    }
    list(, $owner, , $site) = explode('/', $path);
    // a site shared with them is in their own space, where they can edit it
    $theirs = realpath(IAM_ROOT . '/users_sites/' . $user . '/_sites/' . $site);
    if ($owner !== $user && $theirs !== false && $theirs === realpath(IAM_ROOT . '/users_sites/' . $owner . '/_sites/' . $site)) {
      $path = '/' . $user . substr($path, strlen('/' . $owner));
    }
    return ltrim($path, '/');
  }
  /**
   * Callback for event: haxcms-init
   * Init event for the entire HAXcms environment
   */
  public function HAXcmsInit(&$hax) {
    // a site's "Log in" link opens the campus sign-in and comes back
    // (haxtheweb/issues#2345); older cores have no such link
    if (is_object($hax) && property_exists($hax, 'signInAddress') && defined('IAM_PROTOCOL') && defined('IAM_BASE_DOMAIN')) {
      $hax->signInAddress = IAM_PROTOCOL . IAM_BASE_DOMAIN . '/login.php';
    }
    // load in core publishing data
    if (isset($hax->config->publishing) && file_exists(IAM_ROOT . '/_iamConfig/publishing.json')) {
      $publishingData = json_decode(
          file_get_contents(
              IAM_ROOT . '/_iamConfig/publishing.json'
          )
      );
      foreach ($publishingData as $name => $data) {
        $hax->config->publishing->{$name} = $data;
      }
    }
  }
  /**
   * Callback for event: haxcms-login-test
   * Respond to the event firing to test login
   */
  public function loginTest(&$usr) {
    // if we match the enterprise login to the user name in question we're good
    if ($this->enterprise->userVar == $usr->name) {
      $usr->grantAccess = true;
    }
  }
  /**
   * Callback for event: haxcms-validate-user
   * Validate that this user name matches the current one
   */
  public function validateUser(&$usr) {
    if ($this->enterprise->userVar == $usr->name) {
      $usr->grantAccess = true;
    }
  }
  /**
   * Callback for event: haxcms-jwt-get
   */
  public function getJwtUser(&$token) {
    if ($this->enterprise->userVar) {
      $token['user'] = $this->enterprise->userVar;
    }
  }
}
// weird but IAM self-invokes as there can only ever be one enterprise in a session
global $IAM;
$IAM = new IAM();