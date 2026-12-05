<?php

namespace Tests\Unit\Venues;

use App\Services\Geocoding\MunicipalityGeocodeResolver;
use App\Services\Geocoding\MunicipalityResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MunicipalityResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    #[Test]
    public function resolve_matches_municipality_by_city_name_without_accents(): void
    {
        $cityName = 'Čerešňové';

        $municipalityId = DB::table('municipalities')->insertGetId([
            'fullname' => $cityName,
            'shortname' => $cityName,
            'zip' => '81101',
            'district_id' => 1,
            'region_id' => 1,
            'use' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new MunicipalityResolver)->resolve('Ceresnove');

        $this->assertSame([
            'village_id' => $municipalityId,
            'matched_municipality' => [
                'id' => $municipalityId,
                'fullname' => $cityName,
                'shortname' => $cityName,
                'zip' => '81101',
            ],
            'municipality_match' => [
                'confidence' => 'medium',
                'match_source' => 'city',
            ],
        ], $result);
    }

    #[Test]
    public function resolve_uses_postcode_to_disambiguate_city_match(): void
    {
        DB::table('municipalities')->insert([
            'fullname' => 'Testov',
            'shortname' => 'Testov',
            'zip' => '90001',
            'district_id' => 1,
            'region_id' => 1,
            'use' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $expectedId = DB::table('municipalities')->insertGetId([
            'fullname' => 'Testov',
            'shortname' => 'Testov',
            'zip' => '81101',
            'district_id' => 1,
            'region_id' => 1,
            'use' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new MunicipalityResolver)->resolve('Testov', '811 01');

        $this->assertSame([
            'village_id' => $expectedId,
            'matched_municipality' => [
                'id' => $expectedId,
                'fullname' => 'Testov',
                'shortname' => 'Testov',
                'zip' => '81101',
            ],
            'municipality_match' => [
                'confidence' => 'high',
                'match_source' => 'city_and_postcode',
            ],
        ], $result);
    }

    #[Test]
    public function praha_means_the_czech_capital_unless_the_slovak_postcode_is_given(): void
    {
        $slovak = $this->municipality('praha', 'Praha', '985 11');
        $czech = $this->municipality('praha-cesko', 'Praha (Česko)', '110 00');
        $resolver = new MunicipalityResolver;

        $this->assertSame($czech, $resolver->resolve('Praha')['village_id']);
        $this->assertSame($czech, $resolver->resolve('Praha 5 - Barrandov', '152 00')['village_id']);
        $this->assertSame($slovak, $resolver->resolve('Praha', '985 11')['village_id']);
        $this->assertSame($czech, (new MunicipalityGeocodeResolver)->offline('v Prahe'));
    }

    private function municipality(string $slug, string $name, string $zip): int
    {
        DB::table('municipalities')->updateOrInsert(['slug' => $slug], [
            'fullname' => $name,
            'shortname' => $name,
            'zip' => $zip,
            'district_id' => 0,
            'region_id' => 0,
            'use' => true,
        ]);

        return (int) DB::table('municipalities')->where('slug', $slug)->value('id');
    }

    #[Test]
    public function resolve_returns_null_when_no_municipality_matches(): void
    {
        $result = (new MunicipalityResolver)->resolve('Neexistujuce mesto');

        $this->assertSame([
            'village_id' => null,
            'matched_municipality' => null,
            'municipality_match' => [
                'confidence' => 'none',
                'match_source' => null,
            ],
        ], $result);
    }

    #[Test]
    public function resolve_uses_cache_for_identical_city_and_postcode(): void
    {
        Cache::flush();

        $municipalityId = DB::table('municipalities')->insertGetId([
            'fullname' => 'Cachetown',
            'shortname' => 'Cachetown',
            'zip' => '11111',
            'district_id' => 1,
            'region_id' => 1,
            'use' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $resolver = new MunicipalityResolver;

        $first = $resolver->resolve('Cachetown', '11111');

        DB::table('municipalities')->where('id', $municipalityId)->delete();

        $second = $resolver->resolve('Cachetown', '11111');

        $this->assertSame($first, $second);
        $this->assertSame($municipalityId, $second['village_id']);
    }
}
