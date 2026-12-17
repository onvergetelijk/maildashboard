<?php

use CRM_Maildashboard_ExtensionUtil as E;

/**
 * Mail Dashboard: the mail queue at a glance, in two tabs.
 *
 *   Reminders: scheduled reminders waiting in civicrm_action_log (action_date_time IS NULL),
 *              recently sent and failed, sending rate and ETA, and reminders whose own copy
 *              of the text differs from their message template (core sends that copy).
 *   Mailings:  CiviMail mailings that are scheduled, running, paused or completed in the last
 *              24 hours, with progress, rate and ETA. Per-mailing pause/resume links to the
 *              core form civicrm/mailing/action.
 *
 * With the batchreminders extension the page also shows its batch size, the allocation of the
 * next run and its pause state. Other extensions can add cards, columns and warnings by
 * listening to "civi.maildashboard.build" (a GenericHookEvent with 'dashboard' by reference;
 * see README.md).
 *
 * URL: civicrm/maildashboard
 */
class CRM_Maildashboard_Page_Dashboard extends CRM_Core_Page {

  public function run(): void {
    CRM_Utils_System::setTitle(ts('Mail Dashboard', ['domain' => E::LONG_NAME]));

    if (!CRM_Core_Permission::check('administer CiviCRM')) {
      CRM_Utils_System::permissionDenied();
      return;
    }

    $hasEngine = maildashboard_has_batchreminders();
    $mailPause = CRM_Maildashboard_MailPause::status();

    $dashboard = [
      'has_batchreminders' => $hasEngine,
      'mail_pause' => $mailPause,
      'mail_pause_on' => $mailPause['reminders_paused'] || !empty($mailPause['mailings_paused_by_switch']),
      'reminders' => self::reminderData($hasEngine, $mailPause['reminders_paused']),
      'mailings' => self::mailingData(),
      // Extension points (filled by listeners of civi.maildashboard.build):
      'reminder_cards' => [],
      'mailing_cards' => [],
      'reminder_columns' => [],
      'warnings' => [],
    ];

    \Civi::dispatcher()->dispatch('civi.maildashboard.build', \Civi\Core\Event\GenericHookEvent::create([
      'dashboard' => &$dashboard,
    ]));

    $this->assign('dashboard', $dashboard);
    $this->assign('mailPauseMailingIds', implode(', ', $mailPause['mailings_paused_by_switch']));
    $this->assign('now', date('Y-m-d H:i:s'));

    parent::run();
  }

