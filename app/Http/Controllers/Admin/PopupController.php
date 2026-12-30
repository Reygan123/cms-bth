<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PopupController extends Controller
{
    public function index(Request $request)
    {
        $query = Popup::query();

        if ($request->filled('q')) {
            $search = trim($request->query('q'));
            $query->where('title', 'like', '%' . $search . '%');
        }

        $popups = $query->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.popup.index', compact('popups'));
    }

    public function create()
    {
        return view('admin.popup.create');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
            'link' => 'nullable|string|max:500',
            'order' => 'nullable|integer|min:0',
        ]);

        $image = $request->file('image');
        $image->storeAs('public/popups', $image->hashName());

        $popup = Popup::create([
            'title' => $request->title,
            'image' => $image->hashName(),
            'link' => $request->link,
            'order' => (int) ($request->order ?? 0),
            'is_active' => $request->has('is_active'),
        ]);

        if ($popup) {
            return redirect()->route('admin.popup.index')->with(['success' => 'Data Berhasil Disimpan!']);
        }

        return redirect()->route('admin.popup.index')->with(['error' => 'Data Gagal Disimpan!']);
    }

    public function edit(Popup $popup)
    {
        return view('admin.popup.edit', compact('popup'));
    }

    public function update(Request $request, Popup $popup)
    {
        $this->validate($request, [
            'title' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'link' => 'nullable|string|max:500',
            'order' => 'nullable|integer|min:0',
        ]);

        $data = [
            'title' => $request->title,
            'link' => $request->link,
            'order' => (int) ($request->order ?? 0),
            'is_active' => $request->has('is_active'),
        ];

        if ($request->hasFile('image')) {
            $oldFile = 'public/popups/' . basename($popup->image);
            if ($popup->image && Storage::disk('local')->exists($oldFile)) {
                Storage::disk('local')->delete($oldFile);
            }

            $image = $request->file('image');
            $image->storeAs('public/popups', $image->hashName());
            $data['image'] = $image->hashName();
        }

        $updated = $popup->update($data);

        if ($updated) {
            return redirect()->route('admin.popup.index')->with(['success' => 'Data Berhasil Diupdate!']);
        }

        return redirect()->route('admin.popup.index')->with(['error' => 'Data Gagal Diupdate!']);
    }

    public function toggle(Popup $popup)
    {
        $popup->is_active = !$popup->is_active;
        $popup->save();

        $label = $popup->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.popup.index')->with(['success' => "Popup berhasil {$label}!"]);
    }

    public function destroy($id)
    {
        $popup = Popup::findOrFail($id);
        $oldFile = 'public/popups/' . basename($popup->image);
        if ($popup->image && Storage::disk('local')->exists($oldFile)) {
            Storage::disk('local')->delete($oldFile);
        }

        $popup->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }
}
