<?php

namespace App\Http\Controllers;

use App\Mail\TestReminderMail;
use App\Models\Reminder;
use App\Models\ReminderSetting;
use App\Services\AktivitasService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PengaturanController extends Controller
{
    public function index()
    {
        $setting = ReminderSetting::first();

        $reminders = Reminder::with('tagihan')
            ->latest()
            ->take(10)
            ->get();

        $today = Carbon::today();
        $totalHariIni = Reminder::whereDate('created_at', $today)->count();
        $berhasilHariIni = Reminder::whereDate('created_at', $today)
            ->where('status_kirim', 'terkirim')
            ->count();
        $gagalHariIni = Reminder::whereDate('created_at', $today)
            ->where('status_kirim', 'gagal')
            ->count();

        return view('pengaturan.index', compact(
            'setting',
            'reminders',
            'totalHariIni',
            'berhasilHariIni',
            'gagalHariIni'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'admin_email'   => 'required|email|max:255',
            'reminder_time' => 'nullable|date_format:H:i',
        ], [
            'admin_email.required'      => 'Email admin wajib diisi.',
            'admin_email.email'         => 'Format email admin tidak valid.',
            'reminder_time.date_format' => 'Format jam reminder harus JJ:MM.',
        ]);

        $setting = ReminderSetting::first() ?? new ReminderSetting();

        $setting->status        = $request->boolean('status');
        $setting->admin_email   = $validated['admin_email'];
        $setting->reminder_time = $validated['reminder_time'] ?? '08:00';
        $setting->h30           = $request->boolean('h30');
        $setting->h14           = $request->boolean('h14');
        $setting->h7            = $request->boolean('h7');
        $setting->h3            = $request->boolean('h3');
        $setting->h1            = $request->boolean('h1');

        $setting->save();

        AktivitasService::log(
            'Update Pengaturan Reminder',
            'ReminderSetting',
            $setting->id,
            'Pengaturan reminder diperbarui. Email: ' . $setting->admin_email .
            ', Jam: ' . $setting->reminder_time
        );

        return redirect()->route('pengaturan.index')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function testEmail()
    {
        $setting = ReminderSetting::first();

        if (!$setting || !$setting->admin_email) {
            return back()->with('error', 'Email admin belum diatur.');
        }

        try {
            Mail::to($setting->admin_email)->send(new TestReminderMail());

            AktivitasService::log(
                'Test Email',
                'Reminder',
                null,
                'Email percobaan berhasil dikirim ke ' . $setting->admin_email
            );

            return back()->with('success', 'Email percobaan berhasil dikirim ke ' . $setting->admin_email . '.');
        } catch (\Throwable $e) {
            AktivitasService::log(
                'Test Email Gagal',
                'Reminder',
                null,
                'Gagal mengirim email percobaan ke ' . $setting->admin_email .
                '. Error: ' . $e->getMessage()
            );

            return back()->with('error', 'Gagal mengirim email: ' . $e->getMessage());
        }
    }
}
