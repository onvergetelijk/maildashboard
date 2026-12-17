<?php

namespace Civi\Api4\Action\MailPause;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * MailPause.status - see CRM_Maildashboard_MailPause::status().
 */
class Status extends AbstractAction {

  public function _run(Result $result) {
    $result[] = \CRM_Maildashboard_MailPause::status();
  }

}
