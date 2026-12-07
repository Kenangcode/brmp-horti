<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_inventory(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('inventory.store'), [
            'name' => 'AB Mix Pekatan A',
            'category' => 'nutrisi',
            'unit' => 'ml',
            'quantity' => 500,
            'minimum_quantity' => 100,
            'notes' => 'Simpan di tempat sejuk.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $item = InventoryItem::firstOrFail();
        $this->assertSame('AB Mix Pekatan A', $item->name);
        $this->assertFalse($item->isLowStock());

        $this->actingAs($user)->patch(route('inventory.update', $item), [
            'name' => 'AB Mix Pekatan A',
            'category' => 'nutrisi',
            'unit' => 'ml',
            'quantity' => 50,
            'minimum_quantity' => 100,
        ])->assertRedirect();

        $this->assertTrue($item->fresh()->isLowStock());

        $this->actingAs($user)
            ->delete(route('inventory.destroy', $item))
            ->assertRedirect();

        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    public function test_user_can_upload_replace_and_remove_inventory_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('inventory.store'), [
            'name' => 'Pupuk Organik',
            'category' => 'nutrisi',
            'unit' => 'kg',
            'quantity' => 10,
            'minimum_quantity' => 2,
            'unit_price' => 25000,
            'image' => UploadedFile::fake()->image('pupuk.png', 300, 300),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $item = InventoryItem::firstOrFail();
        $firstImage = $item->image_path;

        $this->assertNotNull($firstImage);
        $this->assertSame(250000.0, $item->totalValue());
        Storage::disk('public')->assertExists($firstImage);

        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee($item->imageUrl(), false);

        $this->actingAs($user)->patch(route('inventory.update', $item), [
            'name' => 'Pupuk Organik',
            'category' => 'nutrisi',
            'unit' => 'kg',
            'quantity' => 8,
            'minimum_quantity' => 2,
            'unit_price' => 26000,
            'image' => UploadedFile::fake()->image('pupuk-baru.jpg', 300, 300),
        ])->assertRedirect();

        $item->refresh();
        $secondImage = $item->image_path;

        $this->assertNotSame($firstImage, $secondImage);
        Storage::disk('public')->assertMissing($firstImage);
        Storage::disk('public')->assertExists($secondImage);

        $this->actingAs($user)->patch(route('inventory.update', $item), [
            'name' => 'Pupuk Organik',
            'category' => 'nutrisi',
            'unit' => 'kg',
            'quantity' => 8,
            'minimum_quantity' => 2,
            'unit_price' => 26000,
            'remove_image' => 1,
        ])->assertRedirect();

        $this->assertNull($item->fresh()->image_path);
        Storage::disk('public')->assertMissing($secondImage);
    }

    public function test_inventory_page_is_accessible(): void
    {
        $user = User::factory()->create();
        InventoryItem::create([
            'name' => 'AB Mix',
            'category' => 'nutrisi',
            'unit' => 'kg',
            'quantity' => 10,
            'minimum_quantity' => 2,
            'unit_price' => 25000,
        ]);

        $this->actingAs($user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Semua Stok Bahan')
            ->assertSee('Tambah Item')
            ->assertSee('Daftar Stok')
            ->assertSee('Lihat Detail');
    }
}
