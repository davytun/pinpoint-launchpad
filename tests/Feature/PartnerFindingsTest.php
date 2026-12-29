<?php

use App\Models\PartnerFinding;
use App\Models\PartnerFirm;
use App\Models\PartnerRedFlag;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\PartnerFindingsReviewedNotification;
use App\Notifications\PartnerFindingsSubmittedNotification;
use App\Notifications\PartnerRedFlagNotification;
use App\Services\PartnerRedFlagService;
use App\Support\LegalMatters;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function fndSignIn(PartnerFirm $firm, array $attributes = []): PartnerUser
{
    $partner = PartnerUser::factory()->create(array_merge(['partner_firm_id' => $firm->getKey()], $attributes));
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();

    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    return $partner;
}

function fndPayload(array $overrides = []): array
{
    return array_merge([
        'rating' => 'minor_gap',
        'finding' => 'The share register is complete but two transfers lack board minutes.',
        'evidence' => 'Share register, board minutes 2024.',
    ], $overrides);
}

function fndSaveAll(PartnerWorkOrder $order, PartnerUser $by, bool $sign = true): void
{
    foreach (LegalMatters::forStage($order->stage) as $matter) {
        PartnerFinding::create([
            'partner_work_order_id' => $order->id, 'matter_key' => $matter['key'], 'rating' => 'verified',
            'finding' => 'Fine.', 'evidence' => 'Docs.', 'drafted_by' => $by->id,
            'signed_off_by' => $sign ? $by->id : null, 'signed_off_at' => $sign ? now() : null,
        ]);
    }
}

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

test('the checklist is cumulative by stage', function () {
    expect(LegalMatters::forStage(1))->toHaveCount(8)
        ->and(LegalMatters::forStage(2))->toHaveCount(15)
        ->and(LegalMatters::forStage(3))->toHaveCount(23);
});

test('a firm records a finding and the matter list follows the order stage', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['stage' => 1]);
    fndSignIn($firm);

    $this->get(route('partner.work-orders.findings.index', $order->id))->assertInertia(fn ($page) => $page
        ->component('Partner/WorkOrders/Findings')->has('matters', 8)->where('editable', true));

    $this->put(route('partner.work-orders.findings.save', [$order->id, 'share_register_cap_table']), fndPayload())
        ->assertSessionHasNoErrors();

    $finding = $order->findings()->first();
    expect($finding->rating)->toBe('minor_gap')->and($finding->isSignedOff())->toBeFalse();
});

test('validation enforces rating, evidence and the 40 word limit', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    fndSignIn($firm);
    $url = route('partner.work-orders.findings.save', [$order->id, 'share_register_cap_table']);

    $this->put($url, fndPayload(['finding' => implode(' ', array_fill(0, 41, 'word'))]))->assertSessionHasErrors('finding');
    $this->put($url, fndPayload(['finding' => implode(' ', array_fill(0, 40, 'word'))]))->assertSessionHasNoErrors();
    $this->put($url, fndPayload(['evidence' => '']))->assertSessionHasErrors('evidence');
    $this->put($url, fndPayload(['rating' => 'excellent']))->assertSessionHasErrors('rating');
});

test('a matter outside the order stage is rejected', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['stage' => 1]);
    fndSignIn($firm);

    $this->put(route('partner.work-orders.findings.save', [$order->id, 'open_source_compliance']), fndPayload())->assertNotFound();
});

test('findings exist only on an accepted order of your own firm', function () {
    $firm = PartnerFirm::factory()->create();
    $issued = PartnerWorkOrder::factory()->for($firm, 'firm')->create();
    $foreign = PartnerWorkOrder::factory()->accepted()->create();
    fndSignIn($firm);

    $this->get(route('partner.work-orders.findings.index', $issued->id))->assertNotFound();
    $this->get(route('partner.work-orders.findings.index', $foreign->id))->assertNotFound();
    $this->put(route('partner.work-orders.findings.save', [$foreign->id, 'share_register_cap_table']), fndPayload())->assertNotFound();
    $this->post(route('partner.work-orders.red-flags.store', $foreign->id), ['summary' => 'Something serious here'])->assertNotFound();
});

