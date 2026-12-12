@extends('layouts.admin')

@section('title', 'Dokumen Kerja Sama')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 text-gray-800">Dokumen Kerja Sama</h1>
    <a href="{{ route('admin.partner.index') }}" class="btn btn-primary">
        <i class="fa fa-handshake"></i> Kelola Mitra / Unggah Dokumen
    </a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="thead-light">
                <tr>
                    <th>Nama Mitra</th>
                    <th>Dokumen</th>
                    <th>Diunggah</th>
                    <th width="180">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $document)
                <tr>
                    <td>{{ $document->partner->name }}</td>
                    <td>{{ $document->original_name }}</td>
                    <td>{{ $document->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.partner.document', $document) }}">
                            <i class="fa fa-download"></i> Unduh
                        </a>
                        <form action="{{ route('admin.partner.document.destroy', $document) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus dokumen ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted">Belum ada dokumen kerja sama.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
