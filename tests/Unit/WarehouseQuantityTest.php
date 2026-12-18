<?php

use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehousePosition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Alcune migrazioni usano SQL specifico di MySQL e non girano su SQLite:
    // si creano solo le tabelle necessarie, nel database in memoria
    expect(config('database.connections.' . config('database.default') . '.database'))->toBe(':memory:');

    Schema::create('warehouse_positions', function (Blueprint $table) {
        $table->id();
        $table->string('warehouse_position')->unique();
        $table->boolean('started')->default(false);
        $table->integer('quantity')->nullable();
        $table->timestamps();
    });

    Schema::create('warehouses', function (Blueprint $table) {
        $table->id();
        $table->foreignId('warehouse_position_id');
        foreach (['heat', 'product_code', 'product_description', 'production_order', 'notes', 'format', 'pending_code'] as $column) {
            $table->string($column)->nullable();
        }
        $table->boolean('pending')->default(false);
        $table->boolean('started')->default(false);
        $table->integer('created_by')->nullable();
        $table->integer('updated_by')->nullable();
        $table->timestamp('received_at')->nullable();
        $table->timestamps();
    });

    $this->actingAs((new User)->forceFill(['id' => 1]));
});

function quantityOf(string $position): ?int
{
    return WarehousePosition::where('warehouse_position', $position)->first()->quantity;
}

test('adding goods sets the quantity and then sums it', function (string $url, string $field) {
    $this->postJson($url, [$field => 'A1', 'quantity' => 5])->assertCreated();
    expect(quantityOf('A1'))->toBe(5);

    $this->postJson($url, [$field => 'A1', 'quantity' => 3])->assertCreated();
    expect(quantityOf('A1'))->toBe(8);

    $this->postJson($url, [$field => 'A1', 'quantity' => null])->assertCreated();
    expect(quantityOf('A1'))->toBe(8);
})->with([
    'posizioni' => ['/api/warehouse', 'warehouse_position'],
    'lamiere' => ['/api/sheets', 'position'],
]);

test('adding goods to a position without quantity does not lose the value', function (string $url, string $field) {
    WarehousePosition::create(['warehouse_position' => 'A1']);

    $this->postJson($url, [$field => 'A1', 'quantity' => 4])->assertCreated();

    expect(quantityOf('A1'))->toBe(4);
})->with([
    'posizioni' => ['/api/warehouse', 'warehouse_position'],
    'lamiere' => ['/api/sheets', 'position'],
]);

test('editing goods replaces the quantity', function () {
    $this->postJson('/api/warehouse', ['warehouse_position' => 'A1', 'quantity' => 5])->assertCreated();

    $this->putJson('/api/warehouse/' . Warehouse::first()->id, [
        'warehouse_position' => 'A1',
        'quantity' => 2,
        'product_code' => 'P1',
        'production_order' => '',
        'product_description' => '',
    ])->assertOk();

    expect(quantityOf('A1'))->toBe(2);
});

test('renaming keeps the quantity and merging sums it', function () {
    $this->postJson('/api/warehouse', ['warehouse_position' => 'A1', 'quantity' => 5])->assertCreated();
    $this->postJson('/api/warehouse', ['warehouse_position' => 'B1', 'quantity' => 2])->assertCreated();
    $id = WarehousePosition::where('warehouse_position', 'A1')->value('id');

    $this->putJson("/api/warehouse/positions/{$id}", ['warehouse_position' => 'A2'])->assertOk();
    expect(quantityOf('A2'))->toBe(5);

    $this->putJson("/api/warehouse/positions/{$id}", ['warehouse_position' => 'B1'])->assertOk();
    expect(quantityOf('B1'))->toBe(7);
});

test('export returns every filtered position', function () {
    foreach (range(1, 25) as $i) {
        $this->postJson('/api/warehouse', ['warehouse_position' => "A{$i}", 'quantity' => $i])->assertCreated();
    }
    $this->postJson('/api/warehouse', ['warehouse_position' => 'B1', 'product_code' => 'P1'])->assertCreated();
    $this->postJson('/api/warehouse', ['pending' => true, 'pending_code' => 'X'])->assertCreated();

    $this->getJson('/api/warehouse?pending=0')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('pagination.total', 26);
    $this->getJson('/api/warehouse/export?pending=0')->assertOk()->assertJsonCount(26, 'data');
    $this->getJson('/api/warehouse/export?pending=0&search=P1')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.warehouses.0.product_code', 'P1');
});
