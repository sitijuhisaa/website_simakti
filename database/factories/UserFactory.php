<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
   
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $roles = ['admin', 'koordinator_prodi', 'dosen'];
        $role = $this->faker->randomElement($roles);
        
        return [
            'nip_nim' => $this->generateNipNim($role),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => $role,
            'is_default_password' => true,
            'password_changed_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    private function generateNipNim(string $role): string
    {
        $prefix = match($role) {
            'admin' => 'ADM',
            'koordinator_prodi' => 'KPR', 
            'dosen' => 'DSN',
            default => 'USR'
        };
        
        return $prefix . $this->faker->unique()->numberBetween(1000, 9999);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'nip_nim' => $this->generateNipNim('admin'),
        ]);
    }

    public function koordinatorProdi(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'koordinator_prodi',
            'nip_nim' => $this->generateNipNim('koordinator_prodi'),
        ]);
    }

    public function dosen(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'dosen',
            'nip_nim' => $this->generateNipNim('dosen'),
        ]);
    }

    public function passwordChanged(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default_password' => false,
            'password_changed_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
        ]);
    }

    public function withDefaultPassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default_password' => true,
            'password_changed_at' => null,
        ]);
    }

    public function withPassword(string $password): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => Hash::make($password),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}