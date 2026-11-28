<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileFormSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_captain_can_update_basic_profile_without_documents(): void
    {
        $captain = User::factory()->create([
            'role' => 'driver',
            'name' => 'Original Name',
            'city' => 'El Kharga',
            'phone' => '01012345678',
        ]);

        $response = $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'profile',
            'name' => 'Updated Name',
            'phone' => '01098765432',
            'city' => 'Dakhla',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $captain->refresh();
        $this->assertEquals('Updated Name', $captain->name);
        $this->assertEquals('01098765432', $captain->phone);
        $this->assertEquals('Dakhla', $captain->city);
    }

    public function test_captain_can_update_documents_without_profile_fields(): void
    {
        Storage::fake('local');

        $captain = User::factory()->create([
            'role' => 'driver',
            'name' => 'Captain Name',
            'city' => 'El Kharga',
            'phone' => '01012345678',
            'date_of_birth' => null,
            'vehicle_details' => null,
        ]);

        // Submit ONLY document fields - no name, phone, or city
        $response = $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'documents',
            'date_of_birth' => '2000-01-15',
            'vehicle_details' => 'Toyota Corolla 2020',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $captain->refresh();

        // Profile fields must remain unchanged
        $this->assertEquals('Captain Name', $captain->name);
        $this->assertEquals('El Kharga', $captain->city);
        $this->assertEquals('01012345678', $captain->phone);

        // Document fields must be updated
        $this->assertEquals('2000-01-15', $captain->date_of_birth->format('Y-m-d'));
        $this->assertEquals('Toyota Corolla 2020', $captain->vehicle_details);
    }

    public function test_passenger_cannot_update_documents(): void
    {
        $passenger = User::factory()->create([
            'role' => 'passenger',
            'name' => 'Passenger Name',
            'city' => 'El Kharga',
        ]);

        $response = $this->actingAs($passenger)->put(route('profile.update'), [
            'form_type' => 'documents',
            'vehicle_details' => 'Some Vehicle',
        ]);

        $response->assertStatus(403);
    }

    public function test_captain_can_upload_documents_and_old_files_are_deleted(): void
    {
        Storage::fake('local');

        $captain = User::factory()->create([
            'role' => 'driver',
            'id_front_path' => null,
        ]);

        // First upload
        $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'documents',
            'id_front' => UploadedFile::fake()->create('old_id.pdf', 100),
        ]);

        $captain->refresh();
        $oldPath = $captain->id_front_path;
        $this->assertNotNull($oldPath);
        Storage::disk('local')->assertExists($oldPath);

        // Second upload - old file should be deleted
        $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'documents',
            'id_front' => UploadedFile::fake()->create('new_id.pdf', 100),
        ]);

        $captain->refresh();
        $newPath = $captain->id_front_path;

        $this->assertNotEquals($oldPath, $newPath);
        Storage::disk('local')->assertExists($newPath);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_existing_documents_preserved_when_no_new_file_uploaded(): void
    {
        Storage::fake('local');

        $captain = User::factory()->create([
            'role' => 'driver',
        ]);

        // Upload initial document
        $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'documents',
            'id_front' => UploadedFile::fake()->create('id.pdf', 100),
            'vehicle_details' => 'Old Vehicle',
        ]);

        $captain->refresh();
        $originalPath = $captain->id_front_path;

        // Update vehicle details without uploading new document
        $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'documents',
            'vehicle_details' => 'New Vehicle',
        ]);

        $captain->refresh();

        // Document path must be preserved
        $this->assertEquals($originalPath, $captain->id_front_path);
        Storage::disk('local')->assertExists($originalPath);
        $this->assertEquals('New Vehicle', $captain->vehicle_details);
    }

    public function test_missing_form_type_fails_validation(): void
    {
        $captain = User::factory()->create(['role' => 'driver']);

        $response = $this->actingAs($captain)->put(route('profile.update'), [
            'name' => 'New Name',
            'city' => 'Dakhla',
        ]);

        $response->assertSessionHasErrors(['form_type']);
    }

    public function test_invalid_form_type_fails_validation(): void
    {
        $captain = User::factory()->create(['role' => 'driver']);

        $response = $this->actingAs($captain)->put(route('profile.update'), [
            'form_type' => 'invalid',
            'name' => 'New Name',
            'city' => 'Dakhla',
        ]);

        $response->assertSessionHasErrors(['form_type']);
    }
}
