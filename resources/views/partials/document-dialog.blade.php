<dialog class="file-dialog" id="document-preview" aria-labelledby="document-preview-title">
    <header class="file-dialog-header">
        <h2 id="document-preview-title">Pratinjau berkas</h2>
        <form method="dialog"><button type="submit" class="btn btn-line small" autofocus>Tutup</button></form>
    </header>
    <div class="file-dialog-body" data-document-content></div>
    <footer class="file-dialog-footer">
        <a class="btn btn-line small" data-document-open target="_blank" rel="noopener" hidden>Buka di tab baru</a>
        <a class="btn btn-dark small" data-document-download hidden>Unduh berkas</a>
    </footer>
</dialog>
<script defer src="{{ asset('aai/document-preview.js') }}"></script>
