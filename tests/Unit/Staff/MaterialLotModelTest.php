<?php

namespace Tests\Unit\Staff;

use App\Models\MaterialLot;
use Carbon\Carbon;
use Tests\TestCase;

class MaterialLotModelTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_expired_lot_detection_and_labels(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));

        $lot = new MaterialLot([
            'expiry_date' => '2026-12-04',
        ]);

        $this->assertTrue($lot->isExpired());
        $this->assertFalse($lot->isNearExpired());
        $this->assertSame('expired', $lot->expiry_status);
        $this->assertSame('Kedaluwarsa', $lot->expiry_status_label);
        $this->assertSame('badge-expired', $lot->expiry_badge_class);
    }

    public function test_near_expired_lot_detection_within_seven_days(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));

        $lot3Days = new MaterialLot([
            'expiry_date' => '2026-12-08',
        ]);

        $this->assertFalse($lot3Days->isExpired());
        $this->assertTrue($lot3Days->isNearExpired());
        $this->assertSame('near_expired', $lot3Days->expiry_status);
        $this->assertSame('Mendekati (3 hari)', $lot3Days->expiry_status_label);
        $this->assertSame('badge-near-expired', $lot3Days->expiry_badge_class);
    }

    public function test_safe_lot_and_null_expiry_date_labels(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));

        $safeLot = new MaterialLot([
            'expiry_date' => '2026-12-30',
        ]);

        $this->assertFalse($safeLot->isExpired());
        $this->assertFalse($safeLot->isNearExpired());
        $this->assertSame('safe', $safeLot->expiry_status);
        $this->assertSame('Aman', $safeLot->expiry_status_label);
        $this->assertSame('badge-safe', $safeLot->expiry_badge_class);

        $noExpiryLot = new MaterialLot(['expiry_date' => null]);
        $this->assertSame('-', $noExpiryLot->expiry_status_label);
    }

    public function test_lot_status_label_and_badge_class_mapping(): void
    {
        $available = new MaterialLot(['status' => 'available']);
        $this->assertSame('Tersedia', $available->status_label);
        $this->assertSame('badge-received', $available->status_badge_class);

        $depleted = new MaterialLot(['status' => 'depleted']);
        $this->assertSame('Habis', $depleted->status_label);
        $this->assertSame('badge-draft', $depleted->status_badge_class);

        $voided = new MaterialLot(['status' => 'voided']);
        $this->assertSame('Dibatalkan', $voided->status_label);
        $this->assertSame('badge-cancelled', $voided->status_badge_class);
    }
}
