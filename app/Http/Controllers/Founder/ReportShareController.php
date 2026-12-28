<?php

namespace App\Http\Controllers\Founder;

use App\Http\Controllers\Controller;
use App\Models\Founder;
use App\Models\Report;
use App\Models\ReportShare;
use App\Services\ReportSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The founder decides who may read their final report. Per report and per investor; revocable at any time.
 */
class ReportShareController extends Controller
{
    public function __construct(private readonly ReportSharing $sharing) {}

    public function store(Request $request, string $report): RedirectResponse
    {
        /** @var Founder $founder */
        $founder = Auth::guard('founder')->user();
        $report = Report::where('founder_id', $founder->getKey())->whereNotNull('finalised_at')->whereKey($report)->firstOrFail();
        $data = $request->validate(['investor_id' => ['required', 'string']]);

        try {
            $this->sharing->grant($founder, $report, $data['investor_id']);
        } catch (\DomainException $e) {
            return back()->withErrors(['investor_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Shared. The investor can now read this report.');
    }

    public function destroy(string $share): RedirectResponse
    {
        $founder = Auth::guard('founder')->user();
        $row = ReportShare::where('founder_id', $founder->getKey())->whereNull('revoked_at')->whereKey($share)->firstOrFail();

        $this->sharing->revoke($row, 'founder');

        return back()->with('success', 'Access removed.');
    }
}
