<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WilayahControllerTest extends TestCase
{
    public function test_it_loads_districts_using_dotted_regency_codes(): void
    {
        Http::fake([
            'https://wilayah.id/api/districts/31.71.json' => Http::response([
                'data' => [
                    ['code' => '31.71.01', 'name' => 'Gambir'],
                ],
            ]),
        ]);

        $this->getJson('/wilayah/kecamatan/31.71')
            ->assertOk()
            ->assertJsonPath('data.0.code', '31.71.01');
    }

    public function test_it_loads_villages_using_dotted_district_codes(): void
    {
        Http::fake([
            'https://wilayah.id/api/villages/31.71.01.json' => Http::response([
                'data' => [
                    ['code' => '31.71.01.1001', 'name' => 'Gambir'],
                ],
            ]),
        ]);

        $this->getJson('/wilayah/desa/31.71.01')
            ->assertOk()
            ->assertJsonPath('data.0.code', '31.71.01.1001');
    }

    public function test_it_rejects_region_codes_with_invalid_formats(): void
    {
        Http::fake();

        $this->getJson('/wilayah/kecamatan/3171')->assertUnprocessable();
        $this->getJson('/wilayah/desa/317101')->assertUnprocessable();

        Http::assertNothingSent();
    }
}
