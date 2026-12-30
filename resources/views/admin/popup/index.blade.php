@extends('layouts.app', ['title' => 'Popup Banner'])

@section('content')
<div class="container">
    <div class="row">
        <div class="col-lg-12">
            <div class="card mt-4">
                <div class="card-body">
                    <div class="row justify-content-between align-items-center">
                        <div class="col-sm-6 mb-2 mb-sm-0">
                            <a href="{{ route('admin.popup.create') }}" class="btn btn-primary btn-rounded">
                                <span class="btn-icon-left text-primary"><i class="fa-solid fa-pen-to-square"></i></span>Add Popup
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <form action="{{ route('admin.popup.index') }}" method="GET" class="d-flex">
                                <input class="form-control input-rounded" type="text" name="q" value="{{ request()->query('q') }}" placeholder="Search judul popup..." aria-label="Search">
                                <button class="btn btn-primary btn-rounded ml-4" type="submit">Search</button>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive mt-4">
                        <table class="table table-responsive-sm align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Urutan</th>
                                    <th>Judul & Link</th>
                                    <th>Status</th>
                                    <th>Gambar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($popups as $popup)
                                <tr>
                                    <th>{{ $popups->firstItem() + $loop->index }}</th>
                                    <td>{{ $popup->order }}</td>
                                    <td>
                                        <h6 class="mb-1">{{ $popup->title }}</h6>
                                        @if($popup->link)
                                            <div class="text-muted small text-break">{{ $popup->link }}</div>
                                        @else
                                            <div class="text-muted small"><em>Tanpa link</em></div>
                                        @endif
                                        <div class="d-flex mt-3">
                                            <a href="{{ route('admin.popup.edit', $popup->id) }}" class="badge badge-primary mr-2 badge-rounded">Edit</a>
                                            <a href="javascript:void(0)" onClick="destroy(this.id)" id="{{ $popup->id }}" class="badge badge-danger badge-rounded text-white">Delete</a>
                                        </div>
                                    </td>
                                    <td>
                                        <form action="{{ route('admin.popup.toggle', $popup->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm badge badge-rounded border-0 {{ $popup->is_active ? 'badge-success text-white' : 'badge-secondary text-white' }}" title="Klik untuk ubah status">
                                                {{ $popup->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <img src="{{ asset('storage/popups/' . basename($popup->image)) }}" alt="{{ $popup->title }}" class="admin-index-image" style="max-height: 110px; width: auto; border-radius: 6px;">
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Data Popup Banner belum tersedia.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            {{ $popups->links() }}
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function destroy(id) {
        var token = $("meta[name='csrf-token']").attr("content");

        Swal.fire({
            title: 'APAKAH KAMU YAKIN ?',
            text: "INGIN MENGHAPUS DATA POPUP INI!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'BATAL',
            confirmButtonText: 'YA, HAPUS!',
        }).then((result) => {
            if (result.isConfirmed) {
                jQuery.ajax({
                    url: `/admin/popup/${id}`,
                    data: {
                        "id": id,
                        "_token": token
                    },
                    type: 'DELETE',
                    success: function(response) {
                        if (response.status == "success") {
                            Swal.fire({
                                icon: 'success',
                                title: 'BERHASIL!',
                                text: 'DATA BERHASIL DIHAPUS!',
                                showConfirmButton: false,
                                timer: 2000
                            }).then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'GAGAL!',
                                text: 'DATA GAGAL DIHAPUS!',
                                showConfirmButton: false,
                                timer: 2000
                            }).then(function() {
                                location.reload();
                            });
                        }
                    }
                });
            }
        });
    }
</script>
@endsection
