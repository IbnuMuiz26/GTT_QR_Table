<?php
namespace App\Http\Controllers;
use App\Models\NotificationApp;
use Illuminate\Http\Request;
class NotificationController extends Controller {
    public function store(Request $r) {
        if ((int) $r->user()->grade < 4) abort(403);
        $data = $r->validate(['title' => 'required|max:100', 'message' => 'required|max:500']);
        NotificationApp::create($data + ['created_by' => $r->user()->id]);
        return back()->with('ok', 'Notifikasi terkirim ke semua pengguna.');
    }
    public function destroy(NotificationApp $notif) {
        if ((int) request()->user()->grade < 4) abort(403);
        $notif->delete();
        return back();
    }
    public function clear() {
        if ((int) request()->user()->grade < 4) abort(403);
        NotificationApp::query()->delete();
        return back();
    }
}
