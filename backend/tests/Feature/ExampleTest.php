<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('el ping responde sin revelar la versión de PHP', function () {
    $this->getJson('/api/ping')
        ->assertOk()
        ->assertJsonPath('pong', true)
        ->assertJsonMissingPath('php');
});
