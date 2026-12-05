<?php

namespace Tests\Unit\Admin;

use App\Support\Keys;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KeysSupportTest extends TestCase
{
    public function test_key_constants_match_expected_schema_conventions(): void
    {
        $this->assertSame('sppg', Keys::SPPG_TABLE);
        $this->assertSame('id_sppg', Keys::SPPG_PK);
        $this->assertSame('id_user', Keys::SPPG_OWNER);
        $this->assertSame('users', Keys::USER_TABLE);
        $this->assertSame('id_user', Keys::USER_PK);
    }

    public function test_keys_helper_registers_foreign_key_constraints_on_blueprint(): void
    {
        $connection = DB::connection();
        $connection->useDefaultSchemaGrammar();
        $blueprint = new Blueprint($connection, 'sample_table');

        $fkSppg = Keys::sppg($blueprint);
        $fkUser = Keys::user($blueprint, 'reviewed_by', nullable: true);
        $fkStaff = Keys::staff($blueprint, 'created_by');

        $this->assertSame('sppg', $fkSppg->on);
        $this->assertSame('id_sppg', $fkSppg->references);
        $this->assertSame('restrict', $fkSppg->onDelete);

        $this->assertSame('users', $fkUser->on);
        $this->assertSame('id_user', $fkUser->references);

        $this->assertSame('staff', $fkStaff->on);
        $this->assertSame('id', $fkStaff->references);
    }
}
