<?php

namespace Tests\Unit\Staff;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Receiving;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class PurchaseAndReceivingModelTest extends TestCase
{
    public function test_purchase_calculates_total_cost_and_formatting_from_loaded_items(): void
    {
        $purchase = new Purchase(['status' => 'draft']);
        $purchase->setRelation('items', new Collection([
            new PurchaseItem(['qty_ordered' => 10, 'unit_price' => 14000]),
            new PurchaseItem(['qty_ordered' => 5, 'unit_price' => 32000]),
        ]));

        $this->assertSame(300000.0, $purchase->total_cost);
        $this->assertSame('Rp 300.000', $purchase->formatted_total_cost);
        $this->assertSame(2, $purchase->total_items_count);
    }

    public function test_purchase_state_guards_and_status_labels(): void
    {
        $draft = new Purchase(['status' => 'draft']);
        $this->assertTrue($draft->canBeEdited());
        $this->assertTrue($draft->canBeOrdered());
        $this->assertFalse($draft->canReceive());
        $this->assertSame('Draft', $draft->status_label);

        $ordered = new Purchase(['status' => 'ordered']);
        $this->assertFalse($ordered->canBeEdited());
        $this->assertFalse($ordered->canBeOrdered());
        $this->assertTrue($ordered->canReceive());
        $this->assertSame('Menunggu Cek', $ordered->status_label);

        $partial = new Purchase(['status' => 'received_partial']);
        $this->assertTrue($partial->canReceive());
        $this->assertSame('Sebagian Diterima', $partial->status_label);

        $received = new Purchase(['status' => 'received']);
        $this->assertFalse($received->canReceive());
        $this->assertSame('Selesai', $received->status_label);
    }

    public function test_purchase_item_subtotal_and_formatting(): void
    {
        $item = new PurchaseItem([
            'qty_ordered' => 12.5,
            'unit_price' => 20000,
        ]);

        $this->assertSame(250000.0, $item->subtotal);
        $this->assertSame('Rp 250.000', $item->formatted_subtotal);
        $this->assertSame('Rp 20.000', $item->formatted_unit_price);
    }

    public function test_receiving_state_guards_and_labels(): void
    {
        $draft = new Receiving(['status' => 'draft', 'is_locked' => false]);
        $this->assertTrue($draft->isDraft());
        $this->assertTrue($draft->canBeEdited());
        $this->assertTrue($draft->canBeConfirmed());
        $this->assertTrue($draft->canBeVoided());
        $this->assertFalse($draft->canRequestCorrection());
        $this->assertSame('Draft', $draft->status_label);

        $lockedDraft = new Receiving(['status' => 'draft', 'is_locked' => true]);
        $this->assertFalse($lockedDraft->canBeEdited());

        $confirmed = new Receiving(['status' => 'confirmed', 'is_locked' => true]);
        $this->assertTrue($confirmed->isConfirmed());
        $this->assertFalse($confirmed->canBeConfirmed());
        $this->assertFalse($confirmed->canBeVoided());
        $this->assertTrue($confirmed->canRequestCorrection());
        $this->assertSame('Terkonfirmasi', $confirmed->status_label);

        $voided = new Receiving(['status' => 'voided']);
        $this->assertTrue($voided->isVoided());
        $this->assertFalse($voided->canRequestCorrection());
        $this->assertSame('Dibatalkan', $voided->status_label);
    }

    public function test_stock_movement_labels_and_direction_badges(): void
    {
        $in = new StockMovement(['movement_type' => 'RECEIVE_IN', 'direction' => 'IN']);
        $this->assertSame('Penerimaan Bahan', $in->movement_type_label);
        $this->assertSame('badge-in', $in->direction_badge_class);

        $out = new StockMovement(['movement_type' => 'PRODUCTION_OUT', 'direction' => 'OUT']);
        $this->assertSame('Pemakaian Produksi', $out->movement_type_label);
        $this->assertSame('badge-out', $out->direction_badge_class);

        $disposal = new StockMovement(['movement_type' => 'DISPOSAL_OUT', 'direction' => 'OUT']);
        $this->assertSame('Pembuangan / Limbah', $disposal->movement_type_label);

        $voidReversal = new StockMovement(['movement_type' => 'VOID_REVERSAL', 'direction' => 'IN']);
        $this->assertSame('Pembalikan (Void)', $voidReversal->movement_type_label);
    }
}
