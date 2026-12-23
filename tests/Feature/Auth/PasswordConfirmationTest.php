<?php

declare(strict_types=1);

use App\Models\User;

test('confirm password screen can be rendered', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();
});

test('confirmar a senha libera a tela de segurança', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get(route('security.edit'))->assertRedirect(route('password.confirm'));
    $this->post(route('password.confirm.store'), ['password' => 'errada'])->assertSessionHasErrors('password');
    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect(route('security.edit'));
    $this->get(route('security.edit'))->assertOk();
});
