<?php

namespace Weboldalnet\WebshopAiDefault\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Ékezet- és kisbetű-független szöveges keresés (2026-11-30, Dr. Juice H3): „szajoblogeto” és „SZÁJÖBLÖGETŐ” ugyanazt
 * találja, mint „szájöblögető”. A keresett szót PHP-ban, az oszlopot SQL-ben ugyanazzal a táblával egyszerűsítjük
 * (kisbetű, ékezet le), és a kettőt hasonlítjuk össze.
 *
 * Az `unaccent` kiterjesztés helyett `translate(lower(oszlop), …)`: PostgreSQL 9.4-en is fut, és nem kell hozzá
 * kiterjesztést telepíteni a szerveren. A táblában a nagybetűs ékezetesek is ott vannak, mert a `lower()` a
 * C/POSIX nyelvi beállítású adatbázisban csak az ASCII betűket kisbetűsíti.
 */
final class WebshopSearchText
{
    /** Ékezetes kisbetű => alapbetű; a nagybetűs párjuk a map()-ben kerül mellé. */
    private const LOWER = [
        'a' => 'áàâäãåāăą',
        'c' => 'çćč',
        'd' => 'ďđ',
        'e' => 'éèêëēęě',
        'i' => 'íìîïī',
        'l' => 'ľĺł',
        'n' => 'ñńň',
        'o' => 'óòôöõőøō',
        'r' => 'ŕř',
        's' => 'śšşș',
        't' => 'ťţț',
        'u' => 'úùûüűůū',
        'y' => 'ýÿ',
        'z' => 'źżž',
    ];

    /** @var array<string, string>|null ékezetes betű (kis- és nagybetű) => alapbetű */
    private static ?array $map = null;

    /** A keresett szöveg egyszerűsítve: kisbetű, ékezet nélkül. */
    public static function fold(string $text): string
    {
        return strtr(mb_strtolower($text, 'UTF-8'), self::map());
    }

    /** LIKE-minta a szöveg bármely részére; a beírt % és _ jel betű szerint értendő, nem helyettesítő karakter. */
    public static function containsPattern(string $term): string
    {
        return '%' . addcslashes(self::fold($term), '%_\\') . '%';
    }

    /**
     * Az oszlop (vagy SQL-kifejezés) egyszerűsítve, a fold() párja: translate(lower(oszlop), 'áé…ÁÉ…', 'ae…ae…').
     * Az oszlopnév a hívó kódjából jön (felhasználói adat soha nem kerül ide).
     */
    public static function foldedSql(string $columnSql): string
    {
        return "translate(lower({$columnSql}), '" . implode('', array_keys(self::map())) . "', '" . implode('', self::map()) . "')";
    }

    /**
     * Feltétel: az oszlop ékezettől és kisbetűtől függetlenül tartalmazza a keresett szöveget.
     *
     * @param EloquentBuilder|QueryBuilder $query
     * @return EloquentBuilder|QueryBuilder
     */
    public static function whereContains($query, string $column, string $term, string $boolean = 'and')
    {
        $base = $query instanceof EloquentBuilder ? $query->getQuery() : $query;

        return $query->whereRaw(
            self::foldedSql($base->getGrammar()->wrap($column)) . ' ILIKE ?',
            [self::containsPattern($term)],
            $boolean
        );
    }

    /**
     * @param EloquentBuilder|QueryBuilder $query
     * @return EloquentBuilder|QueryBuilder
     */
    public static function orWhereContains($query, string $column, string $term)
    {
        return self::whereContains($query, $column, $term, 'or');
    }

    /** @return array<string, string> */
    private static function map(): array
    {
        if (self::$map === null) {
            $map = [];
            foreach (self::LOWER as $base => $letters) {
                foreach (mb_str_split($letters, 1, 'UTF-8') as $letter) {
                    $map[$letter] = $base;
                    $map[mb_strtoupper($letter, 'UTF-8')] = $base;
                }
            }
            self::$map = $map;
        }

        return self::$map;
    }
}
