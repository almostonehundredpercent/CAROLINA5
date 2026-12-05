<?php

test('about and contact preserve their navigation and map while loading their own hero photos', function () {
    $this->get(route('about'))->assertOk()
        ->assertSee('about-header.webp', false)
        ->assertSee('href="'.route('rooms.index').'"', false)
        ->assertSee('Contact Carolina');

    $this->get(route('contact'))->assertOk()
        ->assertSee('contact-header.webp', false)
        ->assertSee('Carolina Air BnB — San Juan')
        ->assertSee('https://www.google.com/maps?q=13.3567576%2C123.7260803&output=embed', false)
        ->assertSee('Street View')->assertSee('Get directions');
});

test('sign-in keeps its form and describes the unchanged credentials error on both fields', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('signin-bg.webp', false)
        ->assertSee('method="POST" action="'.route('login.submit').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('class="password-toggle" type="button" aria-label="Show password" aria-pressed="false"', false)
        ->assertDontSee('aria-describedby="signin-error"', false);

    $this->from(route('login'))->post(route('login.submit'), [
        'email' => 'signin-check@example.test', 'password' => 'not-my-password',
    ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

    $response = $this->get(route('login'))->assertOk()
        ->assertSee('That email and password do not match an account.')
        ->assertSee('id="signin-error" role="alert"', false)
        ->assertSee('value="signin-check@example.test"', false);
    expect(substr_count($response->getContent(), 'aria-describedby="signin-error"'))->toBe(2);
});
