<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Testimony;
use App\Models\Judul;
use App\Models\Program;
use Illuminate\Support\Str;


class TestimonyController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // Ambil semua program
        $programs = Program::all();

        // Ambil query string dari request
        $query = $request->q;
        $programId = $request->program_id;

        // Filter data testimoni berdasarkan pencarian nama dan program_id jika dipilih
        $testimonies = Testimony::latest()
            ->when($query, function ($queryBuilder) use ($query) {
                $queryBuilder->where('name', 'like', '%' . $query . '%');
            })
            ->when($programId, function ($queryBuilder) use ($programId) {
                $queryBuilder->where('program_id', $programId);
            })
            ->paginate(10);

        // Ambil judul tertua (oldest)
        $juduls = Judul::oldest()->take(1)->get();

        return view('admin.testimony.index', compact('testimonies', 'programs', 'juduls'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $programs = Program::latest()->get();
        return view('admin.testimony.create', compact('programs'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'image' => 'required|image|mimes:jpeg,jpg,png|max:1000',
        ]);

        //upload image
        $image = $request->file('image');
        $image->storeAs('public/testimonies', $image->hashName());
        $image->storeAs('testimonials', $image->hashName(), 'public');
        $image->storeAs('testimonies', $image->hashName(), 'public');

        //save to DB
        $testimony = Testimony::create([
            'image'             => 'testimonials/' . $image->hashName(),
            'name'              => $request->name,
            'title'              => $request->title,
            'slug'              => Str::slug($request->name, '-'),
            'program_id'        => $request->program_id,
            'description'        => $request->description,
            'yt_link'              => $request->yt_link,
            'home'              => $request->home,
            'fakultas_display'              => $request->fakultas_display,


        ]);

        if ($testimony) {
            //redirect dengan pesan sukses
            return redirect()->route('admin.testimony.index')->with(['success' => 'Data Berhasil Disimpan!']);
        } else {
            //redirect dengan pesan error
            return redirect()->route('admin.testimony.index')->with(['error' => 'Data Gagal Disimpan!']);
        }
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Testimony $testimony)
    {
        $programs = Program::latest()->get();
        return view('admin.testimony.edit', compact('testimony', 'programs'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Testimony $testimony)
    {
        $this->validate($request, [
            'name'  => 'required',
            'title'  => 'required',
            'description'  => 'required',
        ]);

        //check jika image kosong
        if ($request->file('image') == '') {

            //update data tanpa image
            $testimony = Testimony::findOrFail($testimony->id);
            $testimony->update([
                'name'              => $request->name,
                'title'              => $request->title,
                'slug'              => Str::slug($request->name, '-'),
                'program_id'        => $request->program_id,
                'description'           => $request->description,
                'yt_link'              => $request->yt_link,
                'home'              => $request->home,
                'fakultas_display'              => $request->fakultas_display,


            ]);
        } else {

            //hapus image lama
            Storage::disk('local')->delete('public/testimonies/' . basename($testimony->image));
        Storage::disk('public')->delete('testimonials/' . basename($testimony->image));
        Storage::disk('public')->delete('testimonies/' . basename($testimony->image));
            Storage::disk('public')->delete('testimonials/' . basename($testimony->image));
            Storage::disk('public')->delete('testimonies/' . basename($testimony->image));

            //upload image baru
            $image = $request->file('image');
            $image->storeAs('public/testimonies', $image->hashName());
        $image->storeAs('testimonials', $image->hashName(), 'public');
        $image->storeAs('testimonies', $image->hashName(), 'public');

            //update dengan image baru
            $testimony = Testimony::findOrFail($testimony->id);
            $testimony->update([
                'image'             => 'testimonials/' . $image->hashName(),
                'name'              => $request->name,
                'title'              => $request->title,
                'slug'               => Str::slug($request->name, '-'),
                'program_id'        => $request->program_id,
                'description'        => $request->description,
                'yt_link'              => $request->yt_link,
                'home'              => $request->home,
                'fakultas_display'              => $request->fakultas_display,


            ]);
        }

        if ($testimony) {
            //redirect dengan pesan sukses
            return redirect()->route('admin.testimony.index')->with(['success' => 'Data Berhasil Diupdate!']);
        } else {
            //redirect dengan pesan error
            return redirect()->route('admin.testimony.index')->with(['error' => 'Data Gagal Diupdate!']);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $testimony = Testimony::findOrFail($id);
        Storage::disk('local')->delete('public/testimonies/' . basename($testimony->image));
        Storage::disk('public')->delete('testimonials/' . basename($testimony->image));
        Storage::disk('public')->delete('testimonies/' . basename($testimony->image));
        $testimony->delete();

        if ($testimony) {
            return response()->json([
                'status' => 'success'
            ]);
        } else {
            return response()->json([
                'status' => 'error'
            ]);
        }
    }

    /**
     * Replace all testimonies from TestimonySeeder without manual SQL import.
     */
    public function syncSeeder()
    {
        $seeder = new \Database\Seeders\TestimonySeeder();
        $inserted = $seeder->run();

        return redirect()
            ->route('admin.testimony.index')
            ->with(['success' => "Berhasil memperbarui {$inserted} data testimoni terbaru!"]);
    }
}
