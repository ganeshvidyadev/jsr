<?php

namespace Database\Seeders;

use App\Enums\BookingMailEvent;
use App\Models\CommunicationTemplate;
use Illuminate\Database\Seeder;

class CommunicationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (BookingMailEvent::cases() as $event) {
            CommunicationTemplate::query()->updateOrCreate(
                ['key' => $event->value],
                [
                    'name' => $event->label(),
                    'category' => 'booking_workflow',
                    'audience' => $event->audience(),
                    'subject' => $event->defaultSubject(),
                    'body_html' => $event->defaultBodyHtml(),
                    'variables' => $event->variables(),
                    'is_active' => true,
                ]
            );
        }
    }
}
