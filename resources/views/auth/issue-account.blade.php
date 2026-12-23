@extends('layouts.app')

@section('title', 'Penerbitan Akun')

@section('breadcrumb')
    <span>Master Data</span>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Penerbitan Akun</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header title="Penerbitan Akun" subtitle="Terbitkan akun Buyer, Seller, atau Inspector. Pengguna membuat kata sandi lewat tautan email." />

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,24rem)]">
            <x-ui.card title="Akun baru">
                <form action="{{ route('admin.accounts.store') }}" method="POST" class="space-y-5">
                    @csrf
                    <x-ui.field label="Nama lengkap" name="nama" for="nama" required>
                        <x-ui.input name="nama" id="nama" :value="old('nama')" maxlength="255" required
                            :aria-describedby="$errors->has('nama') ? 'nama-error' : null" />
                    </x-ui.field>
                    <x-ui.field label="Email" name="email" for="email" required>
                        <x-ui.input name="email" id="email" type="email" :value="old('email')" maxlength="255" required
                            :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                    </x-ui.field>
                    <x-ui.field label="Peran" name="role" for="role" required>
                        <x-ui.select name="role" id="role" class="min-h-11" required :aria-describedby="$errors->has('role') ? 'role-error' : null">
                            <option value="">Pilih peran</option>
                            @foreach ($roles as $role => $label)
                                <option value="{{ $role }}" @selected(old('role') === $role)>{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.button size="lg" type="submit">Terbitkan akun</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Kirim ulang tautan">
                <p class="mb-4 text-body-md text-on-surface-muted">Gunakan email akun yang sudah diterbitkan dan belum memiliki kata sandi.</p>
                <form action="{{ route('admin.accounts.resend') }}" method="POST" class="space-y-4">
                    @csrf
                    <x-ui.field label="Email akun" name="email_ulang" for="email_ulang" required>
                        <x-ui.input name="email_ulang" id="email_ulang" type="email" :value="old('email_ulang')" maxlength="255" required
                            :aria-describedby="$errors->has('email_ulang') ? 'email_ulang-error' : null" />
                    </x-ui.field>
                    <x-ui.button size="lg" type="submit" variant="secondary">Kirim ulang tautan</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
