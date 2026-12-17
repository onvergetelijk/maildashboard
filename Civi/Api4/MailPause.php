<?php

namespace Civi\Api4;

/**
 * MailPause: one switch for the mail queue (scheduled reminders and CiviMail mailings).
 *
 * cv api4 MailPause.status | MailPause.pause | MailPause.resume
 * Logic: CRM_Maildashboard_MailPause.
 *
 * @searchable none
 * @package Civi\Api4
 */
class MailPause extends Generic\AbstractEntity {

  public static function status($checkPermissions = TRUE) {
    return (new Action\MailPause\Status(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function pause($checkPermissions = TRUE) {
    return (new Action\MailPause\Pause(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function resume($checkPermissions = TRUE) {
    return (new Action\MailPause\Resume(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function getFields($checkPermissions = TRUE) {
    return (new Generic\BasicGetFieldsAction(__CLASS__, __FUNCTION__, function() {
      return [];
    }))->setCheckPermissions($checkPermissions);
  }

  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['administer CiviCRM'],
    ];
  }

}
