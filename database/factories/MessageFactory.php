<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sender_id' => User::factory(),
            'receiver_id' => User::factory(),
            'parent_id' => null,
            'message' => fake()->sentence(),
            'attachment' => null,
            'attachment_type' => null,
            'original_name' => null,
            'is_read' => fake()->boolean(70),
        ];
    }

    public function read(): static
    {
        return $this->state(['is_read' => true]);
    }

    public function unread(): static
    {
        return $this->state(['is_read' => false]);
    }
}
