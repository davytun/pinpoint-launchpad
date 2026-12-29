<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerFinding;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\PartnerFindingsSubmittedNotification;
use App\Services\PartnerRedFlagService;
use App\Support\LegalMatters;
use App\Support\PartnerAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PartnerFindingController extends Controller
{
    public function __construct(private readonly PartnerRedFlagService $redFlags) {}

    public function index(Request $request, string $workOrder): Response
    {
        $order = $this->resolve($request, $workOrder);
        $order->load('founder:id,company_name', 'findings.signer:id,name', 'redFlags');
        $user = $request->user('partner');

        $findings = $order->findings->keyBy('matter_key');

        $matters = collect(LegalMatters::forStage($order->stage))->map(function (array $matter) use ($findings, $order) {
            $finding = $findings->get($matter['key']);

            return [
                'key' => $matter['key'],
                'name' => $matter['name'],
                'stage' => $matter['stage'],
                'finding' => $finding ? [
                    'rating' => $finding->rating,
                    'finding' => $finding->finding,
                    'evidence' => $finding->evidence,
                    'signed_off' => $finding->isSignedOff(),
                    'signed_off_by' => $finding->signer?->name,
                    'signed_off_at' => $finding->signed_off_at?->toIso8601String(),
                    'is_restricted' => $order->redFlags->where('partner_finding_id', $finding->getKey())->contains('is_restricted', true),
                ] : null,
            ];
        })->values();

        return Inertia::render('Partner/WorkOrders/Findings', [
            'order' => ['id' => $order->id, 'reference' => $order->reference, 'client' => $order->founder?->company_name ?? 'Client', 'stage_label' => $order->stageLabel()],
            'matters' => $matters,
            'ratings' => LegalMatters::ratings(),
            'max_words' => config('legal_matters.finding_max_words'),
            'editable' => $order->findingsEditable(),
            'review_state' => $order->reviewState(),
            'return_note' => $order->findings_return_note,
            'can_sign' => (bool) $user->is_supervising_lawyer,
            'red_flags' => $order->redFlags->sortByDesc('raised_at')->map(fn ($f) => [
                'id' => $f->id,
                'matter' => $f->matter_key ? LegalMatters::find($f->matter_key)['name'] ?? null : null,
                'summary' => $f->summary,
                'raised_at' => $f->raised_at->toIso8601String(),
                'is_restricted' => $f->is_restricted,
            ])->values(),
        ]);
    }

    public function save(Request $request, string $workOrder, string $matter): RedirectResponse
    {
        $order = $this->resolveEditable($request, $workOrder);
        abort_unless(collect(LegalMatters::forStage($order->stage))->contains('key', $matter), 404);

        $max = (int) config('legal_matters.finding_max_words');
        $data = $request->validate([
            'rating' => ['required', Rule::in(array_keys(LegalMatters::ratings()))],
            'finding' => ['required', 'string', 'max:600', function ($attr, $value, $fail) use ($max) {
                if (LegalMatters::wordCount((string) $value) > $max) {
                    $fail("The finding must be {$max} words or fewer.");
                }
            }],
            'evidence' => ['required', 'string', 'max:1000'],
            'restricted' => ['nullable', 'boolean'],
        ], [
            'evidence.required' => 'List the evidence you relied on, or what was missing.',
        ]);

        /** @var PartnerUser $user */
        $user = $request->user('partner');

        $finding = PartnerFinding::firstOrNew(['partner_work_order_id' => $order->getKey(), 'matter_key' => $matter]);
        $wasSigned = $finding->exists && $finding->isSignedOff();
        $wasRedFlag = $finding->exists && $finding->rating === 'red_flag';

        $finding->fill([
            'rating' => $data['rating'],
            'finding' => trim($data['finding']),
            'evidence' => trim($data['evidence']),
            'drafted_by' => $user->getKey(),
            // Any change withdraws an earlier sign-off: the supervisor signs what they last saw.
            'signed_off_by' => null,
            'signed_off_at' => null,
        ])->save();

        PartnerAudit::record($request, 'partner.finding_saved', $user, $order, ['matter' => $matter, 'rating' => $finding->rating, 'sign_off_withdrawn' => $wasSigned]);

        if ($finding->rating === 'red_flag' && ! $wasRedFlag && ! $order->redFlags()->where('partner_finding_id', $finding->getKey())->exists()) {
            $this->redFlags->raise($order, $user, $finding->finding, (bool) ($data['restricted'] ?? false), $finding);
            PartnerAudit::record($request, 'partner.red_flag_raised', $user, $order, ['matter' => $matter, 'via' => 'rating']);
        }

        return back()->with('success', $wasSigned ? 'Saved. The earlier sign-off was withdrawn, so it needs signing again.' : 'Saved.');
    }

    public function signOff(Request $request, string $workOrder, string $matter): RedirectResponse
    {
        $order = $this->resolveEditable($request, $workOrder);
        $user = $this->supervisor($request);

        $finding = $order->findings()->where('matter_key', $matter)->firstOrFail();

        $finding->update(['signed_off_by' => $user->getKey(), 'signed_off_at' => now()]);

        PartnerAudit::record($request, 'partner.finding_signed_off', $user, $order, ['matter' => $matter]);

        return back()->with('success', 'Signed off.');
    }

    public function submit(Request $request, string $workOrder): RedirectResponse
    {
        $order = $this->resolveEditable($request, $workOrder);
        $user = $this->supervisor($request);

        $required = collect(LegalMatters::forStage($order->stage))->pluck('key');
        $findings = $order->findings()->get()->keyBy('matter_key');

        $missing = $required->reject(fn ($key) => $findings->has($key))->count();
        $unsigned = $required->filter(fn ($key) => $findings->has($key) && ! $findings[$key]->isSignedOff())->count();

        if ($missing > 0 || $unsigned > 0) {
            throw ValidationException::withMessages([
                'submit' => "Cannot submit yet: {$missing} matter(s) have no finding and {$unsigned} are not signed off.",
            ]);
        }

        $order->update([
            'findings_submitted_at' => now(),
            'findings_submitted_by' => $user->getKey(),
            'findings_return_note' => null,
        ]);

        PartnerAudit::record($request, 'partner.findings_submitted', $user, $order, ['reference' => $order->reference]);

        try {
            Notification::send(User::where('role', 'superadmin')->get(), new PartnerFindingsSubmittedNotification($order->load('firm:id,name')));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Findings submitted to Pinpoint.');
    }

    private function resolve(Request $request, string $id): PartnerWorkOrder
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        // Findings exist only on an accepted order of the signed-in user's own firm.
        return PartnerWorkOrder::query()->visibleToFirm($user->firm)
            ->where('status', PartnerWorkOrder::STATUS_ACCEPTED)->whereKey($id)->firstOrFail();
    }

    private function resolveEditable(Request $request, string $id): PartnerWorkOrder
    {
        $order = $this->resolve($request, $id);
        abort_unless($order->findingsEditable(), 409, 'These findings are locked: they have been submitted to Pinpoint.');

        return $order;
    }

    private function supervisor(Request $request): PartnerUser
    {
        $user = $request->user('partner');
        abort_unless($user instanceof PartnerUser && $user->is_supervising_lawyer, 403);

        return $user;
    }
}
