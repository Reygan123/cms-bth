@extends('layouts.app', ['title' => 'Testimony'])

@section('content')
<style>
    /* Membuat Select2 menjadi Rounded */
.select2-container .select2-selection--single {
    border-radius: 50px !important; /* Agar rounded */
    height: 40px !important; /* Sesuaikan tinggi */
    display: flex;
    align-items: center;
    padding: 5px 10px;
    border: 1px solid #ced4da !important;
}

/* Mengatur panah di Select2 agar posisinya bagus */
.select2-container--default .select2-selection--single .select2-selection__arrow {
    top: 45% !important;
    right: 10px;
    transform: translateY(-50%) !important;
}
</style>
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    @foreach ($juduls as $title)
                    <div class="title-section">
                        <h4 class="text-center">{!!$title->title!!}</h4>
                        <div class="text-center mt-2">{!!$title->description!!}</div>
                        <div class="btn-center mt-4">
                            <div class="flex">
                                <a href="{{ route('admin.judul.edit', $title->id) }}" class="btn btn-primary btn btn-rounded"><span class="btn-icon-left text-primary"><i class="fa-solid fa-pen-to-square"></i></span>Edit Title</a>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="row justify-content-between">
                        <div class="col-sm-6 d-flex align-items-center" style="gap: 8px;">
                            <a href="{{ route('admin.testimony.create') }}" class="btn btn-primary btn btn-rounded"><span class="btn-icon-left text-primary"><i class="fa-solid fa-pen-to-square"></i></span>Add</a>
                            <form id="sync-testimony-form" action="{{ route('admin.testimony.sync') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="button" onclick="confirmSyncTestimony()" class="btn btn-success btn-rounded">
                                    <i class="fa-solid fa-rotate mr-1"></i> Sync Testimoni Terbaru
                                </button>
                            </form>
                        </div>
                        <div class="col-sm-6">
                            <form action="{{ route('admin.testimony.index') }}" method="GET" class="d-flex">
                                <select name="program_id" class=" js-example-basic-single form-control rounded-pill" onchange="this.form.submit()" >
                                        <option value="">Semua Program</option>
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}" 
                                                    {{ request('program_id') == $program->id ? 'selected' : '' }}>
                                                {{ $program->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                <input class="form-control input-rounded ml-4" type="text" name="q" value="{{ request()->query('q') }}" placeholder="Search" aria-label="Search">
                                <button class="btn btn-primary btn-rounded ml-4" type="submit">Search</button>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive mt-4">
                        <table class="table table-responsive-sm">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Title & Description</th>
                                    <th>Image</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($testimonies as $t)
                                <tr>
                                    <th>{{ $loop->iteration }}</th>
                                    <td>
                                        <h6>{{ $t->name }} | {{ $t->title }}</h6>
                                        <b><?php echo e($t->program_id ? ($t->program?->name ?? 'N/A') : 'N/A'); ?></b>
                                        <div>{!! $t->description !!}</div>
                                        <div class="flex">
                                            <a href="{{ route('admin.testimony.edit', $t->id) }}" class="badge badge-primary mr-2 badge-rounded">Edit</a>
                                            <a onClick="destroy(this.id)" id="{{ $t->id }}" class="badge badge-danger badge-rounded text-white">Delete</a>
                                        </div>
                                    </td>
                                    <td>
                                        <img src="{{ $t->image ? asset(Str::startsWith($t->image, ['http://', 'https://']) ? $t->image : (Str::startsWith($t->image, 'storage/') ? $t->image : (Str::startsWith($t->image, ['testimonials/', 'testimonies/']) ? 'storage/' . $t->image : 'storage/testimonies/' . $t->image))) : asset('admin/images/default-avatar.svg') }}" onerror="this.onerror=null;this.src='{{ asset('admin/images/default-avatar.svg') }}';" class="admin-index-image">
                                    </td>
                                </tr>
                                @empty
                                <div class="bg-red text-white text-center">
                                    Data Belum Tersedia!
                                </div>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        {{ $testimonies->links() }}
                                    </ul>
                                </nav>
            </div>
        </div>
    </div>
</div>

<script>
    //ajax delete
    function destroy(id) {
        var id = id;
        var token = $("meta[name='csrf-token']").attr("content");

        Swal.fire({
            title: 'APAKAH KAMU YAKIN ?',
            text: "INGIN MENGHAPUS DATA INI!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            cancelButtonText: 'BATAL',
            confirmButtonText: 'YA, HAPUS!',
        }).then((result) => {
            if (result.isConfirmed) {
                //ajax delete
                jQuery.ajax({
                    url: `/admin/testimony/${id}`,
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
                                timer: 3000
                            }).then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'GAGAL!',
                                text: 'DATA GAGAL DIHAPUS!',
                                showConfirmButton: false,
                                timer: 3000
                            }).then(function() {
                                location.reload();
                            });
                        }
                    }
                });
            }
        })
    }
    function confirmSyncTestimony() {
        Swal.fire({
            title: 'SYNC TESTIMONI TERBARU?',
            text: "Semua data testimoni lama akan diganti dengan data testimoni terbaru dari seeder.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#d33',
            cancelButtonText: 'BATAL',
            confirmButtonText: 'YA, SYNC SEKARANG!',
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('sync-testimony-form').submit();
            }
        });
    }
</script>

<script>
    $('.js-example-basic-single').select2({
        placeholder: 'Pilih Program Studi',
    });
</script>
@endsection