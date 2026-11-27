<?php

namespace Weboldalnet\WebshopAiDefault\Statistics;

/**
 * Magyar irányítószámból megye (2026-11-27) — a statisztika „Megyék” megoszlásához.
 *
 * KÖZELÍTŐ: a Magyar Posta körzetei nagyrészt megyehatárt követnek, ezért az első két számjegy (néhány ismert
 * eltérésnél három) adja a megyét. Megyehatár menti kistelepüléseknél előfordulhat eltérés; a grafikon súgója jelzi.
 */
final class HungarianCounty
{
    /** Három számjegyű kivételek (a két számjegyű szabály előtt). */
    private const BY_PREFIX3 = [
        '206' => 'Fejér',
        '264' => 'Nógrád', '265' => 'Nógrád', '266' => 'Nógrád', '267' => 'Nógrád', '268' => 'Nógrád', '269' => 'Nógrád',
        '306' => 'Nógrád', '307' => 'Nógrád',
        '700' => 'Fejér', '701' => 'Fejér',
        '810' => 'Veszprém', '818' => 'Veszprém', '819' => 'Veszprém',
        '836' => 'Zala', '837' => 'Zala', '838' => 'Zala', '839' => 'Zala',
        '874' => 'Zala', '875' => 'Zala', '876' => 'Zala', '877' => 'Zala', '878' => 'Zala', '879' => 'Zala',
    ];

    private const BY_PREFIX2 = [
        '10' => 'Budapest', '11' => 'Budapest', '12' => 'Budapest',
        '20' => 'Pest', '21' => 'Pest', '22' => 'Pest', '23' => 'Pest', '26' => 'Pest', '27' => 'Pest',
        '24' => 'Fejér', '80' => 'Fejér', '81' => 'Fejér',
        '25' => 'Komárom-Esztergom', '28' => 'Komárom-Esztergom', '29' => 'Komárom-Esztergom',
        '30' => 'Heves', '32' => 'Heves', '33' => 'Heves',
        '31' => 'Nógrád',
        '34' => 'Borsod-Abaúj-Zemplén', '35' => 'Borsod-Abaúj-Zemplén', '36' => 'Borsod-Abaúj-Zemplén',
        '37' => 'Borsod-Abaúj-Zemplén', '38' => 'Borsod-Abaúj-Zemplén', '39' => 'Borsod-Abaúj-Zemplén',
        '40' => 'Hajdú-Bihar', '41' => 'Hajdú-Bihar', '42' => 'Hajdú-Bihar',
        '43' => 'Szabolcs-Szatmár-Bereg', '44' => 'Szabolcs-Szatmár-Bereg', '45' => 'Szabolcs-Szatmár-Bereg',
        '46' => 'Szabolcs-Szatmár-Bereg', '47' => 'Szabolcs-Szatmár-Bereg', '48' => 'Szabolcs-Szatmár-Bereg',
        '49' => 'Szabolcs-Szatmár-Bereg',
        '50' => 'Jász-Nagykun-Szolnok', '51' => 'Jász-Nagykun-Szolnok', '52' => 'Jász-Nagykun-Szolnok',
        '53' => 'Jász-Nagykun-Szolnok', '54' => 'Jász-Nagykun-Szolnok',
        '55' => 'Békés', '56' => 'Békés', '57' => 'Békés', '58' => 'Békés', '59' => 'Békés',
        '60' => 'Bács-Kiskun', '61' => 'Bács-Kiskun', '62' => 'Bács-Kiskun', '63' => 'Bács-Kiskun',
        '64' => 'Bács-Kiskun', '65' => 'Bács-Kiskun',
        '66' => 'Csongrád-Csanád', '67' => 'Csongrád-Csanád', '68' => 'Csongrád-Csanád', '69' => 'Csongrád-Csanád',
        '70' => 'Tolna', '71' => 'Tolna', '72' => 'Tolna',
        '73' => 'Baranya', '76' => 'Baranya', '77' => 'Baranya', '78' => 'Baranya', '79' => 'Baranya',
        '74' => 'Somogy', '75' => 'Somogy', '86' => 'Somogy', '87' => 'Somogy',
        '82' => 'Veszprém', '83' => 'Veszprém', '84' => 'Veszprém', '85' => 'Veszprém',
        '88' => 'Zala', '89' => 'Zala',
        '90' => 'Győr-Moson-Sopron', '91' => 'Győr-Moson-Sopron', '92' => 'Győr-Moson-Sopron',
        '93' => 'Győr-Moson-Sopron', '94' => 'Győr-Moson-Sopron',
        '95' => 'Vas', '96' => 'Vas', '97' => 'Vas', '98' => 'Vas', '99' => 'Vas',
    ];

    /** A megye neve, vagy null, ha az irányítószám nem magyar formátumú (négy számjegy). */
    public static function fromZip(?string $zip): ?string
    {
        $zip = preg_replace('/\D/', '', (string) $zip);
        if (strlen($zip) !== 4) {
            return null;
        }

        return self::BY_PREFIX3[substr($zip, 0, 3)] ?? self::BY_PREFIX2[substr($zip, 0, 2)] ?? null;
    }
}
