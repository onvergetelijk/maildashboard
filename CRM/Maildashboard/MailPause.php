<?php

use Civi\Api4\Job;
use Civi\Api4\MailingJob;

/**
 * Mail pause: one switch for the mail queue (scheduled reminders and CiviMail mailings).
 *
 * pause():
 *   - Reminders: with the batchreminders extension, its pause switch (batchreminders_paused);
 *     the running batch is aborted and batchreminders puts those recipients back in the queue.
 *     Without it, the scheduled job "Send Scheduled Reminders" is disabled (takes effect from
 *     the next cron run) and we remember that we did.
 *   - Mailings: every mailing with a scheduled or running job is paused with core
 *     CRM_Mailing_BAO_MailingJob::pause(); the batch being sent finishes, the rest stays queued.
 *     The paused mailing IDs are remembered in maildashboard_paused_mailings.
 * resume(): resumes only what pause() paused; a mailing someone paused by hand stays paused.
 *
 * Mail sent directly (not via a queue), such as a confirmation after a form, is not affected.
 */
class CRM_Maildashboard_MailPause {

  const SETTING_MAILINGS = 'maildashboard_paused_mailings';
  const SETTING_JOB = 'maildashboard_paused_reminder_job';

  /**
   * @return array ['reminders_paused' => bool, 'reminder_pause_via' => 'batchreminders'|'job',
   *                'mailings_paused_by_switch' => int[], 'mailings_paused' => int[], 'mailings_active' => int[]]
   */
  public static function status(): array {
    return [
      'reminders_paused' => self::remindersPaused(),
      'reminder_pause_via' => maildashboard_has_batchreminders() ? 'batchreminders' : 'job',
      'mailings_paused_by_switch' => self::remembered(),
      'mailings_paused' => self::mailingsWithJobStatus(['Paused']),
      'mailings_active' => self::mailingsWithJobStatus(['Scheduled', 'Running']),
    ];
  }

  /**
   * @return array status() afterwards, plus 'paused_now' => int[]
   */
  public static function pause(): array {
    if (maildashboard_has_batchreminders()) {
      Civi::settings()->set('batchreminders_paused', TRUE);
    }
    else {
      $jobs = self::reminderJobs(TRUE);
      if ($jobs) {
        Job::update(FALSE)->addWhere('id', 'IN', $jobs)->addValue('is_active', FALSE)->execute();
        Civi::settings()->set(self::SETTING_JOB, TRUE);
      }
    }

    $now = self::mailingsWithJobStatus(['Scheduled', 'Running']);
    foreach ($now as $mailingId) {
      CRM_Mailing_BAO_MailingJob::pause($mailingId);
    }
    Civi::settings()->set(self::SETTING_MAILINGS, array_values(array_unique(array_merge(self::remembered(), $now))));

    Civi::log()->info('maildashboard: mail pause ON; mailings paused: ' . (implode(', ', $now) ?: 'none'));
    return self::status() + ['paused_now' => $now];
  }

  /**
   * @return array status() afterwards, plus 'resumed_now' => int[]
   */
  public static function resume(): array {
    $resume = array_values(array_intersect(self::remembered(), self::mailingsWithJobStatus(['Paused'])));
    foreach ($resume as $mailingId) {
      CRM_Mailing_BAO_MailingJob::resume($mailingId);
    }
    Civi::settings()->set(self::SETTING_MAILINGS, []);

    if (maildashboard_has_batchreminders()) {
      Civi::settings()->set('batchreminders_paused', FALSE);
    }
    if (Civi::settings()->get(self::SETTING_JOB)) {
      $jobs = self::reminderJobs(FALSE);
      if ($jobs) {
        Job::update(FALSE)->addWhere('id', 'IN', $jobs)->addValue('is_active', TRUE)->execute();
      }
      Civi::settings()->set(self::SETTING_JOB, FALSE);
    }

    Civi::log()->info('maildashboard: mail pause OFF; mailings resumed: ' . (implode(', ', $resume) ?: 'none'));
    return self::status() + ['resumed_now' => $resume];
  }

  public static function remindersPaused(): bool {
    if (maildashboard_has_batchreminders()) {
      return _batchreminders_paused();
    }
    return (bool) Civi::settings()->get(self::SETTING_JOB);
  }

  /**
   * Non-test mailing IDs with at least one job in one of these statuses.
   *
   * @return int[]
   */
  public static function mailingsWithJobStatus(array $statuses): array {
    $ids = MailingJob::get(FALSE)
      ->addSelect('mailing_id')
      ->addWhere('is_test', '=', FALSE)
      ->addWhere('status:name', 'IN', $statuses)
      ->execute()
      ->column('mailing_id');
    $ids = array_values(array_unique(array_map('intval', $ids)));
    sort($ids);
    return $ids;
  }

  /**
   * IDs of the "Send Scheduled Reminders" scheduled jobs in the given active state.
   *
   * @return int[]
   */
  private static function reminderJobs(bool $active): array {
    return Job::get(FALSE)
      ->addSelect('id')
      ->addWhere('api_entity', '=', 'Job')
      ->addWhere('api_action', '=', 'send_reminder')
      ->addWhere('is_active', '=', $active)
      ->execute()
      ->column('id');
  }

  /**
   * @return int[]
   */
  private static function remembered(): array {
    $value = Civi::settings()->get(self::SETTING_MAILINGS);
    return is_array($value) ? array_values(array_map('intval', $value)) : [];
  }

}
