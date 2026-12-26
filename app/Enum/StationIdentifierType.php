<?php

declare(strict_types=1);

namespace App\Enum;

use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'StationIdentifierType',
    description: 'The type of the station identifier to look up. Not all types are available for every station. Subject to unannounced change.
    * motis – all transitous.org/motis supplied identifiers
    * wikidata_id – ID of wikidata.org
    * de_db_ril100 – Germany: Deutsche Bahn Richtlinie 100 identifier (e.g. RK for Karlsruhe Hbf)
    * de_db_ibnr – Germany: internal train station ID of Deutsche Bahn (e.g. 8000191 for Karlsruhe Hbf)
    * iata – IATA airport code (e.g. HAJ for Hannover Airport)
    * icao – ICAO airport code (e.g. EDDV for Hannover Airport)
    * local_code – short code a local transport authority or operator uses for the station. `origin` names who issued it (e.g. de_uestra)
    ',
    type: 'integer',
    example: 0,
    enum: ['motis', 'wikidata_id', 'ifopt', 'de_db_ril100', 'de_db_ibnr', 'iata', 'icao', 'local_code'],
)]
enum StationIdentifierType: string
{
    case MOTIS = 'motis';
    case WIKIDATA_ID = 'wikidata_id';
    case IFOPT = 'ifopt';              // International: Identification of Fixed Objects in Public Transport
    case DE_DB_RIL100 = 'de_db_ril100'; // Germany: Deutsche Bahn Richtline 100 identifier
    case DE_DB_IBNR = 'de_db_ibnr';   // Germany: internal train station ID
    case IATA = 'iata';               // International: IATA airport code
    case ICAO = 'icao';               // International: ICAO airport code
    case LOCAL_CODE = 'local_code';   // Short code of a local authority or operator, `origin` holds the issuer
}
