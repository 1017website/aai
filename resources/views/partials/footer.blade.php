@php($sharedCopy = app(\App\Services\SiteContent::class)->page('tampilan-umum'))
@php($contactCopy = app(\App\Services\SiteContent::class)->page('kontak'))
<footer class="footer"><div class="shell"><div class="footmain"><div class="footer-about"><a href="{{ route('beranda') }}" class="brand" aria-label="{{ $sharedCopy['brand_name'] }}, beranda"><img src="{{ app(\App\Services\SiteContent::class)->image($sharedCopy['logo']) }}" alt="{{ $sharedCopy['logo_alt'] }}" width="55" height="55"><span class="brand-names"><strong class="brand-letters">{{ $sharedCopy['brand_short'] }}</strong><span class="brand-name">{{ $sharedCopy['brand_line'] }}</span></span></a><p class="footname preserve-lines">{{ $sharedCopy['brand_caption'] }}</p></div><div><h3>{{ $sharedCopy['organization'] }}</h3><nav class="footnav" aria-label="{{ $sharedCopy['organization'] }}"><a href="{{ route('organisasi') }}">{{ $sharedCopy['about'] }}</a><a href="{{ route('organisasi').'#perjalanan-aai' }}">{{ $sharedCopy['history'] }}</a><a href="{{ route('pendidikan') }}">{{ $sharedCopy['education'] }}</a><a href="{{ route('publikasi') }}">{{ $sharedCopy['publications'] }}</a></nav></div><div><h3>{{ $sharedCopy['member_services'] }}</h3><nav class="footnav" aria-label="{{ $sharedCopy['member_services'] }}"><a href="{{ route('keanggotaan') }}">{{ $sharedCopy['membership'] }}</a><a href="{{ route('portal') }}">{{ $sharedCopy['portal'] }}</a><a href="{{ route('verifikasi') }}">{{ $sharedCopy['verify'] }}</a><a href="{{ route('bantuan') }}">{{ $sharedCopy['help'] }}</a></nav></div><div class="footer-address"><h3>{{ $sharedCopy['secretariat'] }}</h3><div class="footer-contact"><p class="preserve-lines">{{ $contactCopy['footer_address'] }}</p><div><a href="mailto:{{ $contactCopy['email'] }}">{{ $contactCopy['email'] }}</a><a href="tel:{{ $contactCopy['phone_number'] }}">{{ $contactCopy['phone_label'] }}</a><a href="{{ route('kontak') }}">{{ $sharedCopy['contact'] }}</a></div></div></div></div>
    <div class="footbottom">
        <span>© {{ now()->year }} {{ $sharedCopy['brand_name'] }}</span>
        <div class="footbottom-links">
            <a class="footer-social" href="{{ $sharedCopy['instagram_url'] }}" target="_blank" rel="noopener">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                </svg>
                Instagram
            </a>
            <a class="footer-social" href="{{ $sharedCopy['youtube_url'] }}" target="_blank" rel="noopener">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
                    <path fill-rule="evenodd" d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5a2.7 2.7 0 0 0-1.9 1.9A28 28 0 0 0 2 12c0 1.6.1 3.2.4 4.8a2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9c.3-1.6.4-3.2.4-4.8s-.1-3.2-.4-4.8ZM10 15.2v-6.4l5.5 3.2-5.5 3.2Z"/>
                </svg>
                YouTube
            </a>
            <a href="{{ route('privasi') }}">{{ $sharedCopy['privacy'] }}</a>
        </div>
    </div>
</div></footer>
