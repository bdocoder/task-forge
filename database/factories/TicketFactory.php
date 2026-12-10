<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(), '.'),
            'description' => fake()->text(255),
            'project_id' => Project::factory(),
            'author_id' => User::factory(),
            'type' => TicketType::BUG,
            'status' => TicketStatus::NOT_STARTED,
        ];
    }
}
