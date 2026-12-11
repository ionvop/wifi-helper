<?php

use App\Exceptions\GenieAcsException;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Route;

test('forbidden responses render a generic page', function () {
    Route::get('/test/forbidden', fn () => abort(403))->name('test.forbidden');

    $this->get('/test/forbidden')
        ->assertForbidden()
        ->assertSee('Access denied')
        ->assertDontSee('Stack trace')
        ->assertDontSee('/test/forbidden');
});

test('not found responses render a generic page', function () {
    Route::get('/test/missing', fn () => abort(404))->name('test.missing');

    $this->get('/test/missing')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertDontSee('Stack trace')
        ->assertDontSee('/test/missing');
});

test('server errors render a generic page without stack traces', function () {
    Route::get('/test/error', fn () => abort(500))->name('test.error');

    $this->get('/test/error')
        ->assertInternalServerError()
        ->assertSee('Something went wrong')
        ->assertDontSee('Stack trace')
        ->assertDontSee('/test/error');
});

test('missing csrf token returns 419 with a generic page', function () {
    $this->app->detectEnvironment(fn () => 'production');
    $this->withMiddleware(PreventRequestForgery::class);

    $this->withSession(['_token' => 'stale-token'])
        ->post(route('login'), [
            '_token' => 'different-token',
            'identity' => 'customer',
            'password' => 'password',
        ])
        ->assertStatus(419)
        ->assertSee('Page expired')
        ->assertDontSee('Stack trace')
        ->assertDontSee('csrf_token');
});

test('genieacs exceptions do not expose infrastructure details', function () {
    Route::get('/test/genieacs', function () {
        $response = new Response(new Psr7Response(500, [], 'https://acs.internal:7557 password=secret device=serial-123'));

        throw new GenieAcsException(previous: new RequestException($response, 'Client error'));
    })->name('test.genieacs');

    $this->get('/test/genieacs')
        ->assertInternalServerError()
        ->assertSee('Something went wrong')
        ->assertDontSee('https://acs.internal')
        ->assertDontSee('password=secret')
        ->assertDontSee('serial-123')
        ->assertDontSee('Client error')
        ->assertDontSee('Stack trace');
});

test('genieacs exceptions render generic json for json requests', function () {
    Route::get('/test/genieacs-json', function () {
        throw new GenieAcsException(previous: new ConnectionException('https://acs.internal password=secret'));
    })->name('test.genieacs.json');

    $this->getJson('/test/genieacs-json')
        ->assertInternalServerError()
        ->assertJson(['message' => 'The router management service is temporarily unavailable.'])
        ->assertDontSee('https://acs.internal')
        ->assertDontSee('password=secret');
});
