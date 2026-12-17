# Mail Dashboard

One page to watch the CiviCRM **mail queue** and one switch to pause it.

The mail queue is everything that waits in a queue and is sent by cron in batches:
**scheduled reminders** (transactional or not) and **CiviMail mailings**. Mail sent directly,
such as a confirmation after a form, does not go through a queue and is not affected.

URL: `civicrm/maildashboard` (Administer > CiviMail > Mail Dashboard). Permission: *administer CiviCRM*.

## Tabs

- **Reminders**: what waits per scheduled reminder, what was sent and what failed in the last
  3 hours, the sending rate and ETA, and a *Template sync* check: a reminder sends its own copy of
  the text (`body_html`/`body_text`), not its message template, so after editing a template the old
  text keeps going out until that copy is updated.
- **Mailings**: CiviMail mailings that are scheduled, running, paused or completed in the last
  24 hours, with progress, bounces, rate and ETA. Pause/Resume per mailing opens the core form
  (`civicrm/mailing/action`). Batching is core (`mailerBatchLimit`, `mailThrottleTime`).

## Pause all mail

API4 `MailPause` (`status`, `pause`, `resume`), also behind the button on the page:

```sh
cv api4 MailPause.status
cv api4 MailPause.pause
cv api4 MailPause.resume
```

- **Mailings**: every mailing with a scheduled or running job is paused with core
  `CRM_Mailing_BAO_MailingJob::pause()`. The batch being sent finishes; the rest stays queued.
  Resume only resumes the mailings this switch paused (setting `maildashboard_paused_mailings`),
  so a mailing paused by hand stays paused.
- **Reminders**:
  - with the [batchreminders](https://github.com/onvergetelijk/batchreminders) extension: its pause
    switch. Reminders stop immediately; aborted recipients are put back in the queue by batchreminders.
  - without it: the scheduled job *Send Scheduled Reminders* is disabled (takes effect from the next
    cron run) and re-enabled on resume, only if this switch disabled it.

## Works with or without batchreminders

Without batchreminders everything above works, except the batch size, the allocation of the next run
and the batchreminders pause switch. With it, those appear automatically.

## Extending

Listen to `civi.maildashboard.build` (a `GenericHookEvent` with `dashboard` by reference) to add:

- `reminder_cards[]` / `mailing_cards[]`: `['title' => ..., 'value' => ..., 'sub' => ..., 'status' => 'ok'|'warn'|'', 'tooltip' => ...]`
- `reminder_columns[key] = label`, and per row `reminders.rows[i].extra[key]`
- `reminders.rows[i].blocked = TRUE` to mark a reminder as blocked
- `warnings[]`: messages shown at the top

## Translation

English strings with a Dutch translation in `l10n/nl_NL/LC_MESSAGES/maildashboard.po`. Every `{ts}`
carries an explicit `domain='maildashboard'`: on CiviCRM 6.21.0 to 6.21.2 `{crmScope}` did not reach
`{ts}` (fixed in 6.21.3, civicrm/civicrm-core#38573).
