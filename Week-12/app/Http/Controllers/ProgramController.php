<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProgramController extends Controller
{
    public const STATUSES = ['Direncanakan', 'Berjalan', 'Selesai'];

    // READ
    public function index()
    {
        $programs = Program::all();

        return view('programs.index', compact('programs'));
    }

    // CREATE (form)
    public function create()
    {
        return view('programs.create', ['statuses' => self::STATUSES]);
    }

    // CREATE (simpan)
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'required|string',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'image' => 'required|image|max:2048',
        ], [
            'image.required' => 'Gambar program wajib diunggah.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $path = $request->file('image')->store('programs', 'public');
        if ($path === false) {
            throw new RuntimeException('Gambar program gagal disimpan.');
        }

        $data['image'] = $path;
        Program::create($data);

        return redirect()->route('programs.index')->with('success', 'Program berhasil ditambahkan.');
    }

    // UPDATE (form)
    public function edit(Program $program)
    {
        return view('programs.edit', ['program' => $program, 'statuses' => self::STATUSES]);
    }

    // UPDATE (simpan)
    public function update(Request $request, Program $program)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'deskripsi' => 'required|string',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'image' => 'sometimes|nullable|image|max:2048',
        ], [
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $image = $request->file('image');
        unset($data['image']);

        if ($image !== null) {
            $path = $image->store('programs', 'public');
            if ($path === false) {
                throw new RuntimeException('Gambar program gagal disimpan.');
            }

            $data['image'] = $path;
        }

        $oldImage = $program->image;

        $program->update($data);

        // hapus gambar lama kalau diganti
        if (isset($data['image']) && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('programs.index')->with('success', 'Program berhasil diperbarui.');
    }

    // DELETE
    public function destroy(Program $program)
    {
        $image = $program->image;

        $program->delete();

        // hapus file gambarnya juga
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()->route('programs.index')->with('success', 'Program berhasil dihapus.');
    }
}
