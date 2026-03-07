<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

it('validates photo upload accepts valid jpg file', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('photo.jpg', 640, 480)->size(5000);

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertSuccessful();
});

it('validates photo upload accepts valid png file', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('photo.png', 640, 480)->size(5000);

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertSuccessful();
});

it('validates photo upload accepts valid webp file', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('photo.webp', 640, 480)->size(5000);

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertSuccessful();
});

it('rejects files larger than 10MB', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('photo.jpg', 640, 480)->size(11000);

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('photo');
});

it('rejects non-image files', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('photo');
});

it('rejects files with invalid mime types', function () {
    $user = User::factory()->create();
    $file = UploadedFile::fake()->image('animation.gif', 640, 480)->size(1000);

    $response = $this->actingAs($user)
        ->postJson(route('test.photo-upload'), ['photo' => $file]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('photo');
});
