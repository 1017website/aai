<details class="panel cms-fields" @if ($errors->hasAny(['current_email', 'recovery_nia', 'recovery_email', 'recovery_verified'])) open @endif>
    <summary>Ganti email portal</summary>
    <p class="intro">Gunakan saat anggota kehilangan akses ke email lama. Cocokkan identitas anggota dengan data yang tercatat sebelum menyimpan alamat baru.</p>
    <form class="stack" method="post" action="{{ $updateEmailUrl }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="current_email" value="{{ $member->user->email }}">
        <div class="form-grid">
            <label class="field span2">NIA lengkap<input name="recovery_nia" value="{{ old('recovery_nia') }}" maxlength="80" required></label>
            <label class="field">Email portal baru<input type="email" name="recovery_email" value="{{ old('recovery_email') }}" maxlength="255" required autocomplete="off"></label>
            <label class="field">Ulangi email portal baru<input type="email" name="recovery_email_confirmation" maxlength="255" required autocomplete="off"></label>
        </div>
        <label class="checkrow"><input type="checkbox" name="recovery_verified" value="1" required> Saya telah mencocokkan identitas dan NIA anggota.</label>
        <div class="actions"><button type="submit" class="btn btn-dark">Simpan email baru</button></div>
    </form>
</details>
