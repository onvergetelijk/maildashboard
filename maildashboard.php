<?php

require_once 'maildashboard.civix.php';

use CRM_Maildashboard_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 */
function maildashboard_civicrm_config(&$config): void {
  _maildashboard_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 */
function maildashboard_civicrm_install(): void {
  _maildashboard_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 */
function maildashboard_civicrm_enable(): void {
  _maildashboard_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_navigationMenu().
 *
 * Administer > CiviMail > Mail Dashboard.
 */
function maildashboard_civicrm_navigationMenu(&$menu): void {
  _maildashboard_civix_insert_navigation_menu($menu, 'Administer/CiviMail', [
    'label' => E::ts('Mail Dashboard'),
    'name' => 'maildashboard',
    'url' => 'civicrm/maildashboard?reset=1',
    'permission' => 'administer CiviCRM',
    'operator' => 'OR',
    'separator' => 0,
  ]);
}

/**
 * Whether the batchreminders extension (batch size, pause switch) is available.
 */
function maildashboard_has_batchreminders(): bool {
  return function_exists('_batchreminders_paused');
}
