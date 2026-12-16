<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Legal;
use Illuminate\Support\Facades\Storage;

class LegalController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $legals = Legal::all()->map(function ($legal) {
            $filePath = null;
            if (!empty($legal->file)) {
                $cleanFile = ltrim($legal->file, '/');
                if (str_starts_with($cleanFile, 'http://') || str_starts_with($cleanFile, 'https://')) {
                    $filePath = $cleanFile;
                } elseif (str_starts_with($cleanFile, 'storage/')) {
                    $filePath = '/' . $cleanFile;
                } elseif (str_starts_with($cleanFile, 'files/')) {
                    $filePath = '/storage/' . $cleanFile;
                } else {
                    $filePath = '/storage/files/' . $cleanFile;
                }
            } elseif (!empty($legal->image) && str_ends_with(strtolower($legal->image), '.pdf')) {
                $cleanImage = ltrim($legal->image, '/');
                $filePath = str_starts_with($cleanImage, 'storage/') ? '/' . $cleanImage : '/storage/' . $cleanImage;
            }

            return [
                'id'          => $legal->id,
                'title'       => $legal->title,
                'description' => $legal->description,
                'image'       => $legal->image,
                'file'        => $filePath,
            ];
        });

        return response()->json($legals, 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
