<?php

beforeEach(fn () => config(['app.url' => 'https://script.example.com']));

test('behind a proxy that is not trusted everything is https', function () {
    $this->get('http://script.example.com/')->assertRedirect('https://script.example.com/login');
    $this->get('http://script.example.com/login')->assertOk()->assertCookie('XSRF-TOKEN');

    expect(collect($this->get('http://script.example.com/login')->headers->getCookies())->every->isSecure())->toBeTrue();
});

test('what the proxy says makes no difference', function () {
    $this->withHeader('X-Forwarded-Proto', 'http')->get('http://script.example.com/')->assertRedirect('https://script.example.com/login');
});

test('another address stays as it is', function () {
    $this->get('http://192.168.1.10:8080/')->assertRedirect('http://192.168.1.10:8080/login');
});

test('without https in the address nothing changes', function () {
    config(['app.url' => 'http://script.example.com']);

    $this->get('http://script.example.com/')->assertRedirect('http://script.example.com/login');
});
