@extends('layouts.admin', ['title' => isset($equipment) ? 'Edit Alat' : 'Tambah Alat'])

@section('content')
    <x-page-header :title="isset($equipment) ? 'Edit Alat' : 'Tambah Alat'"/>

    <form method="POST" action="{{ isset($equipment) ? route('admin.equipments.update', $equipment->id) : route('admin.equipments.store') }}" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4 max-w-2xl">
        @csrf
        @if(isset($equipment))
            @method('PUT')
        @endif

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
            <select name="category_id" class="w-full rounded-lg border-slate-300" required>
                @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $equipment->category_id ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Alat</label>
            <input type="text" name="name" value="{{ old('name', $equipment->name ?? '') }}" class="w-full rounded-lg border-slate-300" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
            <textarea name="description" class="w-full rounded-lg border-slate-300">{{ old('description', $equipment->description ?? '') }}</textarea>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga Sewa / Hari</label>
                <input type="number" name="price_per_day" value="{{ old('price_per_day', $equipment->price_per_day ?? '') }}" class="w-full rounded-lg border-slate-300" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nilai Alat</label>
                <input type="number" name="equipment_value" value="{{ old('equipment_value', $equipment->equipment_value ?? '') }}" class="w-full rounded-lg border-slate-300" required>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Persentase Deposit (%)</label>
                <input type="number" name="deposit_percentage" value="{{ old('deposit_percentage', $equipment->deposit_percentage ?? '') }}" class="w-full rounded-lg border-slate-300" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Stok</label>
                <input type="number" name="stock" value="{{ old('stock', $equipment->stock ?? 1) }}" class="w-full rounded-lg border-slate-300" required>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Foto Alat</label>
            <input type="file" name="image" class="w-full">
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $equipment->is_active ?? true))>
            <label class="text-sm text-slate-700">Aktif</label>
        </div>

        <button type="submit" class="btn-primary">Simpan</button>
    </form>
@endsection
