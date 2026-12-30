<?php

use App\Models\User;

test('strangers cannot create their own account', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])->assertNotFound();

    expect(User::where('email', 'x@example.com')->exists())->toBeFalse();
});
