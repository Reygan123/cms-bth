@extends('layouts.app', ['title' => 'Edit Popup Banner'])

@section('content')
<div class="container">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Edit Popup Banner</h5>
                        <a href="{{ route('admin.popup.index') }}" class="btn btn-light btn-sm">Kembali</a>
                    </div>

                    <form action="{{ route('admin.popup.update', $popup->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group mb-4">
                                    <label class="text-label" for="title">Judul Popup</label>
                                    <input class="form-control" type="text" id="title" name="title"
                                        value="{{ old('title', $popup->title) }}" placeholder="Contoh: PMB Gelombang 1 Resmi Dibuka" required>
                                    @error('title')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-4">
                                    <label class="text-label" for="link">URL Link Tujuan (Opsional)</label>
                                    <input class="form-control" type="text" id="link" name="link"
                                        value="{{ old('link', $popup->link) }}" placeholder="https://pendaftaran.stikesbudiluhurcimahi.ac.id/login atau /jalur-dan-jadwal">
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
                                                value="{{ old('order', $popup->order) }}">
                                            @error('order')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-sm-6 d-flex align-items-center">
                                        <div class="form-group mb-4 mt-sm-3">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $popup->is_active) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="is_active">Aktifkan Popup</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group mb-4">
                                    <label class="text-gray-700" for="image">Gambar Popup (Kosongkan jika tidak diubah)</label>
                                    <input type="file" class="dropify" data-default-file="{{ $popup->image ? asset('storage/popups/' . basename($popup->image)) : '' }}" id="image" name="image" accept="image/jpeg,image/png,image/webp" />
                                    <small class="text-muted d-block mt-1">JPG/PNG/WEBP, maks. 2MB. Rasio disarankan 3:4.</small>
                                    @error('image')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">UPDATE</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
