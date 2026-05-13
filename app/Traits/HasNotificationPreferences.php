<?php

namespace App\Traits;

/**
 * User model-д add хийх trait.
 *
 *   • notification_preferences JSON-ийг array болгож cast хийнэ
 *   • subject_expertise JSON
 *   • default тохиргоо буцаах helper
 *
 * Хэрэглэх:
 *   class User extends Authenticatable {
 *       use HasNotificationPreferences;
 *       // ...
 *   }
 */
trait HasNotificationPreferences
{
    /** Bootstrap-ийн үед автоматаар JSON cast нэмнэ. */
    protected function initializeHasNotificationPreferences(): void
    {
        $this->casts = array_merge($this->casts ?? [], [
            'notification_preferences' => 'array',
            'subject_expertise'        => 'array',
            'two_factor_enabled'       => 'boolean',
        ]);
    }

    /** Default notification preferences. */
    public function getDefaultNotificationPreferences(): array
    {
        return [
            'in_app'              => true,
            'email'               => true,
            'email_invitations'   => true,
            'email_reminders'     => true,
            'email_announcements' => true,
        ];
    }

    /** Тус preference-ийг шалгана. */
    public function wantsNotification(string $key): bool
    {
        $prefs = $this->notification_preferences ?? $this->getDefaultNotificationPreferences();
        return $prefs[$key] ?? true;
    }
}
