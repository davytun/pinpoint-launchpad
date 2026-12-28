<?php

use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function ntSignIn(PartnerUser $partner): void
{
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();
    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);
}

test('a partner user sees and clears only their own notifications', function () {
    $firm = PartnerFirm::factory()->create();
    $me = PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $colleague = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    $order = PartnerWorkOrder::factory()->create(['partner_firm_id' => $firm->getKey()]);

    $me->notify(new PartnerWorkOrderIssuedNotification($order));
    $colleague->notify(new PartnerWorkOrderIssuedNotification($order));

    ntSignIn($me);

    $this->get(route('partner.notifications.index'))
        ->assertInertia(fn ($page) => $page->has('notifications', 1)->where('notifications.0.read', false));

    // Cannot touch a colleague's notification.
    $this->post(route('partner.notifications.read', $colleague->notifications()->first()->id))->assertNotFound();
    expect($colleague->unreadNotifications()->count())->toBe(1);

    $this->post(route('partner.notifications.read-all'));
    expect($me->unreadNotifications()->count())->toBe(0);
});
