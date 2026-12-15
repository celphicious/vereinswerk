<?php

namespace App\Http\Controllers;

use App\ClubDocument;
use App\MemberAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $documents = ClubDocument::query()->orderBy('category')->orderByDesc('id')->get();

        return view('pages.documents', [
            'documents' => $documents,
            'categories' => ClubDocument::CATEGORIES,
            'latest' => ClubDocument::latestActiveByCategory(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_keys(ClubDocument::CATEGORIES))],
            'file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,odt,txt,rtf'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'dokument';
        $basename = now()->format('YmdHis').'_'.$safeName.'.'.$file->getClientOriginalExtension();
        $stored = 'club_documents/'.$basename;
        Storage::disk('local')->putFileAs('club_documents', $file, $basename);

        // Pro Kategorie nur die neueste Version aktiv halten
        ClubDocument::query()
            ->where('category', $request->input('category'))
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $doc = ClubDocument::create([
            'title' => $request->input('title'),
            'category' => $request->input('category'),
            'filename' => $stored,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'is_public' => $request->boolean('is_public'),
            'is_active' => true,
            'uploaded_by' => auth()->id(),
        ]);

        MemberAuditLog::record(null, 'document_uploaded', [
            'document_id' => $doc->id,
            'category' => $doc->category,
            'title' => $doc->title,
        ]);

        return redirect()->route('documents')->with('success', 'Dokument gespeichert.');
    }

    public function download(int $id)
    {
        $doc = ClubDocument::findOrFail($id);
        abort_unless($doc->existsOnDisk(), 404);

        return Storage::disk('local')->download($doc->filename, $doc->original_name ?: $doc->title);
    }

    public function destroy(int $id)
    {
        $doc = ClubDocument::findOrFail($id);
        if ($doc->existsOnDisk()) {
            Storage::disk('local')->delete($doc->filename);
        }
        $doc->delete();

        return redirect()->route('documents')->with('success', 'Dokument gelöscht.');
    }

    public function togglePublic(int $id)
    {
        $doc = ClubDocument::findOrFail($id);
        $doc->is_public = !$doc->is_public;
        $doc->save();

        return redirect()->route('documents')->with('success', 'Sichtbarkeit aktualisiert.');
    }
}
