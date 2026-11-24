<?php

namespace App\Http\Controllers;

use App\Models\Epaper;
use App\Models\SecurityLog;
use App\Services\Webhooks;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EpaperController extends Controller
{
    public function show(?string $date = null)
    {
        $q = request()->query('date');
        if (! $date && is_string($q) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $q)) {
            return redirect()->route('epaper.date', $q);
        }
        $edition = $date
            ? Epaper::whereDate('edition_date', $date)->first()
            : Epaper::orderByDesc('edition_date')->first();
        if ($date && ! $edition) {
            abort(404);
        }

        return view('site.epaper', [
            'edition' => $edition,
            'url' => $edition ? Storage::disk(config('filesystems.media_disk', 'public'))->url($edition->pdf_path) : null,
            'recent' => Epaper::orderByDesc('edition_date')->limit(14)->get(),
        ]);
    }

    /* ---------- Admin ---------- */
    public function admin()
    {
        abort_unless(auth()->user()->canEdit(), 403);

        return view('admin.epaper', ['editions' => Epaper::orderByDesc('edition_date')->paginate(30)]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->canEdit(), 403);
        $data = $request->validate([
            'edition_date' => 'required|date|before_or_equal:'.now('Asia/Dhaka')->addDay()->toDateString(),
            'pdf' => 'required|file|mimes:pdf|mimetypes:application/pdf|max:40960',
        ]);
        $file = $request->file('pdf');
        $fh = fopen($file->getRealPath(), 'rb');
        $magic = fread($fh, 5);
        fclose($fh);
        if ($magic !== '%PDF-') { // checks the real content, not the file name
            throw ValidationException::withMessages(['pdf' => 'ফাইলটি বৈধ পিডিএফ নয়।']);
        }
        $date = Carbon::parse($data['edition_date'])->toDateString();
        $path = 'epapers/'.str_replace('-', '/', substr($date, 0, 7)).'/'.$date.'-'.Str::random(16).'.pdf';
        Storage::disk(config('filesystems.media_disk', 'public'))->putFileAs(dirname($path), $file, basename($path));
        $e = Epaper::updateOrCreate(['edition_date' => $date], ['pdf_path' => $path, 'size_bytes' => $file->getSize(), 'uploaded_by' => $request->user()->id]);
        SecurityLog::record('epaper.uploaded', $request->user(), ['date' => $date]);
        \Illuminate\Support\defer(fn () => app(Webhooks::class)->dispatch('epaper.uploaded', ['date' => $date, 'url' => route('epaper.date', $date)]));

        return back()->with('ok', 'ই-পেপার আপলোড হয়েছে।');
    }
}
