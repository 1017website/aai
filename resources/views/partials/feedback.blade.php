@if (session('status'))
    <p class="inline-note portal-feedback" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="inline-note portal-feedback form-error" role="alert">
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