test('only supervising lawyers sign off and editing withdraws the sign-off', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $lawyer = fndSignIn($firm);
    $url = route('partner.work-orders.findings.save', [$order->id, 'share_register_cap_table']);
    $this->put($url, fndPayload());

    $this->post(route('partner.work-orders.findings.sign-off', [$order->id, 'share_register_cap_table']))->assertForbidden();

    $lawyer->forceFill(['is_supervising_lawyer' => true])->save();
    auth()->forgetGuards();
    $this->post(route('partner.work-orders.findings.sign-off', [$order->id, 'share_register_cap_table']))->assertSessionHasNoErrors();
    expect($order->findings()->first()->signed_off_by)->toBe($lawyer->id);

    $this->put($url, fndPayload(['rating' => 'verified']));
    expect($order->findings()->first()->isSignedOff())->toBeFalse();
});

test('saving a red flag rating alerts every superadmin immediately and only once', function () {
    Notification::fake();
    $a = User::factory()->create(['role' => 'superadmin']);
    $b = User::factory()->create(['role' => 'superadmin']);
    $analyst = User::factory()->create(['role' => 'analyst']);
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    fndSignIn($firm);
    $url = route('partner.work-orders.findings.save', [$order->id, 'share_register_cap_table']);

    $this->put($url, fndPayload(['rating' => 'red_flag', 'finding' => 'Shares were issued to an undisclosed holder.']));
    $this->put($url, fndPayload(['rating' => 'red_flag', 'finding' => 'Shares were issued to an undisclosed holder, confirmed.']));

    expect(PartnerRedFlag::count())->toBe(1)
        ->and(PartnerRedFlag::first()->alert_delivered)->toBeTrue()
        ->and(PartnerRedFlag::first()->matter_key)->toBe('share_register_cap_table');
    Notification::assertSentTo([$a, $b], PartnerRedFlagNotification::class);
    Notification::assertNotSentTo($analyst, PartnerRedFlagNotification::class);
    Notification::assertSentToTimes($a, PartnerRedFlagNotification::class, 1);
});

test('the red flag button works for any firm user, even after submission, and can be restricted', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['findings_submitted_at' => now()]);
    fndSignIn($firm);

    $this->post(route('partner.work-orders.red-flags.store', $order->id), [
        'summary' => 'Possible sanctions exposure through a shareholder.', 'restricted' => true, 'matter_key' => 'share_register_cap_table',
    ])->assertSessionHasNoErrors();

    $flag = PartnerRedFlag::first();
    expect($flag->is_restricted)->toBeTrue()->and($flag->partner_finding_id)->toBeNull()->and($flag->raised_at)->not->toBeNull();
    Notification::assertSentTo($admin, PartnerRedFlagNotification::class);

    $this->post(route('partner.work-orders.red-flags.store', $order->id), ['summary' => 'short'])->assertSessionHasErrors('summary');
});

test('a failing email does not lose the flag and is marked undelivered', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $user = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);

    config(['mail.default' => 'failover', 'mail.mailers.failover' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);

    $flag = app(PartnerRedFlagService::class)->raise($order, $user, 'Serious problem found in records.');

    expect(PartnerRedFlag::count())->toBe(1)->and($flag->fresh()->alert_delivered)->toBeFalse();
    expect($admin->notifications()->count())->toBe(1); // the in-app alert still landed
});

