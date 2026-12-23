<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class LihatController extends Controller
{
    private function cek(Document $d): void
    {
        abort_unless(auth()->user()->can('guru') || auth()->user()->kelas === $d->kelas, 403);
    }

    public function lihat(Document $document)
    {
        $this->cek($document);

        return view('lihat', ['d' => $document]);
    }

    public function file(Document $document)
    {
        $this->cek($document);
        $path = $document->file;

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'pdf') {
            $pdf = 'pratinjau/'.pathinfo($path, PATHINFO_FILENAME).'.pdf';

            if (! Storage::exists($pdf)) {
                Storage::makeDirectory('pratinjau');
                Process::timeout(120)->run([
                    'soffice', '-env:UserInstallation=file:///tmp/lo-kelasku', '--headless',
                    '--convert-to', 'pdf', '--outdir', Storage::path('pratinjau'), Storage::path($path),
                ])->throw();
            }
            $path = $pdf;
        }

        return Storage::response($path, 'materi.pdf', ['Content-Type' => 'application/pdf']);
    }
}