  /**
   * Reminders tab.
   */
  private static function reminderData(bool $hasEngine, bool $paused): array {
    $lastSent = CRM_Core_DAO::singleValueQuery(
      'SELECT MAX(action_date_time) FROM civicrm_action_log WHERE action_date_time IS NOT NULL AND is_error = 0'
    );
    $minutesAgo = $lastSent ? (int) round((time() - strtotime($lastSent)) / 60) : NULL;

    // Queue per schedule.
    $dao = CRM_Core_DAO::executeQuery("
      SELECT S.id, S.title, S.is_active, S.start_action_unit, S.start_action_offset, S.entity_value,
             S.msg_template_id, T.msg_title, COUNT(L.id) AS pending, MIN(L.id) AS oldest_id
      FROM   civicrm_action_log L
      JOIN   civicrm_action_schedule S ON S.id = L.action_schedule_id
      LEFT   JOIN civicrm_msg_template T ON T.id = S.msg_template_id
      WHERE  L.action_date_time IS NULL
      GROUP  BY S.id
    ");
    $allocation = ($hasEngine && function_exists('_batchreminders_build_allocation')) ? _batchreminders_build_allocation() : NULL;
    $unitDays = ['hour' => 1 / 24, 'day' => 1, 'week' => 7, 'month' => 30, 'year' => 365];

    $rows = [];
    $totalPending = 0;
    while ($dao->fetch()) {
      $unit = (string) ($dao->start_action_unit ?: 'day');
      $offset = (int) ($dao->start_action_offset ?? 0);
      $pending = (int) $dao->pending;
      $totalPending += $pending;
      $rows[] = [
        'id' => (int) $dao->id,
        'title' => (string) $dao->title,
        'is_active' => (bool) $dao->is_active,
        'template_id' => $dao->msg_template_id !== NULL ? (int) $dao->msg_template_id : NULL,
        'template_title' => (string) ($dao->msg_title ?? ''),
        'offset_label' => $offset . ' ' . $unit,
        'offset_days' => $offset * ($unitDays[$unit] ?? 1),
        'entity_value' => (string) $dao->entity_value,
        'oldest_id' => (int) $dao->oldest_id,
        'pending' => $pending,
        'next_run' => $allocation === NULL ? NULL : (int) ($allocation[(int) $dao->id] ?? 0),
        'blocked' => FALSE,
        'extra' => [],
      ];
    }
    // Longest lead time first (the order batchreminders sends in), then by ID.
    usort($rows, fn($a, $b) => [$b['offset_days'], $a['id']] <=> [$a['offset_days'], $b['id']]);

    // Recently sent and failed, per schedule (last 3 hours).
    $dao = CRM_Core_DAO::executeQuery("
      SELECT S.id, S.title, SUM(L.is_error = 0) AS sent, SUM(L.is_error = 1) AS failed,
             MAX(CASE WHEN L.is_error = 0 THEN L.action_date_time END) AS last_sent
      FROM   civicrm_action_log L
      JOIN   civicrm_action_schedule S ON S.id = L.action_schedule_id
      WHERE  L.action_date_time >= NOW() - INTERVAL 3 HOUR
      GROUP  BY S.id
      ORDER  BY last_sent DESC
    ");
    $recent = [];
    while ($dao->fetch()) {
      $recent[] = [
        'id' => (int) $dao->id,
        'title' => (string) $dao->title,
        'sent' => (int) $dao->sent,
        'failed' => (int) $dao->failed,
        'last_sent' => $dao->last_sent,
      ];
    }

    // ETA from the actual rate of the last 6 hours, counting only active minutes: gaps longer
    // than 10 minutes between two sending minutes are a pause or a stopped cron, not throughput.
    $dao = CRM_Core_DAO::executeQuery("
      SELECT DATE_FORMAT(action_date_time, '%Y-%m-%d %H:%i:00') AS minute, COUNT(*) AS n
      FROM   civicrm_action_log
      WHERE  action_date_time >= NOW() - INTERVAL 6 HOUR
      GROUP  BY minute ORDER BY minute
    ");
    $processed = 0;
    $activeMinutes = 0.0;
    $previous = NULL;
    while ($dao->fetch()) {
      $t = strtotime($dao->minute);
      $processed += (int) $dao->n;
      if ($previous !== NULL && ($t - $previous) / 60 <= 10) {
        $activeMinutes += ($t - $previous) / 60;
      }
      $previous = $t;
    }
    $rate = $activeMinutes > 0 ? $processed / $activeMinutes : 0.0;
    if ($totalPending === 0) {
      $eta = ['status' => 'empty'];
    }
    elseif ($paused) {
      $eta = ['status' => 'paused'];
    }
    elseif ($rate <= 0) {
      $eta = ['status' => 'unknown'];
    }
    else {
      $minutes = (int) ceil($totalPending / $rate);
      $eta = [
        'status' => 'estimate',
        'time' => date('Y-m-d H:i', time() + $minutes * 60),
        'label' => self::durationLabel($minutes),
      ];
    }

    // Active reminders whose own copy of the text differs from their message template.
    $drift = CRM_Core_DAO::executeQuery("
      SELECT S.id, S.title
      FROM   civicrm_action_schedule S
      JOIN   civicrm_msg_template    M ON M.id = S.msg_template_id
      WHERE  S.is_active = 1
      AND    ( NOT (BINARY S.body_html <=> BINARY M.msg_html)
            OR NOT (BINARY S.body_text <=> BINARY M.msg_text) )
      ORDER  BY S.id
    ")->fetchAll();

    return [
      'paused' => $paused,
      'last_sent' => $lastSent,
      'minutes_ago' => $minutesAgo,
      'batch_size' => $hasEngine && function_exists('_batchreminders_batch_size') ? _batchreminders_batch_size() : NULL,
      'total_pending' => $totalPending,
      'rows' => $rows,
      'recent' => $recent,
      'rate_per_minute' => round($rate, 1),
      'eta' => $eta,
      'template_drift' => $drift,
    ];
  }

  /**
   * Mailings tab: mailings that are scheduled, running, paused or completed in the last
   * 24 hours (test mailings excluded).
   */
  private static function mailingData(): array {
    $dao = CRM_Core_DAO::executeQuery("
      SELECT m.id, m.name, m.subject,
             -- Status from the jobs, not civicrm_mailing.status: that column can lag behind.
             CASE WHEN SUM(j.status = 'Running')   > 0 THEN 'Running'
                  WHEN SUM(j.status = 'Paused')    > 0 THEN 'Paused'
                  WHEN SUM(j.status = 'Scheduled') > 0 THEN 'Scheduled'
                  WHEN SUM(j.status = 'Complete')  > 0 THEN 'Complete'
                  ELSE 'Canceled' END AS status,
             MIN(j.scheduled_date) AS scheduled, MAX(j.end_date) AS completed
      FROM   civicrm_mailing     m
      JOIN   civicrm_mailing_job j ON j.mailing_id = m.id AND j.is_test = 0
      GROUP  BY m.id
      HAVING SUM(j.status IN ('Scheduled','Running','Paused')) > 0
          OR MAX(j.end_date) >= NOW() - INTERVAL 24 HOUR
      ORDER  BY scheduled
    ");

    $rows = [];
    $lastDelivery = NULL;
    while ($dao->fetch()) {
      $id = (int) $dao->id;
      $p = [1 => [$id, 'Integer']];
      $count = fn(string $table, string $extra = '') => (int) CRM_Core_DAO::singleValueQuery("
        SELECT COUNT(*) FROM {$table} e
        JOIN civicrm_mailing_event_queue q ON q.id = e.event_queue_id
        JOIN civicrm_mailing_job j ON j.id = q.job_id
        WHERE j.mailing_id = %1 AND j.is_test = 0 {$extra}", $p);

      $recipients = (int) CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM civicrm_mailing_recipients WHERE mailing_id = %1', $p);
      $queued = (int) CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM civicrm_mailing_event_queue q JOIN civicrm_mailing_job j ON j.id = q.job_id WHERE j.mailing_id = %1 AND j.is_test = 0', $p);
      $delivered = $count('civicrm_mailing_event_delivered');
      $bounces = $count('civicrm_mailing_event_bounce');
      $last15 = $count('civicrm_mailing_event_delivered', 'AND e.time_stamp >= NOW() - INTERVAL 15 MINUTE');
      $last = CRM_Core_DAO::singleValueQuery('SELECT MAX(e.time_stamp) FROM civicrm_mailing_event_delivered e JOIN civicrm_mailing_event_queue q ON q.id = e.event_queue_id JOIN civicrm_mailing_job j ON j.id = q.job_id WHERE j.mailing_id = %1 AND j.is_test = 0', $p);
      if ($last && ($lastDelivery === NULL || $last > $lastDelivery)) {
        $lastDelivery = $last;
      }

      $total = max($recipients, $queued);
      $remaining = max(0, $total - $delivered - $bounces);
      $rate = round($last15 / 15, 1);
      $eta = NULL;
      if ($dao->status === 'Running' && $remaining > 0 && $rate > 0) {
        $eta = date('Y-m-d H:i', time() + (int) ceil($remaining / $rate) * 60);
      }

      $rows[] = [
        'id' => $id,
        'name' => (string) $dao->name,
        'subject' => (string) $dao->subject,
        'status' => (string) $dao->status,
        'scheduled' => $dao->scheduled ? substr($dao->scheduled, 0, 16) : '',
        'completed' => $dao->completed ? substr($dao->completed, 0, 16) : '',
        'total' => $total,
        'delivered' => $delivered,
        'bounces' => $bounces,
        'remaining' => $remaining,
        'percent' => $total > 0 ? (int) floor(100 * ($delivered + $bounces) / $total) : 0,
        'rate' => $rate,
        'eta' => $eta,
        'can_pause' => in_array($dao->status, ['Scheduled', 'Running'], TRUE),
        'can_resume' => $dao->status === 'Paused',
      ];
    }

    $batch = (int) Civi::settings()->get('mailerBatchLimit');
    return [
      'rows' => $rows,
      'batch' => $batch,
      'throttle_ms' => (int) round(((int) Civi::settings()->get('mailThrottleTime')) / 1000),
      'last_delivery' => $lastDelivery,
      'count_active' => count(array_filter($rows, fn($r) => in_array($r['status'], ['Scheduled', 'Running'], TRUE))),
      'count_paused' => count(array_filter($rows, fn($r) => $r['status'] === 'Paused')),
    ];
  }

  public static function durationLabel(int $minutes): string {
    return $minutes < 60 ? "{$minutes} min" : sprintf('%dh %02dmin', intdiv($minutes, 60), $minutes % 60);
  }

}
