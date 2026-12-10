<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MessageSender;
use App\Models\Dialog;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Message> */
final class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dialog_id' => Dialog::factory(),
            'sender' => MessageSender::CLIENT,
            'body' => fake()->sentence(10),
            'sent_at' => now(),
        ];
    }

    public function fromClient(): static
    {
        return $this->state(['sender' => MessageSender::CLIENT]);
    }

    public function fromManager(): static
    {
        return $this->state(['sender' => MessageSender::MANAGER]);
    }
}
