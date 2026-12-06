<?php

namespace Database\Factories;

use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Models\CommunicationMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunicationMessage>
 */
class CommunicationMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'direction' => MessageDirection::Inbound,
            'message_uid' => (string) fake()->unique()->numberBetween(1, 999999),
            'message_id' => '<'.fake()->uuid().'@mail.example.com>',
            'from_email' => fake()->safeEmail(),
            'from_name' => fake()->name(),
            'to' => [config('mail.from.address')],
            'subject' => fake()->sentence(5),
            'body_text' => fake()->paragraph(),
            'is_read' => false,
            'status' => MessageStatus::Received,
            'received_at' => now(),
        ];
    }

    public function read(): static
    {
        return $this->state(['is_read' => true]);
    }

    public function outbound(): static
    {
        return $this->state(fn (): array => [
            'direction' => MessageDirection::Outbound,
            'message_uid' => null,
            'message_id' => null,
            'from_email' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'to' => [fake()->safeEmail()],
            'is_read' => true,
            'status' => MessageStatus::Sent,
            'sent_at' => now(),
            'received_at' => null,
        ]);
    }
}
