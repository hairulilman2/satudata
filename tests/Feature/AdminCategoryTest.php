<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['portal.allowed_emails' => ['@example.test']]);
});

it('reports when a category code is already in use', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    Category::query()->create([
        'code' => '001',
        'name' => 'Pemerintahan',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.categories.check-code', ['code' => '001']))
        ->assertOk()
        ->assertJsonPath('available', false);
});

it('reports an unused category code as available and ignores the category being edited', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create([
        'code' => '001',
        'name' => 'Pemerintahan',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.categories.check-code', ['code' => '002']))
        ->assertOk()
        ->assertJsonPath('available', true);

    $this->getJson(route('admin.categories.check-code', [
        'code' => '001',
        'ignore' => $category->id,
    ]))
        ->assertOk()
        ->assertJsonPath('available', true);
});

it('forbids operators from checking category codes', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)
        ->getJson(route('admin.categories.check-code', ['code' => '001']))
        ->assertForbidden();
});
