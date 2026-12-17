<?php

namespace Civi\Api4\Action\MailPause;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * MailPause.resume - see CRM_Maildashboard_MailPause::resume().
 */
class Resume extends AbstractAction {

  public function _run(Result $result) {
    $result[] = \CRM_Maildashboard_MailPause::resume();
  }

}
