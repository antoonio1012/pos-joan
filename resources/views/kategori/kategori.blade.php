@extends('layouts.home')

@section('content')
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manajemen Kategori</h1>
        <button type="button" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"
                data-toggle="modal" data-target="#categoryModal"
                onclick="openCreateCategoryModal()">
            <i class="fas fa-plus fa-sm text-white-50"></i> Tambah Kategori
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Kategori</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $category->name }}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-warning"
                                            data-toggle="modal" data-target="#categoryModal"
                                            onclick="openEditCategoryModal({{ $category->id }}, '{{ addslashes($category->name) }}')">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form action="{{ route('category.destroy', $category->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Yakin hapus kategori: {{ $category->name }}?')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">Belum ada data kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                 <div class="d-flex justify-content-center mt-3">
                        {{ $categories->appends(request()->query())->links('public.pagination.sb-admin-2') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Kategori -->
<div class="modal fade" id="categoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="categoryForm">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <input type="hidden" name="id" id="categoryId">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Kategori</label>
                        <input type="text" name="name" id="categoryName" class="form-control" required
                               placeholder="Contoh: Alat Tulis, Makanan, Minuman">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>

    // Reset modal saat ditutup
    $('#categoryModal').on('hidden.bs.modal', function () {
        $('#categoryForm')[0].reset();
        $('#formMethod').val('POST');
        $('#categoryId').val('');
        $('#modalTitle').text('Tambah Kategori');
        $('#categoryForm').attr('action', '{{ route("category.store") }}');
    });

    // Buka modal untuk Tambah
    function openCreateCategoryModal() {
        $('#modalTitle').text('Tambah Kategori');
        $('#formMethod').val('POST');
        $('#categoryId').val('');
        $('#categoryName').val('');
        $('#categoryForm').attr('action', '{{ route("category.store") }}');
    }

    // Buka modal untuk Edit
    function openEditCategoryModal(id, name) {
        $('#modalTitle').text('Edit Kategori');
        $('#formMethod').val('PUT');
        $('#categoryId').val(id);
        $('#categoryName').val(name);
        $('#categoryForm').attr('action', '/categories/' + id);
    }

    $('#categoryForm').on('submit', function (e) {
        e.preventDefault();
        const url = $(this).attr('action');
        const isEdit = $('#formMethod').val() === 'PUT';
        const formData = {
            _token: $('input[name="_token"]').val(),
            name: $('#categoryName').val(),
            ...(isEdit && { _method: 'PUT' }),
            ...(isEdit && { id: $('#categoryId').val() })
        };

        // Selalu kirim sebagai POST + spoofing _method=PUT (bukan verb PUT asli),
        // supaya tidak kena masalah parsing body pada beberapa server dev/proxy.
        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            success: function (response) {
                $('#categoryModal').modal('hide');
                createToast('success', response.message || 'Data berhasil disimpan!');
                location.reload();
            },
            error: function (xhr) {
                const errorMsg = xhr.responseJSON?.message || 'Terjadi kesalahan!';
                createToast('error', errorMsg);
            }
        });
    });

</script>
@endpush
@endsection
