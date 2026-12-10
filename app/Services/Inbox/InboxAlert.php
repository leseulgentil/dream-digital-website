<?php

namespace App\Services\Inbox;

use App\Models\ContactLead;
use App\Notifications\NewInboxItemNotification;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Throwable;

class InboxAlert
{
    /** @return list<string> */
    public static function recipients(): array
    {
        $raw = (string) (SiteSettings::get('inbox.alert_emails') ?: config('dream-digital.inbox.alert_emails', ''));

        return collect(preg_split('/[\s,;]+/', $raw) ?: [])
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    public static function enabled(): bool
    {
        return SiteSettings::bool('inbox.alert_enabled', true) && self::recipients() !== [];
    }

    /** Envoie l'alerte apres la reponse HTTP : le visiteur n'attend jamais le mail. */
    public static function queue(Model $item): void
    {
        if ($item instanceof ContactLead && $item->status === ContactLead::STATUS_SPAM) {
            return;
        }

        if (! self::enabled()) {
            return;
        }

        $recipients = self::recipients();
        dispatch(function () use ($item, $recipients): void {
            try {
                Notification::route('mail', $recipients)->notify(new NewInboxItemNotification($item));
            } catch (Throwable $exception) {
                report($exception);
            }
        })->afterResponse();
    }
}
