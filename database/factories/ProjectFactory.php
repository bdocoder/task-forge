<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(2), '.'),
            'owner_id' => User::factory(),
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Project $project) {
            $project->addMember($project->owner_id);
        });
    }
}
