<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

test('pages render their title section in the document title', function () {
    $user = User::factory()->active()->create();

    $response = $this->actingAs($user)->get(route('wifi.settings'));

    $response->assertOk()
        ->assertSee('<title>'.__('Change your Wi-Fi').' - '.config('app.name', 'Wi-Fi Helper').'</title>', false);
});

test('pages without a title section fall back to the application name', function () {
    View::addLocation(resource_path('views'));
    Route::view('/_test/untitled', 'layouts.app');

    $response = $this->get('/_test/untitled');

    $response->assertOk()
        ->assertSee('<title>'.config('app.name', 'Laravel').'</title>', false);
});
