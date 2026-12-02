<header class="staff-heading">
    <div>
        <h1>{{ $title }}</h1>
        @isset($description)<p>{{ $description }}</p>@endisset
    </div>
    @isset($actionUrl)<a class="btn btn-dark" href="{{ $actionUrl }}">{{ $actionLabel }}</a>@endisset
</header>
