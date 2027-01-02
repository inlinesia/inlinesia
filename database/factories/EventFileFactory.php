<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventFile>
 */
class EventFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => null,
            'uploaded_by' => null,
            'title' => fake()->words(2, true),
            'original_name' => 'event-file.pdf',
            'path' => 'event-files/example/event-file.pdf',
        ];
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn (array $attributes): array => ['event_id' => $event->id]);
    }
}
