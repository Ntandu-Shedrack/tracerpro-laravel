<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitation extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public Invitation $invitation)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->invitation->organization;
        $frontendUrl = config('app.frontend_url') ?? env('FRONTEND_URL', 'http://localhost:3000');
        $acceptUrl = rtrim($frontendUrl, '/').'/invitations/'.$this->invitation->token;

        return (new MailMessage)
            ->subject('Invitation to join '.$organization->name)
            ->greeting('Hello!')
            ->line('You have been invited to join the organization **'.$organization->name.'** as a **'.$this->invitation->role->value.'**.')
            ->line('To accept this invitation, please click the button below:')
            ->action('Accept Invitation', $acceptUrl)
            ->line('If you did not expect this invitation, no further action is required.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invitation_id' => $this->invitation->id,
            'organization_name' => $this->invitation->organization->name,
            'role' => $this->invitation->role->value,
        ];
    }
}
