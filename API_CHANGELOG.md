# API Changelog

In this we try to keep track of changes to the API.
Primarily this should document changes that are not backwards compatible or belongs to already documented endpoints.
This is to help you keep track of the changes and to help you update your code accordingly.

Want to be notified about breaking API changes? Comment
in [Discussion #2619](https://github.com/Traewelling/traewelling/discussions/2619) to join the notification team.

## Upcoming Breaking Changes

Fields and endpoints listed here are deprecated and will be removed at the indicated date.
During the transition period they continue to work but should no longer be relied upon.
Check back here regularly to stay ahead of removals.

| Announced  | What?                                                                                                                                                                                                                      | Safe until | PR                                                            |
|------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------|---------------------------------------------------------------|
| 2026-11-15 | `GET /api/v1/operators` is switched off, use `GET /api/v2/operators` instead                                                                                                                                               | 2027-05-31 |                                                               |

---

# 2026-12-31

Removed the endpoint `POST /api/v1/auth/refresh`.
Tokens issued by this endpoint are revoked.

- OAuth applications: use `POST /oauth/token` with `grant_type=refresh_token`.
- Personal access tokens: use `POST /api/v1/security/tokens`.

These endpoints now require a scope:

- `GET /api/v1/user/{user}/trusted`: `read-settings`
- `GET /api/v1/user/self/trusted-by`: `read-settings`
- `POST /api/v1/user/{user}/trusted`: `write-settings-privacy`
- `DELETE /api/v1/user/{user}/trusted/{trusted}`: `write-settings-privacy`
- `GET /api/v1/tickets`: `read-statuses`
- `GET /api/v1/tickets/{id}`: `read-statuses`
- `POST /api/v1/tickets`: `write-statuses`
- `PUT /api/v1/tickets/{id}`: `write-statuses`
- `DELETE /api/v1/tickets/{id}`: `write-statuses`

---

# 2026-12-26

New endpoint `GET /api/v1/events/{uuid}/route-map`.

`StationIdentifierType` has two new values: `iata` and `icao` for airport codes.

---

# 2026-12-20

`EventResource` and `EventDetailsResource` now contain `uuid`.

These endpoints also accept UUIDs in the path:

- `PUT /api/v1/status/{id}`
- `DELETE /api/v1/status/{id}`
- `GET /api/v1/status/{id}/likes`
- `POST /api/v1/status/{id}/like`
- `DELETE /api/v1/status/{id}/like`
- `GET /api/v1/status/{id}/tags`
- `POST /api/v1/status/{id}/tags`
- `PUT /api/v1/status/{id}/tags/{tagKey}`
- `DELETE /api/v1/status/{id}/tags/{tagKey}`
- `PUT /api/v1/statuses/{id}/tickets`
- `GET /api/v1/trips/{id}/statuses`
- `GET /api/v1/stopovers/{ids}`, the response uses the requested values as keys

These endpoints also accept UUIDs in the request body:

- `POST /api/v1/trains/checkin`: `eventId`
- `PUT /api/v1/status/{id}`: `eventId`
- `POST /api/v1/reports`: `subjectId`

New endpoints `GET /api/v2/statuses/{uuid}` and `PUT /api/v2/statuses/{uuid}`.
`GET /api/v1/status/{id}` and `PUT /api/v1/status/{id}` are not deprecated yet, because not all other endpoints and
dependencies fully support UUIDs.
We still recommend switching to v2.

---

# 2026-12-17

`GET /api/v1/statistics` accepts at most 731 days between `from` and `until`. Longer ranges are answered with 422.

`GET /api/v1/stations/{id}` also accepts the UUID of the station.

---

# 2026-12-12

`StopoverResource` now contains `latitude` and `longitude`: the position of the stop point (e.g. platform) served by
the trip, `null` if unknown.

---

# 2026-12-04

Removed the following deprecated fields, announced in 2026-07:

- `StopoverResource.name`: use `station.name` instead
- `StopoverResource.identifiers`: use `station.identifiers` instead
- `StopoverResource.stopoverId`: use `id` instead
- `StopoverResource.id` is now the unique ID of the stopover instead of the ID of its station. Use `station.id` for the
  station.

---

# 2026-12-03

`GET /api/v1/statistics/overview` now contains `totalDurationMinutes`, `totalArrivalDelayMinutes`,
`totalPunctualArrivals`, `totalArrivalsWithActualTime`, `totalOperators`, `totalOperatorsWithoutWikidata`,
`totalLines`, `totalStations` and `totalEvents` in `summary`.

`GET /api/v1/statistics/favorites` now contains `operators` (with `operatorId`, `name`, `wikidataId`, `count`,
`distanceKm` and `durationMinutes`), and `durationMinutes` in `lines` and `routes`. The new query parameter `order` (`count`, `distance` or `duration`, default `count`) sorts lines, routes
and operators. `lines` are now grouped by operator as well and contain `operator`.

New endpoint `GET /api/v1/statistics/records`: the fastest, slowest and most delayed check-in and the most liked
check-ins in a date range.

New endpoint `GET /api/v1/statistics/events`: the events the user checked in to in a date range, with the number,
distance and duration of the user's check-ins.

`GET /api/v1/statistics/global` accepts the optional query parameters `from` and `until`, at most 365 days apart.
Without them it still returns the last 4 weeks.

Removed the undocumented endpoint `GET /api/v1/year-in-review`.

---

# 2026-11-26

`TransportResource` now contains `feed` and `routeId`: the Transitous feed and the GTFS `route_id` of the trip, e.g.
`de-DELFI` and `de:kvv:00003_:`. Both are `null` if not available.

---

# 2026-11-15

The primary URL of a status is now `/status/{uuid}` instead of `/status/{id}`. Existing links to `/status/{id}` keep
working and redirect to the new URL, so this is not a breaking change.

`StatusResource` now contains `uuid`, and `GET /api/v1/status/{id}` accepts the UUID as well as the numeric ID.
Please prefer the UUID wherever possible: it gradually replaces the numeric IDs. Not all endpoints support UUIDs yet.

New endpoint `GET /api/v2/operators`: same as `GET /api/v1/operators`, but `id` is the UUID of the operator and there
is no separate `uuid` field. `GET /api/v1/operators` is switched off after 2027-05-31.

This is the first endpoint switched off according to
[ADR-0002](https://github.com/Traewelling/traewelling/blob/develop/docs/architecture/decisions/0002-per-endpoint-api-versioning.md):
breaking changes get a new version of the affected endpoint, and the old version is switched off after an announced date.
Endpoint versions with a shutdown date now send a `Sunset` header (RFC 8594) with that date and a `Link` header with
`rel="sunset"` pointing to this changelog. After that date they answer with `410 Gone`. We recommend checking API
responses for the `Sunset` header automatically and logging or showing a warning when it is present.

Removed the following deprecated fields, announced in 2026-05:

- `message.status_id` and `message.lineName` in the 409 response of `POST /trains/checkin`: use `data.conflicts`
  instead. The `message` object is no longer part of this response

---

# 2026-11-07

New endpoint `GET /api/v2/notifications`: the notifications of the authenticated user with cursor pagination
(`cursor` query parameter, `meta.next_cursor`). `GET /api/v1/notifications` remains available.

New endpoint `DELETE /api/v1/notifications/{id}`: deletes a notification of the authenticated user.

---

# 2026-10-17

New field `operator` in `DepartureResource` (`GET /station/{id}/departures`): the operator of the trip, `null` if unknown.

Removed the following deprecated fields, announced in 2026-03 and 2026-04:

- `EventDetailsResource.trainDistance`: use `totalDistance` instead
- `EventDetailsResource.trainDuration`: use `totalDuration` instead
- `DepartureResource.delay` (`GET /station/{id}/departures`): use the difference between `when` and `plannedWhen` instead
- `DepartureResource.destination`: use `direction` instead
- `DepartureResource.line.productName`: use `line.name` instead
- `DepartureResource.provenance`, `remarks`, `origin`, `currentTripPosition`, `loadFactor` and `line.operator`: were always `null`
- `DepartureResource.line.public` and `line.adminCode`: were always placeholder values
- `DepartureResource.stop`: use `station` instead
- `CheckinSuccessResource.points.additional` (`POST /trains/checkin`): was always `null`
- `WebhookResource.clientId` (`/webhooks`): use `client.id` instead
- `WebhookResource.userId` (`/webhooks`): use `user.id` instead
- `StationResource.ibnr`: was always `null`, use the `identifiers` array with type `de_db_ibnr` instead
- `StationResource.rilIdentifier`: was always `null`, use the `identifiers` array with type `de_db_ril100` instead
- `StopoverResource.arrival`: use `arrivalReal` (if not null) or `arrivalPlanned` instead
- `StopoverResource.departure`: use `departureReal` (if not null) or `departurePlanned` instead
- `StopoverResource.rilIdentifier` and `evaIdentifier`: were always `null`, use `station.identifiers` instead
- `OperatorResource.identifier`: legacy HAFAS operator ID, use the `identifiers` array instead

Removed the following deprecated endpoints, announced in 2026-03:

- `/api/v1/report`: use `/api/v1/reports` instead
- `GET /api/v1/static/privacy`: use `GET /api/v1/privacy-policies/current` instead
- `PUT /api/v1/settings/acceptPrivacy`: use `PUT /api/v1/privacy-policies/{id}/acceptance` instead

---

# 2026-09-27

Removed the following deprecated fields, announced on 2026-01-20:

- `StatusResource.train`: use `checkin` instead, it contains the same data
- `StatusResource.userDetails`: use `user` instead, it contains the same data
- `LightUserResource.mastodonUrl`: was always `null`, use `mastodon.server` instead

---

# 2026-09-25

New station identifier type `local_code`: a short code a local transport authority or operator uses for a station.
`origin` names who issued it (e.g. `de_uestra`), since the same code can exist in several networks.
It appears in the `identifiers` array of stations like every other type.

`GET /trains/station/autocomplete/{query}` now also finds stations by their local code, after exact RIL100 matches.

`GET /station/{id}/departures`:

- New field `meta.availableTravelTypes`: the travel types served at the station according to the data provider,
  independent of the requested `travelType`. Empty if unknown.
- A `travelType` filter without matching departures now returns `200` with an empty `data` array instead of `502`.

---

# 2026-08-21

New endpoint:

- `DELETE /station/home`: removes the home station of the authenticated user

---

# 2026-08-02

**Users can now edit the manual trips they created themselves.**

New endpoints:

- `GET /trips`: cursor-paginated list of your own manual trips
- `GET /trips/{tripUuid}`: get a trip including all stopovers
- `POST /trips/{tripUuid}/copy`: copy a trip into an own manual trip, moving your own checkin along
- `PUT /trips/{tripUuid}`: change `category`, `lineName`, `journeyNumber` and `operatorId`
- `DELETE /trips/{tripUuid}`: delete a trip, as long as no checkin references it
- `POST /trips/{tripUuid}/stopovers`: add a stopover
- `PUT /trips/{tripUuid}/stopovers/{stopoverUuid}`: change station, planned/real times, platforms and `cancelled`
- `DELETE /trips/{tripUuid}/stopovers/{stopoverUuid}`: remove a stopover
- `POST /trips/{tripUuid}/stopovers/shift`: move all stopovers of a trip in time by `minutes` (may be negative)

New fields:

- `TripResource.uuid`
- `TripResource.checkinCount`: total number of checkins on the trip, including those you cannot see
- `TripResource.operator`: the operator of the trip, `null` if unknown
- `StopoverResource.uuid`
- `StationResource.uuid`
- `TransportResource.tripUuid`: UUID of the trip a checkin belongs to, so the trip endpoints can be called for a status

---

# 2026-07-26

**`NotificationResource`: the markup in `leadFormatted` and `noticeFormatted` now comes from the code instead of from
the translation files.**

The fields keep containing HTML. Two visible details changed:

- the `@` in front of a username is no longer part of the bold tag: `@<b>bob</b>` instead of `<b>@bob</b>`
- the Mastodon error notices no longer wrap the HTTP status in `<code>`

`lead` and `notice` stay plain text and are unchanged.

---

# 2026-07-19

Upcoming breaking changes in `StopoverResource` to 2026-11-30:
- `id` deprecated (this was the station id, not the stopover id... will become stopover id after transition period)
- `name` and `identifiers` deprecated -> use them from station object instead
- new `station` object

Affected endpoints (all that embed `StopoverResource`):
- `GET /trains/trip`, `POST /trips` (via `TripResource.stopovers`)
- `GET /stopovers/{ids}`
- `GET /dashboard`
- `GET /dashboard/future`
- `GET /status`
- `GET /status/{id}`
- `GET /statuses`,
- `GET /user/{username}/statuses`
- `GET /user/statuses/active`
- `GET /event/{slug}/statuses`
- `GET /trips/{id}/statuses`
- `POST /trains/checkin`

---

# 2026-06-21

**`GET /api/v1/statistics/overview`: `longest_ride` and `shortest_ride` renamed and two new duration fields added:**
`longest_ride` is now `longest_checkin_by_distance` and `shortest_ride` is now `shortest_checkin_by_distance` selected
by distance as before.
Two new fields added: `longest_checkin_by_duration` (check-in with most travel time) and
`shortest_checkin_by_duration` (check-in with least travel time).
These fields were introduced in #4799 and have (hopefully) no known external consumers so the rename is immediate with
no transition period.

---

# 2026-05-19

**`GET /api/v1/trains/trip`: new `continuationTrip` field on `TripResource`:**
The response now includes an optional `continuationTrip` field (nullable `TripResource`).
This is set when the trip is part of an interlined through-running service i.e. the physical vehicle continues under a
different line name and colour without any transfer required (e.g. S5 becoming S7).
The nested object contains the full trip data for the immediately following leg, including its own stopovers, line
colour, and destination.
Users can check into each leg independently.

---

# 2026-05-18

**`GET /api/v1/status`: new `from`/`to` parameters and performance fix:**
The endpoint now accepts optional `from` and `to` date parameters (ISO 8601 date format, e.g. `2024-01-01`) to control
the departure time window.
Without parameters, the window defaults to the last 7 days up to now+20 minutes.
The window between `from` and `to` must not exceed 365 days.
Exception: when `user_id` is set to the authenticated user's own ID, no time limit applies and `from`/`to` are fully
optional.
The previously implicit hard upper bound of `now()+20min` is now the default value of `to` and can be overridden.
Results are ordered by departure descending (previously: status creation date descending).

(Background: This query was very painful on the production database and causes some headache...)

---

# 2026-05-14

**New endpoint `GET /api/v1/tags/suggestions`:**
Returns tag suggestions for the authenticated user, intended for use in the check-in flow.
Suggestions are currently derived from two sources: the 3 most recently used key:value pairs, and the 3 most frequently
used key:value pairs in the last 3 days (minimum 2 uses).

**`POST /api/v1/trains/checkin` 409 response now includes all conflicting check-ins as full status objects:**
The response now contains `data.conflicts`, an array of full `StatusResource` objects for all overlapping check-ins.
The old `message.status_id` and `message.lineName` fields are still present for backward compatibility but deprecated.

---

# 2026-06-12

**Three new endpoints for personal statistics (all require `read-statistics` scope):**

- `GET /api/v1/statistics/overview`: Returns a summary (total checkins, distance, active days) plus full
  `StatusResource` objects for the longest and shortest ride in the requested date range. Cached 1 hour per user and
  date range.
- `GET /api/v1/statistics/history`: Returns all-time checkin counts and distances grouped by year, month (ISO
  `YYYY-MM`), and week (ISO `YYYY-Wnn`). Cached 6 hours per user.
- `GET /api/v1/statistics/favorites`: Returns the top 10 most visited stations, most used lines, and most frequent
  origin-to-destination pairs for the requested date range. Cached 1 hour per user and date range.

---

# 2026-05-06

**`PUT /api/v1/settings/profile` now supports partial updates:**
All fields are now optional. Only the fields present in the request body will be updated, omitted fields are left
unchanged.
The `email` field is no longer accepted by this endpoint.
Use `PUT /api/v1/settings/email` to update the email address.
`password` is only required when the account already has one set.

# 2026-04-18

Admin-status-endpoints now adhere to our standard API conventions and use camelCase and components.
No backwards compatibility will be kept for the old endpoints, so please update your code accordingly.

# 2026-04-11

**New endpoints:**

- `GET /api/v1/applications`: List all OAuth applications owned by the authenticated user. Requires a personal access
  token.
- `POST /api/v1/applications`: Create a new OAuth application. Returns `plainSecret` on creation for confidential
  clients. Requires a personal access token.
- `PUT /api/v1/applications/{clientId}`: Update an OAuth application owned by the authenticated user. Requires a
  personal access token.
- `DELETE /api/v1/applications/{clientId}`: Delete an OAuth application owned by the authenticated user. Requires a
  personal access token.
- `GET /api/v1/users/self/blocks`: List all users blocked by the authenticated user. Requires `write-blocks` scope.
- `GET /api/v1/users/self/mutes`: List all users muted by the authenticated user. Requires `write-blocks` scope.
- `PUT /api/v1/settings/password`: Change the authenticated user's password. Requires a personal access token.

**`PrivacyPolicyResource` extended:**

- Added `id` field: UUID of the privacy policy.
- Added `hasOldAcceptance` field: `true` if the user has accepted a previous version of the policy but not the current
  one.
- `acceptedAt` now returns the actual acceptance timestamp for the authenticated user (was always `null` before).

**Other:**

- Added `GET /api/v1/applications/{clientId}/webhook-stats`: Returns webhook call log statistics (last 7 days) for an
  OAuth application. Requires open-beta or admin role; only the application owner or admins can access it.
- Added `disabledAt` field to `WebhookResource`: ISO 8601 timestamp when a webhook was automatically disabled due to
  repeated failures, or `null` if active.
- Webhooks are now automatically disabled after 5 consecutive final failures. The webhook owner receives an in-app
  notification.

# 2026-04-07

### Operator migration: UUID primary keys

Operators have been migrated from integer IDs to UUIDs. The `OperatorResource` was extended:

**New fields:**

- `type`: always `"operator"` (as of friendly public transport format)
- `uuid`: stable UUID identifier, use this going forward
- `identifiers`: array of `{ type, identifier, name }` objects covering all known provider IDs (e.g. `motis`, `hafas`,
  `wikidata`). Returned by `GET /api/v1/operators`.

**Deprecated fields** (see "Upcoming Breaking Changes" table above):

- `id`: still returns the numeric legacy ID for now, but will become a UUID after 2026-09-30. Use `uuid` instead (will
  be renamed to `id` later)
- `identifier`: single legacy HAFAS operator ID string. Always `null` for new operators. Use the `identifiers` array
  instead.

**Endpoint changes:**

- `GET /api/v1/operators`: returns `identifiers` for each operator.
- `POST /api/v1/trips` (`operatorId` field): now accepts both UUID and numeric legacy ID. UUID should be preferred.

# 2026-03-28

- `DepartureResource`: added `cancelled` (bool) field: `true` when the departure is cancelled according to the data
  provider

# 2026-03-21

- `GET /api/v1/status/{id}`: New optional query parameter `withIdentifiers`. When `true`, includes `identifiers` in
  origin and destination stopovers (`StopoverResource`)

# 2026-03-20

Added `moderation_notes` (string, nullable), `lock_visibility` (boolean, nullable) and `hide_body` (boolean, nullable)
to `StatusResource`. All three fields are only present for the status owner. `moderation_notes` contains a note left by
the moderation team explaining why the status was moderated. `lock_visibility` indicates that the visibility cannot be
changed by the owner. `hide_body` indicates that the status text is hidden from other users.

Added fields to `StationResource`: `time_offset` (integer, nullable) and `created_at` (ISO 8601 string, nullable).

Added fields to `StationIdentifierResource`: `name` (string, nullable) and `origin` (string, nullable).

`POST /api/v1/report`: `description` is now required (minimum 10 characters). Previously it was optional/nullable.

Added `POST /api/v1/reports` as correctly named replacement for the deprecated `POST /api/v1/report` endpoint.

Added `?query` parameter to `GET /api/v1/operators`: filters operators by name (minimum 2 characters, case-insensitive).
Without the parameter, the endpoint behaves as before.

Added new `POST /api/v1/trips` endpoint for creating manual trips.

---

# 2026-03-15 (Ticket management: closed beta)

Added new `GET|POST|PUT|DELETE /api/v1/tickets` endpoints for managing transit tickets.
Only available to users with the `closed-beta` role.

Added `ticket` field to `StatusResource`: only present when the authenticated user is the status owner and a ticket is
assigned.

Added `PUT /api/v1/statuses/{id}/tickets` endpoint for assigning or removing a ticket from a status (`ticketId`: UUID or
`null`).

---

# 2026-03-14 (Freight train category)

Added new transport category `freightTrain` to `HafasTravelType`. Users can now create manual trips with the freight
train type.

---

# 2026-03-07 (UUID support for Users)

The `UserResource` now includes a `uuid` field alongside the existing integer `id`.
All API endpoints that previously accepted a numeric user ID in the path (e.g. `/user/{id}/follow`, `/user/{id}/block`,
`/user/{id}/mute`, `/user/self/followers/{userId}`, `/user/self/follow-requests/{userId}`, `/user/{user}/trusted`,
`/user/{user}/trusted/{trusted}`) now accept **both** the integer ID and the UUID interchangeably.

Where possible, prefer using the UUID, it will become the primary identifier once the migration is complete.

The integer ID is **not** deprecated and will continue to work until further notice.

# 2026-03-07

The `EventDetailsResource` fields `trainDistance` and `trainDuration` are now **deprecated** and will be removed after *
*2026-09-30**.
Use `totalDistance` and `totalDuration` instead: both fields are now returned alongside the old ones.

The `CheckinSuccessResource.points.additional` field is now **deprecated** (always `null`) and will be removed after *
*2026-09-30**.

The following fields of `DepartureResource` are now **deprecated** and will be removed after **2026-09-30**:

- `destination` → use `direction` for the destination name
- `delay` → calculate from `when`/`plannedWhen` difference instead
- HAFAS-compatibility placeholders (always static/null values): `provenance`, `remarks`, `origin`,
  `currentTripPosition`, `loadFactor`, `stop.products`, `line.public`, `line.adminCode`, `line.productName`,
  `line.operator`

The `StopoverResource.arrival` and `StopoverResource.departure` fields are now **deprecated**.
Use `arrivalReal` (falling back to `arrivalPlanned`) and `departureReal` (falling back to `departurePlanned`) instead.
Both deprecated fields will be removed after **2026-09-30**.

The `WebhookResource` now includes a `user` field containing the full `LightUserResource` of the user who created
the webhook.

The following fields are now **deprecated** and will be removed after **2026-09-30**:

- `clientId` → use `client.id` instead
- `userId` → use `user.id` instead

# 2024-08-14

The following endpoints were migrated to match the API conventions. Please also have a look at the API documentation

- `GET /settings/followers` -> `GET /user/self/followers`
- `DELETE /user/removeFollower` with userId in body -> `DELETE /user/self/followers/:id` without userId in body
- `GET /settings/follow-requests` -> `GET /user/self/follow-requests`
- `PUT /user/acceptFollowRequest` with userId in body -> `PUT /user/self/follow-requests/:userId` without userId in body
- `DELETE /user/rejectFollowRequest` with userId in body -> `DELETE /user/self/follow-requests/:userId` without userId
  in body
- `GET /settings/followings` -> `GET /user/self/followings`

The old endpoints will be removed after 2024-09-30.

# 2024-07-17

The Endpoint `/report` now correctly uses camelCase for the `subjectType` and `subjectId` field.
Since the current usage of this endpoint is very low, the old snake_case fields will be removed after 2024-08-17.

# 2024-06-28

The `LeaderboardUserResource` is now returning the whole `LightUserResource` for the user who created it in the `user`
field.
Thus the following fields of the `LeaderboardUserResource` are now **marked as deprecated and will be removed after
August 2024**.

- `id`
- `displayName`
- `username`
- `profilePicture`

This data is also available in the `user` field.

## 2024-06-01

Changed `/operator` to `/operators`

## 2024-05-31

The `StatusResource` is now returning the whole `LightUserResource` for the user who created it in the `userDetails`
field.
Thus the following fields of the `StatusResource` are now **marked as deprecated and will be removed after August 2024
**.

- `user`
- `username`
- `profilePicture`
- `preventIndex`

This data is also available in the `userDetails` field.

## 2024-05-30

Added `GET /operator` endpoint to get a paginated list of all operators.

## 2024-05-30

Renamed `trainDuration` and `trainDistance` attributes to `totalDuration` and `totalDistance` in all `User` object.
(We have more than just trains.)

The old attributes will be removed after 2024-08.

## 2024-05-30

Deprecated `GET /activeEvents` endpoint, which will be removed after 2024-08.

Change behavior of `GET /events` endpoint:

- Add `timestamp` and `upcoming` query parameters to filter events by timestamp and upcoming events.
- Default behavior (without query parameters) is to return active events.

## 2024-05-28

You can now edit the `eventId` of a status via the `PUT /status/{id}` endpoint.

## 2024-04-27

New endpoint `POST /report` for reporting a Status, Event or User to the admins.
See the [documentation](https://traewelling.de/api/documentation) for more information.

## 2024-03-16

Replaced `GET /trains/station/{name}/departures` with `GET /station/{id}/departures`.
The old endpoint is marked as deprecated and will be removed after 2024-06.

Please note, that the ID is the Träwelling internal ID and not the IBNR!

## 2024-03-10

Replaced `PUT /trains/station/{name}/home` with `PUT /station/{id}/home`.
The old endpoint is marked as deprecated and will be removed after 2024-06.

Please note, that the ID is the Träwelling internal ID and not the IBNR!

## 2024-03-01

> [!WARNING]
> Possibly breaking change: The implementation of next/prev links on user/{username}/statuses endpoint has been changed
> to adhere to the documentation.

## 2024-01-21

The attribute `twitter` in the `User` Model is already always `null` and will be removed after 2024-03.
Please prepare your code accordingly.

## 2023-11-23

The attribute `type` in the `Status` Model is marked as deprecated and now returns a blank string for all statuses as it
is not used.

> [!IMPORTANT]
> **Backwards compatibility** - Will not break your code until February 2024.
>
> After that, the attribute will be removed.

## 2023-11-22

The attribute `role` in the `User` Model is marked as deprecated and now returns `0` for all users.

> [!IMPORTANT]
> **Backwards compatibility** - Will not break your code until February 2024.
>
> After that, the attribute will be removed.

## 2023-11-21

The attribute `twitterUrl` in the `User` Model is marked as deprecated and returns `null`, as Traewelling does not
support Twitter anymore.

> [!IMPORTANT]
> **Backwards compatibility** - Will not break your code until February 2024.
>
> After that, the attribute will be removed.

## 2023-10-30

Deprecated `trainSpeed` and `speed` attribute in `LeaderboardUser`, `Status` and `UserBase`-object.
There are `distance` and `duration` attributes, which you can use to calculate the speed yourself.

> [!IMPORTANT]
> **Backwards compatibility** - Will not break your code until December 2023.
>
> As of now, the `speed` attribute return 0 for all objects and will be removed after 2023-12-31.

## 2023-09-22

Dropped endpoint `POST /api/v1/auth/login` ([#1772](https://github.com/Traewelling/traewelling/issues/1772))

## 2023-08-09

Dropped endpoint `POST /api/v1/auth/signup` ([#1772](https://github.com/Traewelling/traewelling/issues/1772))

> **warning**
> Endpoint `POST /api/v1/auth/login` will be removed in the future as well.
> Please migrate to OAuth2 as soon as possible.

## 2023-08-06.2

Renamed ~~`overriddenDeparture`~~ to `manualDeparture` and ~~`overriddenArrival`~~ to `manualArrival` in all endpoints
which
return a `Status` object ([#1809](https://github.com/Traewelling/traewelling/pull/1809))

Affected endpoints:

- `GET /api/v1/event/{slug}/statuses`
- `GET /api/v1/statistics/daily/{date}`
- `GET /api/v1/statuses`
- `GET /api/v1/dashboard`
- `GET /api/v1/dashboard/future`
- `GET /api/v1/dashboard/global`
- `GET /api/v1/user/{username}/statuses`
- `POST /api/v1/trains/checkin`
- `GET /api/v1/user/statuses/active`
- `GET /api/v1/status/{id}`
- `PUT /api/v1/status/{id}`

> [!IMPORTANT]
> **Backwards compatibility will be kept until 2023-10**
> The old attributes ~~`real_departure`~~ and ~~`real_arrival`~~ will still work until 2023-10, then they will be
> removed.
> Affected endpoints will return both named attributes until then.

## 2023-08-06.1

Changed input parameter ~~`real_departure`~~ to `manual_departure` and ~~`real_arrival`~~ to `manual_arrival` in
endpoint `PUT /api/v1/status/{id}` ([#1809](https://github.com/Traewelling/traewelling/pull/1809))

> [!IMPORTANT]
> **Backwards compatibility will be kept until 2023-10**
> The old attributes ~~`real_departure`~~ and ~~`real_arrival`~~ will still work until 2023-10, then they will be
> removed.
