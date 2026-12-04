<?php

namespace Database\Factories;

use App\Models\CertificateBackground;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificateBackground>
 */
class CertificateBackgroundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'image_path' => 'certificate-backgrounds/'.$this->faker->uuid().'.png',
            'orientation' => 'landscape',
        ];
    }
}
