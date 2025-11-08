<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssigned extends Notification
{
    use Queueable;

    protected $ticket;

    /**
     * Create a new notification instance.
     */
    public function __construct($ticket)
    {
        $this->ticket = $ticket;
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
        return (new MailMessage)
            ->subject('New Ticket Assigned: ' . $this->ticket->title)
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('You have been assigned a new ticket.')
            ->line('**Ticket Details:**')
            ->line('Title: ' . $this->ticket->title)
            ->line('Type: ' . ucfirst($this->ticket->type))
            ->line('Priority: ' . ucfirst($this->ticket->priority))
            ->line('Project: ' . ($this->ticket->project ? $this->ticket->project->name : 'No Project'))
            ->line('Description: ' . ($this->ticket->description ?: 'No description'))
            ->line('Due Date: ' . ($this->ticket->due_date ? $this->ticket->due_date->format('M d, Y') : 'No due date'))
            ->action('View Ticket', url('/ticket/' . $this->ticket->id))
            ->line('Please start working on this ticket as soon as possible.')
            ->salutation('Regards, TTMS Team');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
