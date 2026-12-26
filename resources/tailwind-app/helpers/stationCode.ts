import type { StationIdentifierResource } from '../../types/Api.gen';

const SHORT_CODE_TYPES = ['de_db_ril100', 'local_code', 'iata', 'icao'];

/**
 * The short code shown next to a station name, in the order of SHORT_CODE_TYPES.
 * Same order as Station::getShortCode() in the backend. A code that equals the search term takes precedence.
 */
export function stationShortCode(
    station: { identifiers?: StationIdentifierResource[] | null },
    search = '',
): string | undefined {
    const codes = SHORT_CODE_TYPES.flatMap((type) =>
        (station.identifiers ?? []).filter((i) => i.type === type).map((i) => i.identifier),
    );
    const term = search.trim().toLowerCase();
    return codes.find((code) => code.toLowerCase() === term) ?? codes[0];
}
