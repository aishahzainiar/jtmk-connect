<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChangesInformation;
use App\Http\Requests\Information\DocumentRequest;
use App\Models\Document;
use App\Support\DocumentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    use ChangesInformation;

    public function view(Document $document): StreamedResponse
    {
        return DocumentFiles::respond($document, inline: true);
    }

    public function download(Document $document): StreamedResponse
    {
        return DocumentFiles::respond($document, inline: false);
    }

    public function store(DocumentRequest $request): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->validated('file');

        $document = DB::transaction(function () use ($request, $file): Document {
            $document = Document::query()->create([...$request->details(), ...DocumentFiles::describe($file), 'uploaded_by' => $request->user()?->id]);
            DocumentFiles::put($document, $file);
            $this->recordCreated($document);

            return $document;
        });

        return $this->saved($document->title, 'created');
    }

    /** Without a new file, the old one stays. */
    public function update(DocumentRequest $request, Document $document): RedirectResponse
    {
        $file = $request->validated('file');

        DB::transaction(function () use ($request, $document, $file): void {
            $before = $this->snapshot($document);
            $document->update([...$request->details(), ...($file instanceof UploadedFile ? DocumentFiles::describe($file) : [])]);

            if ($file instanceof UploadedFile) {
                DocumentFiles::put($document, $file);
            }

            $this->recordUpdated($document, $before);
        });

        return $this->saved($document->title, 'saved');
    }

    public function destroy(Document $document): RedirectResponse
    {
        DB::transaction(function () use ($document): void {
            $document->delete();
            $this->recordDeleted($document);
        });

        return $this->saved($document->title, 'deleted');
    }
}
