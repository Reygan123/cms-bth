@extends('layouts.app', ['title' => 'Add Popup Banner'])

@section('content')
<div class="container">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Tambah Popup Banner</h5>
                        <a href="{{ route('admin.popup.index') }}" class="btn btn-light btn-sm">Kembali</a>
                    </div>

                    <form action="{{ route('admin.popup.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group mb-4">
                                    <label class="text-label" for="title">Judul Popup</label>
                                    <input class="form-control" type="text" id="title" name="title"
                                        value="{{ old('title') }}" placeholder="Contoh: PMB Gelombang 1 Resmi Dibuka" required>
                                    @error('title')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-4">
                                    <label class="text-label" for="link">URL Link Tujuan (Opsional)</label>
                                    <input class="form-control" type="text" id="link" name="link"
                                        value="{{ old('link') }}" placeholder="https://pendaftaran.stikesbudiluhurcimahi.ac.id/login atau /jalur-dan-jadwal">
                                    <small class="text-muted">Bisa URL eksternal (https://...) atau route internal (contoh: /jalur-dan-jadwal). Kosongkan jika hanya info gambar.</small>
                                    @error('link')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group mb-4">
                                            <label class="text-label" for="order">Urutan Tampil</label>
                                            <input class="form-control" type="number" id="order" name="order" min="0"
                                                value="{{ old('order', 1) }}">
                                            @error('order')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-sm-6 d-flex align-items-center">
                                        <div class="form-group mb-4 mt-sm-3">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="is_active">Aktifkan Popup</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group mb-4">
                                    <label class="text-gray-700" for="image">Gambar Popup (JPG/PNG/WEBP, maks. 2MB)</label>
                                    <input type="file" class="dropify" data-default-file="" id="image" name="image" accept="image/jpeg,image/png,image/webp" required />
                                    <small class="text-muted d-block mt-1">Rasio disarankan potret 3:4 (contoh: 1080×1440 px) agar tampil proporsional di desktop &amp; mobile.</small>
                                    @error('image')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">SIMPAN</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
