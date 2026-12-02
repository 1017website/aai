<?php

namespace App\Services;

use Illuminate\Http\Request;

class PrivateDocument
{
    public function open(Request $request, ?string $path, string $title, string $filename, string $backUrl)
    {
        abort_unless($path && is_file($path) && is_readable($path), 404);
        $mime = mime_content_type($path);
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 404);

        $headers = ['Content-Type' => $mime];
        if ($request->boolean('unduh')) {
            return response()->download($path, $filename, $headers);
        }
        if ($request->boolean('isi')) {
            return response()->file($path, $headers)->setContentDisposition('inline', $filename);
        }

        $viewData = [
            'title' => $title,
            'isPdf' => $mime === 'application/pdf',
            'previewUrl' => $request->url().'?isi=1',
            'downloadUrl' => $request->url().'?unduh=1',
        ];

        if ($request->wantsJson()) {
            return response()->json($viewData);
        }

        return view('portal.document', $viewData + ['backUrl' => $backUrl]);
    }
}
