<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Subscribe;
use Illuminate\Http\Request;

/** Footer bülten formundan gelen e-posta aboneleri. */
class AdminSubscribeController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view', Contact::class);

        $subscribers = Subscribe::query()
            ->when($request->input('search'), fn ($q, $term) => $q->where('email', 'like', '%'.$term.'%'))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.subscribers.list', ['subscribers' => $subscribers]);
    }

    public function destroy(Subscribe $subscriber)
    {
        abort_unless(auth()->user()->isOwner() || auth()->user()->isAdmin(), 403);
        $subscriber->delete();

        return back()->with('success', 'Abone silindi.');
    }

    public function exportCsv()
    {
        $this->authorize('view', Contact::class);

        $rows = Subscribe::query()->latest()->get(['email', 'created_at']);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['E-posta', 'Kayıt tarihi'], ';');
            foreach ($rows as $row) {
                fputcsv($out, [$row->email, $row->created_at?->setTimezone(\App\Support\Site::TIMEZONE)->format('d.m.Y H:i')], ';');
            }
            fclose($out);
        }, 'bulten-aboneleri-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
