<?php

return [
  // Mailings paused by the mail pause switch (CRM_Maildashboard_MailPause::pause()). Resume
  // only resumes these, so a mailing someone paused by hand stays paused.
  'maildashboard_paused_mailings' => [
    'group_name' => 'Mail Dashboard',
    'group' => 'maildashboard',
    'name' => 'maildashboard_paused_mailings',
    'type' => 'Array',
    'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
    'default' => [],
    'add' => '6.0',
    'title' => 'Mailings paused by the mail pause switch',
    'is_domain' => 1,
    'is_contact' => 0,
    'description' => 'Maintained by the "Pause all mail" button on the Mail Dashboard; do not edit by hand.',
  ],
  // Without batchreminders the reminder pause disables the "Send Scheduled Reminders" job;
  // remember whether we did, so resume only re-enables a job this switch disabled.
  'maildashboard_paused_reminder_job' => [
    'group_name' => 'Mail Dashboard',
    'group' => 'maildashboard',
    'name' => 'maildashboard_paused_reminder_job',
    'type' => 'Boolean',
    'default' => 0,
    'add' => '6.0',
    'title' => 'Reminder job disabled by the mail pause switch',
    'is_domain' => 1,
    'is_contact' => 0,
    'description' => 'Maintained by the mail pause switch; do not edit by hand.',
  ],
];
