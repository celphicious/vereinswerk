<?php

namespace App\Http\Controllers;

use App\Bill;
use App\MailLog;
use App\Member;
use App\MemberType;
use App\Support\SepaIbanSettings;
use App\MemberChangeRequest;
use App\MemberTask;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = auth()->user();

        $openTasks = MemberTask::query()
            ->with('member')
            ->where('status', MemberTask::STATUS_OPEN)
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $openItemsCount = Bill::query()->openItems()->count();
        $pendingApprovals = Member::query()->where('approved', false)->where('status', 'f')->count();
        $sepaIbanChecks = SepaIbanSettings::checksEnabled();
        $missingIban = $sepaIbanChecks
            ? Member::query()
                ->where('approved', true)
                ->whereIn('status', ['d', 'e'])
                ->whereIn('mitgliedsstatus', MemberType::billable()->pluck('code')->all())
                ->where(function ($q) {
                    $q->whereNull('iban')->orWhere('iban', '');
                })
                ->count()
            : 0;
        $upcomingCancellations = Member::query()
            ->where('status', 'a')
            ->whereNotNull('kuendigung')
            ->whereDate('kuendigung', '<=', now()->addDays(45))
            ->whereDate('kuendigung', '>=', now()->subDays(7))
            ->count();
        $failedMails = MailLog::query()
            ->where(function ($q) {
                $q->where('status', 'failed')
                    ->orWhere('fail_count', '>', 0);
            })
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $pendingChanges = MemberChangeRequest::query()
            ->with(['member', 'person'])
            ->where('status', MemberChangeRequest::STATUS_PENDING)
            ->orderByDesc('id')
            ->limit(8)
            ->get();
        $pendingChangeCount = MemberChangeRequest::query()
            ->where('status', MemberChangeRequest::STATUS_PENDING)
            ->count();

        return view('home', [
            'user' => $user,
            'openTasks' => $openTasks,
            'openTaskCount' => MemberTask::query()->where('status', MemberTask::STATUS_OPEN)->count(),
            'openItemsCount' => $openItemsCount,
            'pendingApprovals' => $pendingApprovals,
            'missingIban' => $missingIban,
            'sepaIbanChecks' => $sepaIbanChecks,
            'upcomingCancellations' => $upcomingCancellations,
            'failedMails' => $failedMails,
            'pendingChanges' => $pendingChanges,
            'pendingChangeCount' => $pendingChangeCount,
        ]);
    }

    public function sessionReset()
    {
        session()->flush();

        return view('auth.login');
    }
}
