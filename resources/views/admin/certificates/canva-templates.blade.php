@extends('layouts.admin')

@section('title', 'Canva Autofill — Inlinesia')
@section('section', 'Canva Autofill')

@section('content')
<div class="page-content account-admin-page">
    <section class="welcome-row">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> SERTIFIKAT</div>
            <h1>Brand Template Canva Autofill</h1>
            <p class="page-subtitle">Fitur ini untuk pembuatan desain lewat API. Untuk memakai banyak desain Canva sebagai latar sertifikat, Anda tidak perlu membuat field di sini.</p>
        </div>
        <a class="form-back-link" href="{{ route('admin.certificates.index') }}">Kembali ke sertifikat</a>
    </section>

    @if ($errors->any())
        <div class="admin-flash" role="alert" style="border-color:#b91c1c;color:#b91c1c">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($templates === [])
        <section class="submission-card">
            <h2>Belum ada Brand Template Autofill</h2>
            <p>Anda tetap bisa memakai desain Canva tanpa Autofill: kembali ke halaman sertifikat, unduh desain sebagai PNG/JPG, lalu unggah pada bagian “Desain sertifikat dari Canva”.</p>
        </section>
    @else
        <div class="certificate-canva-templates">
            @foreach ($templates as $template)
                <article class="submission-card certificate-canva-template">
                    @if ($template['thumbnail_url'])
                        <img src="{{ $template['thumbnail_url'] }}" alt="" loading="lazy">
                    @endif
                    <div>
                        <h2>{{ $template['title'] }}</h2>
                        <p>ID: <code>{{ $template['id'] }}</code></p>
                        <form method="POST" action="{{ route('admin.certificates.canva.template') }}">
                            @csrf
                            <input type="hidden" name="template_id" value="{{ $template['id'] }}">
                            <button type="submit" class="submission-approve">Pilih template</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
