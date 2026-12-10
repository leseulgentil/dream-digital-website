<?php

namespace App\Notifications;

use App\Models\ContactLead;
use App\Models\DataDeletionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerte interne : une nouvelle demande est arrivee. Volontairement sans aucune
 * saisie du visiteur (message, nom, entreprise : donnees personnelles, et texte
 * interprete en Markdown par le mail, donc lien cliquable injectable) : seulement
 * le type de demande et le lien qui ouvre la fiche dans l'admin.
 */
class NewInboxItemNotification extends Notification
{
    use Queueable;

    public function __construct(public Model $item)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->item instanceof DataDeletionRequest) {
            return (new MailMessage)
                ->subject('[Dream Digital] Demande de suppression des données ' . $this->item->reference)
                ->line('Une demande de suppression des données vient d’arriver.')
                ->line('Référence : ' . $this->item->reference)
                ->line('Échéance : ' . ($this->item->due_at?->format('d/m/Y') ?? 'non définie'))
                ->action('Ouvrir la demande', route('admin.data-deletion.show', $this->item));
        }

        /** @var ContactLead $lead */
        $lead = $this->item;

        return (new MailMessage)
            ->subject('[Dream Digital] Nouvelle demande : ' . $lead->formLabel('fr'))
            ->line('Une nouvelle demande vient d’arriver depuis le site.')
            ->line('Formulaire : ' . $lead->formLabel('fr'))
            ->action('Ouvrir la demande', route('admin.contact-leads.show', $lead));
    }
}
