<?php

// Minimal civix-style helper (no other civix boilerplate is needed: mixins do the rest).

/**
 * The ExtensionUtil class provides small stubs for accessing resources of this extension.
 */
class CRM_Maildashboard_ExtensionUtil {
  const SHORT_NAME = 'maildashboard';
  const LONG_NAME = 'maildashboard';
  const CLASS_PREFIX = 'CRM_Maildashboard';

  /**
   * Translate a string using the extension's domain.
   */
  public static function ts($text, $params = []): string {
    if (!array_key_exists('domain', $params)) {
      $params['domain'] = [self::LONG_NAME, NULL];
    }
    return ts($text, $params);
  }

  public static function path($file = NULL): string {
    return __DIR__ . ($file === NULL ? '' : (DIRECTORY_SEPARATOR . $file));
  }

  public static function url($file = NULL): string {
    if ($file === NULL) {
      return rtrim(CRM_Core_Resources::singleton()->getUrl(self::LONG_NAME), '/');
    }
    return CRM_Core_Resources::singleton()->getUrl(self::LONG_NAME, $file);
  }

}

use CRM_Maildashboard_ExtensionUtil as E;

/**
 * (Delegated) Implements hook_civicrm_config().
 */
function _maildashboard_civix_civicrm_config($config = NULL): void {
  static $configured = FALSE;
  if ($configured) {
    return;
  }
  $configured = TRUE;
  $extRoot = __DIR__ . DIRECTORY_SEPARATOR;
  $include_path = $extRoot . PATH_SEPARATOR . get_include_path();
  set_include_path($include_path);
}

/**
 * (Delegated) Implements hook_civicrm_install().
 */
function _maildashboard_civix_civicrm_install(): void {
  _maildashboard_civix_civicrm_config();
}

/**
 * (Delegated) Implements hook_civicrm_enable().
 */
function _maildashboard_civix_civicrm_enable(): void {
  _maildashboard_civix_civicrm_config();
}

/**
 * Inserts a navigation menu item at a given path (civix helper).
 */
function _maildashboard_civix_insert_navigation_menu(&$menu, $path, $item) {
  if (empty($path)) {
    $menu[] = [
      'attributes' => array_merge([
        'label' => $item['name'] ?? NULL,
        'active' => 1,
      ], $item),
    ];
    return TRUE;
  }
  $found = FALSE;
  $path = explode('/', $path);
  $first = array_shift($path);
  foreach ($menu as $key => &$entry) {
    if ($entry['attributes']['name'] == $first) {
      if (!isset($entry['child'])) {
        $entry['child'] = [];
      }
      $found = _maildashboard_civix_insert_navigation_menu($entry['child'], implode('/', $path), $item);
    }
  }
  return $found;
}
