<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_program_image_is_uploaded_saved_and_displayed(): void
    {
        Storage::fake('public');

        $this->post('/programs', [
            'nama' => 'Program Pendidikan',
            'deskripsi' => 'Deskripsi program.',
            'status' => 'Berjalan',
            'image' => UploadedFile::fake()->image('program.jpg'),
        ])->assertRedirect(route('programs.index'));

        $program = Program::firstOrFail();

        $this->assertSame('Program Pendidikan', $program->nama);
        $this->assertNotEmpty($program->image);
        Storage::disk('public')->assertExists($program->image);

        $this->get(route('programs.index'))
            ->assertOk()
            ->assertSee('storage/'.$program->image)
            ->assertSee('alt="Gambar Program Pendidikan"', false);
    }

    public function test_program_image_is_required_and_must_be_an_image_within_the_size_limit(): void
    {
        Storage::fake('public');

        $programData = [
            'nama' => 'Program Pendidikan',
            'deskripsi' => 'Deskripsi program.',
            'status' => 'Berjalan',
        ];

        $this->from(route('programs.create'))
            ->post('/programs', $programData)
            ->assertSessionHasErrors('image');

        $this->from(route('programs.create'))
            ->post('/programs', $programData + [
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('image');

        $this->from(route('programs.create'))
            ->post('/programs', $programData + [
                'image' => UploadedFile::fake()->image('besar.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('programs', 0);
    }

    public function test_program_image_is_optional_when_updating_an_existing_program(): void
    {
        $program = Program::create([
            'nama' => 'Program Pendidikan',
            'deskripsi' => 'Deskripsi awal.',
            'status' => 'Berjalan',
            'image' => null,
        ]);

        $this->put(route('programs.update', $program), [
            'nama' => 'Program Pendidikan Baru',
            'deskripsi' => 'Deskripsi diperbarui.',
            'status' => 'Selesai',
        ])->assertRedirect(route('programs.index'));

        $this->assertDatabaseHas('programs', [
            'id' => $program->id,
            'nama' => 'Program Pendidikan Baru',
            'image' => null,
        ]);
    }
}