test('submission needs every matter signed off and a supervising lawyer, then locks the findings', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['stage' => 1]);
    $user = fndSignIn($firm);

    $this->post(route('partner.work-orders.findings.submit', $order->id))->assertForbidden();

    $user->forceFill(['is_supervising_lawyer' => true])->save();
    auth()->forgetGuards();
    $this->post(route('partner.work-orders.findings.submit', $order->id))->assertSessionHasErrors('submit');

    fndSaveAll($order, $user, sign: false);
    $this->post(route('partner.work-orders.findings.submit', $order->id))->assertSessionHasErrors('submit');

    $order->findings()->update(['signed_off_by' => $user->id, 'signed_off_at' => now()]);
    $this->post(route('partner.work-orders.findings.submit', $order->id))->assertSessionHasNoErrors();

    expect($order->fresh()->reviewState())->toBe('submitted');
    Notification::assertSentTo($admin, PartnerFindingsSubmittedNotification::class);

    $this->put(route('partner.work-orders.findings.save', [$order->id, 'share_register_cap_table']), fndPayload())->assertStatus(409);
});

test('pinpoint returns findings with a note and sign-offs are withdrawn', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->create();
    $supervisor = PartnerUser::factory()->supervising()->create(['partner_firm_id' => $firm->getKey()]);
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['stage' => 1, 'findings_submitted_at' => now()]);
    fndSaveAll($order, $supervisor);
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($superadmin)->post(route('admin.partner-work-orders.findings.return', $order), ['note' => ''])->assertSessionHasErrors('note');
    $this->post(route('admin.partner-work-orders.findings.return', $order), ['note' => 'Re-check the IP assignments.'])->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->reviewState())->toBe('in_progress')
        ->and($fresh->findings_return_note)->toBe('Re-check the IP assignments.')
        ->and($fresh->findings()->whereNotNull('signed_off_at')->count())->toBe(0)
        ->and($fresh->findingsEditable())->toBeTrue();
    Notification::assertSentTo($supervisor, PartnerFindingsReviewedNotification::class);
});

test('accepting findings locks them and starts the thirty day access window', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->create();
    $supervisor = PartnerUser::factory()->supervising()->create(['partner_firm_id' => $firm->getKey()]);
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['findings_submitted_at' => now()]);

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.findings.accept', $order))->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->reviewState())->toBe('accepted')
        ->and($fresh->findingsEditable())->toBeFalse()
        ->and($fresh->accessEndsAt()->isSameDay(now()->addDays(30)))->toBeTrue()
        ->and($fresh->grantsDocumentAccess())->toBeTrue();
    Notification::assertSentTo($supervisor, PartnerFindingsReviewedNotification::class);

    $this->post(route('admin.partner-work-orders.findings.accept', $order))->assertSessionHasErrors('general');
});

test('only superadmins review findings and unsubmitted findings cannot be accepted', function () {
    $order = PartnerWorkOrder::factory()->accepted()->create();

    $this->actingAs(User::factory()->create(['role' => 'analyst']))
        ->post(route('admin.partner-work-orders.findings.accept', $order))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.findings.accept', $order))->assertSessionHasErrors('general');
});

test('the admin page shows findings and flags', function () {
    $firm = PartnerFirm::factory()->create();
    $user = PartnerUser::factory()->supervising()->create(['partner_firm_id' => $firm->getKey()]);
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['stage' => 1]);
    fndSaveAll($order, $user);
    PartnerRedFlag::create(['partner_work_order_id' => $order->id, 'raised_by' => $user->id, 'raised_at' => now(), 'summary' => 'Bad.', 'is_restricted' => false]);

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('admin.partner-work-orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('findings', 8)->has('red_flags', 1)->where('order.review_state', 'in_progress'));
});

test('the findings page opens once findings are saved, and marks a restricted one', function () {
    $firm = PartnerFirm::factory()->create();
    $partner = fndSignIn($firm, ['is_supervising_lawyer' => true]);
    $order = PartnerWorkOrder::factory()->accepted()->create(['partner_firm_id' => $firm->getKey(), 'stage' => 1]);
    fndSaveAll($order, $partner);

    $this->get(route('partner.work-orders.findings.index', $order->id))->assertOk()->assertInertia(fn ($page) => $page
        ->where('matters.0.finding.rating', 'verified')
        ->where('matters.0.finding.is_restricted', false));
});
