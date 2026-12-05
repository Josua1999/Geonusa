<?php

namespace Database\Seeders;

use App\Models\Developer;
use App\Models\PowerPlant;
use App\Models\Wkp;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class SyncPltpPowerGridCoordinatesSeeder extends Seeder
{
    /**
     * Exact PLTP / RUPTL FTP2 coordinates from indonesia_power_map_generators.csv.
     */
    private const WKP_COORDINATES = [
        'wkp-kamojang-darajat' => [-7.1397600, 107.7857900],
        'wkp-wayang-windu' => [-7.1979700, 107.6259800],
        'wkp-patuha' => [-7.1840000, 107.4225600],
        'wkp-gunung-salak' => [-6.7405200, 106.6728200],
        'wkp-karaha-bodas' => [-7.1478300, 108.0843700],
        'wkp-dieng' => [-7.2262900, 109.8972900],
        'wkp-blawan-ijen' => [-8.0566200, 114.1675300],
        'wkp-gunung-sibayak-gunung-sinabung' => [3.2262100, 98.5137700],
        'wkp-sarulla' => [1.8207800, 99.0886300],
        'wkp-sorik-marapi' => [0.7150500, 99.5707100],
        'wkp-muara-laboh' => [-1.6013100, 101.1469800],
        'wkp-rantau-dedap' => [-4.2225000, 103.3825100],
        'wkp-lumut-balai' => [-4.1979200, 103.6485900],
        'wkp-ulubelu' => [-5.3076700, 104.5748900],
        'wkp-lahendong-tompaso' => [1.2545500, 124.8221500],
        'wkp-ulumbu' => [-8.7260500, 120.4355100],
        'wkp-sokoria' => [-8.7929800, 121.7660800],
        'wkp-gunung-tangkuban-perahu' => [-6.7533100, 107.6079200],
        'wkp-baturaden' => [-7.3148200, 109.2294900],
        'wkp-gunung-ungaran' => [-7.1573600, 110.4091900],
        'wkp-tabanan-bedugul' => [-8.2848000, 115.1712800],
        'wkp-tulehu' => [-3.5872000, 128.2989000],
    ];

    /**
     * Operational PLTP coordinates & WKP ownership matching indonesia_power_map_generators.csv.
     * Format: slug => [lat, lon, wkp_slug]
     */
    private const POWER_PLANT_COORDINATES = [
        'pltp-kamojang' => [-7.1397600, 107.7857900, 'wkp-kamojang-darajat'],
        'pltp-darajat' => [-7.2177900, 107.7275100, 'wkp-kamojang-darajat'],
        'pltp-wayang-windu' => [-7.1979700, 107.6259800, 'wkp-wayang-windu'],
        'pltp-patuha' => [-7.1840000, 107.4225600, 'wkp-patuha'],
        'pltp-gunung-salak' => [-6.7405200, 106.6728200, 'wkp-gunung-salak'],
        'pltp-karaha' => [-7.1478300, 108.0843700, 'wkp-karaha-bodas'],
        'pltp-dieng' => [-7.2262900, 109.8972900, 'wkp-dieng'],
        'pltp-blawan-ijen' => [-8.0566200, 114.1675300, 'wkp-blawan-ijen'],
        'pltp-sibayak' => [3.2262100, 98.5137700, 'wkp-gunung-sibayak-gunung-sinabung'],
        'pltp-sarulla' => [1.8207800, 99.0886300, 'wkp-sarulla'],
        'pltp-sorik-marapi' => [0.7150500, 99.5707100, 'wkp-sorik-marapi'],
        'pltp-muara-laboh' => [-1.6013100, 101.1469800, 'wkp-muara-laboh'],
        'pltp-rantau-dedap' => [-4.2225000, 103.3825100, 'wkp-rantau-dedap'],
        'pltp-lumut-balai' => [-4.1979200, 103.6485900, 'wkp-lumut-balai'],
        'pltp-ulubelu' => [-5.3076700, 104.5748900, 'wkp-ulubelu'],
        'pltp-lahendong' => [1.2545500, 124.8221500, 'wkp-lahendong-tompaso'],
        'pltp-ulumbu' => [-8.7260500, 120.4355100, 'wkp-ulumbu'],
        'pltp-sokoria' => [-8.7929800, 121.7660800, 'wkp-sokoria'],
    ];

    public function run(): void
    {
        self::sync();
    }

    /**
     * Synchronize WKP and PowerPlant coordinates to the kelistrikan dataset.
     */
    public static function sync(): void
    {
        if (! Schema::hasTable('wkp') || ! Schema::hasTable('power_plants')) {
            return;
        }

        foreach (self::WKP_COORDINATES as $slug => [$lat, $lon]) {
            Wkp::where('slug', $slug)->update([
                'latitude' => $lat,
                'longitude' => $lon,
            ]);
        }

        $wkpIdsBySlug = Wkp::whereIn('slug', array_column(self::POWER_PLANT_COORDINATES, 2))
            ->pluck('id', 'slug');

        $ijenWkpId = $wkpIdsBySlug->get('wkp-blawan-ijen');
        if ($ijenWkpId) {
            $medcoDevId = Developer::where('slug', 'pt-medco-power-indonesia')->value('id');
            PowerPlant::updateOrCreate(
                ['slug' => 'pltp-blawan-ijen'],
                [
                    'wkp_id' => $ijenWkpId,
                    'name' => 'PLTP Blawan Ijen',
                    'code' => 'PLTP-IJN',
                    'latitude' => -8.0566200,
                    'longitude' => 114.1675300,
                    'installed_capacity_mw' => 34.50,
                    'type' => 'binary',
                    'status' => 'operational',
                    'commercial_operation_date' => '2025-02-01',
                    'developer_id' => $medcoDevId,
                    'description' => 'Pembangkit Listrik Tenaga Panas Bumi (PLTP) Ijen Unit 1 di Bondowoso & Banyuwangi, Jawa Timur yang terhubung langsung ke grid transmisi 150 kV.',
                ]
            );
        }

        foreach (self::POWER_PLANT_COORDINATES as $slug => [$lat, $lon, $wkpSlug]) {
            $payload = [
                'latitude' => $lat,
                'longitude' => $lon,
            ];
            if ($wkpId = $wkpIdsBySlug->get($wkpSlug)) {
                $payload['wkp_id'] = $wkpId;
            }
            PowerPlant::where('slug', $slug)->update($payload);
        }
    }
}
