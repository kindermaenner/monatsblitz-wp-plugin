# Monatsblitz Plugin

![Coverage](https://raw.githubusercontent.com/kindermaenner/sonar-badges/main/badges/monatsblitz-wp-plugin/coverage.svg)
![Bugs](https://raw.githubusercontent.com/kindermaenner/sonar-badges/main/badges/monatsblitz-wp-plugin/bugs.svg)
![Code Smells](https://raw.githubusercontent.com/kindermaenner/sonar-badges/main/badges/monatsblitz-wp-plugin/code_smells.svg)
![Security Hotspots](https://raw.githubusercontent.com/kindermaenner/sonar-badges/main/badges/monatsblitz-wp-plugin/security_hotspots.svg)

A lightweight WordPress plugin to manage blitz chess tournaments through a REST API.

## Motivation

We are both board members in different clubs. Balancing work, family and volunteering means one thing: time is our most limited resource.
At the same time, a well-maintained website is a key factor for attracting members and creating a strong public presence. In a chess club, activity is most visible through regular results and tournament reports.

This is exactly where the problem starts:
- Results are often only written on paper
- The sheet is somewhere, and someone took it home
- It gets shared in chat but is never found again
- Posting a photo in WordPress looks unprofessional
- Writing news posts manually takes unnecessary time every time

In our chess club, we have around two round-robin tournaments per month. Members care about the results, and they also show outsiders that the club is active. But maintaining everything manually is tedious and error-prone.

That led to a simple idea:

Why not capture results digitally right away and let WordPress generate the posts automatically?

The solution has two parts:
1. WordPress plugin
It automatically creates news posts as soon as new results are available.
No copy-paste work, no paper sheets, no lost information.

2. Mobile app
All members can enter results directly on their phones.
Paper is no longer needed, and the data goes straight where it belongs.

This solves several problems at once:
- No more paper sheets
- No searching for photos or chat messages
- Results are published immediately
- The website stays up to date and professional
- We save time without sacrificing content
- Members instantly see what is happening in the club

In short:
We automate the boring parts so there is more time for what really matters in club life.

## What the Plugin Does

- Creates the required tables on activation (and automatically upgrades the schema on plugin updates):
  - `wp_monatsblitz_players`
  - `wp_monatsblitz_tournaments`
  - `wp_monatsblitz_tournament_players`
  - `wp_monatsblitz_games`
  - `wp_monatsblitz_results`
  - `wp_monatsblitz_modes`
- Provides REST API endpoints for managing players, tournaments, games, and results.
- Creates a new published post from an existing `Template_Monatsblitz` post once a tournament is finalized.
- Creates or updates a yearly static page (slug `blitz-YYYY`) from a configured page template.
- Replaces template placeholders such as `{{month_name}}`, `{{year}}`, `{{date}}`, `{{winner_name}}`, `{{winner_verb}}`, `{{winner_games}}`, `{{winner_points}}`, `{{table}}`, and more.

## Installation

1. Download the latest Monatsblitz ZIP:

   ```text
   https://kindermaenner.de/plugin-updates/monatsblitz/latest/monatsblitz.zip
   ```

2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
3. Select the downloaded ZIP, choose **Install Now**, and then **Activate Plugin**.
4. Create a post titled `Template_Monatsblitz` and use it as a template.
   - The template can include HTML, Kadence blocks, and CSS.
   - Placeholders are replaced during the finalize call.
5. Your app or an external system uses the API to store tournament data.
6. After all results are complete, call `POST /wp-json/monatsblitz/v1/finalize`.
7. The plugin creates a new published post with the formatted results.

### Updates

New releases are offered through the WordPress plugin updater. To check manually, open **Dashboard → Updates** (or **Plugins → Installed Plugins**) and check for updates. When a Monatsblitz update is available, choose **Update now**. Back up the site before updating, as with any plugin.

The update details include the GitHub release notes and links to the release and its changes. Release date, pre-release status, required PHP version, and the PHP version exercised by automated CI are populated from GitHub and the release workflow.

Versioned releases are also available at `https://kindermaenner.de/plugin-updates/monatsblitz/versions/`. Each release ZIP includes the production dependencies required by the plugin.

## REST API

Base path: `/wp-json/monatsblitz/v1`

### Players

- `POST /player`
  - Creates a new player or returns the ID if the player already exists.
  - Alternatively accepts a batch payload via `players` or a top-level array.
  - Body (JSON):
    - `forename`: first name
    - `surname`: last name
  - Batch format:
    - `players`: array of objects with `forename`, `surname`
    - or a top-level array with the same objects
  - Behavior:
    - Single JSON requests are still supported.
    - Batch requests are validated and stored per player.
    - Invalid batch data returns `WP_Error` with HTTP 400.
  - Batch response:
    - `success`: `true`
    - `count`: number of processed players
    - `items`: list of per-player responses

  - Example (anonymized):

```json
[
  { "forename": "Alex", "surname": "Meyer" },
  { "forename": "Chris", "surname": "Schulz" }
]
```

```json
{
  "success": true,
  "count": 2,
  "items": [
    { "success": true, "player_id": 301 },
    { "success": true, "player_id": 302 }
  ]
}
```

- `GET /players`
  - Returns all players.

- `PUT /player/{id}`
  - Updates an existing player's data (Header: `X-MB-Key`).
  - Body (JSON):
    - `forename`: first name (required)
    - `surname`: last name (required)
    - `rufname` (optional): nickname / call name
  - Behavior:
    - Returns HTTP 400 if `id`, `forename`, or `surname` is invalid/empty.
    - Returns HTTP 404 if the player does not exist.
    - Returns HTTP 409 (`duplicate_player`) if another player with the same `(forename, surname, rufname)` already exists.
  - Response (JSON):
    - `success`: `true`
    - `player_id`: ID of the updated player
    - `forename`, `surname`, `rufname`: saved values

### Modes

- `GET /modes`
  - Returns all available modes in the catalog.
  - Response (JSON):
    ```json
    [
      { "id": 1, "name": "3+2" },
      { "id": 2, "name": "5+0" }
    ]
    ```

- `POST /mode`
  - Adds a new mode to the catalog (or returns existing mode if it already exists).
  - Body (JSON):
    ```json
    { "name": "10+0" }
    ```
  - Validation:
    - `name`: max 50 characters, non-empty.
    - Case-insensitive duplicate check.
  - Response (JSON, HTTP 201 Created or HTTP 200 OK):
    ```json
    {
      "success": true,
      "id": 3,
      "name": "10+0"
    }
    ```

### Tournaments

- `POST /tournament`
  - Creates a new tournament (or reuses and resets an existing `open` tournament on the same date).
  - Body (JSON):
    - `date`: date in format `YYYY-MM-DD`
    - `mode`: tournament mode (for example `3+5`, `5+0`)
    - `round_count` (optional): number of rounds, default `1`
    - `player_ids` (optional): array of participating player IDs stored in `monatsblitz_tournament_players`

- `GET /tournaments`
  - Returns all tournaments, including assigned `player_ids` and `withdrawn_player_ids` for participant counts.

- `GET /tournament/{id}`
  - Returns tournament details for a given ID, including assigned `player_ids` and `withdrawn_player_ids`.

- `POST /tournament/withdraw`
  - Marks a player as withdrawn / having left the tournament early (`has_left = 1`).
  - Body (JSON):
    - `tournament_id`: ID of the tournament
    - `player_id`: ID of the player
    - `has_left` (optional): `1` (default) or `0`

- `POST /tournament/player`
  - Adds a player to an active open tournament (`has_left = 0`).
  - Body (JSON):
    - `tournament_id`: ID of the tournament
    - `player_id`: ID of the player
  - Response (JSON, HTTP 200 OK):
    ```json
    { "success": true }
    ```

### Games

- `POST /game`
  - Creates a game.
  - If `game_id` is provided, updates an existing game.
  - If the pairing `(tournament_id, player1_id, player2_id, leg_type)` already exists, it automatically updates the existing game (seamless upsert).
  - Rejects modifications with HTTP 403 if the tournament is already `finalized`.
  - `PUT /game` is also supported for updates.
  - Alternatively accepts a batch payload via `games`.
  - Body (JSON):
    - `game_id` (optional): existing game ID for updates
    - `tournament_id`
    - `player1_id`
    - `player2_id`
    - `leg_type` (optional): round/leg number, default `1`
    - `result` (`1:0`, `0:1`, `0.5:0.5`, `=:=`, `+:-`, `-:+`, `offen` — note: `=:=` denotes an unplayed draw for early withdrawal; legacy input `=` is also accepted and automatically normalized to `=:=`)
  - Behavior:
    - Player IDs are normalized before storing: `player1_id <= player2_id`.
    - If IDs are swapped during normalization, the result is mirrored (for example `1:0` becomes `0:1`).
    - Database operations are strictly verified; write failures immediately return `WP_Error` with HTTP 500 instead of false success.
  - Batch format:
    - `tournament_id`
    - `games`: array of objects with `player1_id`, `player2_id`, `result`, `leg_type`
  - Behavior:
    - Single JSON requests are still supported.
    - Batch requests are validated and stored per game.
    - Invalid batch data returns `WP_Error` with HTTP 400.
  - Batch response:
    - `success`: `true`
    - `count`: number of processed games
    - `items`: list of per-game responses

  - Example (anonymized):

```json
{
  "tournament_id": 3,
  "games": [
    { "player1_id": 1, "player2_id": 8, "result": "1:0", "leg_type": 1 },
    { "player1_id": 1, "player2_id": 8, "result": "0:1", "leg_type": 2 }
  ]
}
```

```json
{
  "success": true,
  "count": 2,
  "items": [
    { "success": true, "game_id": 201 },
    { "success": true, "game_id": 202 }
  ]
}
```

- `GET /games/{tournament_id}`
  - Returns all games for a tournament. Each item contains both `id` and `game_id` for client compatibility.

### Results

- `POST /result`
  - Creates or updates a player's result in a tournament.
  - Alternatively accepts a batch payload via `results`.
  - Body (JSON):
    - `tournament_id`
    - `player_id`
    - `points`
    - `rank`
  - Batch format:
    - `tournament_id`
    - `results`: array of objects with `player_id`, `points`, `rank`
  - Behavior:
    - Single JSON requests are still supported.
    - Batch requests are validated and stored per result.
    - Invalid batch data returns `WP_Error` with HTTP 400.
  - Batch response:
    - `success`: `true`
    - `count`: number of processed results
    - `items`: list of per-result responses

  - Example (anonymized):

```json
{
  "tournament_id": 3,
  "results": [
    { "player_id": 5, "points": 8, "rank": 1 },
    { "player_id": 3, "points": 6, "rank": 2 },
    { "player_id": 1, "points": 3, "rank": 3 }
  ]
}
```

```json
{
  "success": true,
  "count": 3,
  "items": [
    { "success": true, "result_id": 101 },
    { "success": true, "result_id": 102 },
    { "success": true, "result_id": 103 }
  ]
}
```

- `GET /results/{tournament_id}`
  - Returns all results for a tournament.

### Finalization

- `POST /finalize`
  - Creates or updates a published post from the configured template post.
  - Body (JSON):
    - `tournament_id`
    - `withdrawn_player_ids` (optional): array of player IDs who withdrew early. Withdrawn players are flagged with `(z)` in the cross-tables and final ranking table, accompanied by an explanatory footnote `(z) = vorzeitig beendet / zurückgetreten`.

- `POST /buildYearPage`
  - Creates or updates the yearly static page for a given year.
  - Body (JSON):
    - `year`

### Maintenance & Administration (Header: `X-MB-Maintenance-Key`)

- `GET /auth/verify`
  - Validates the provided maintenance API key without performing any mutations.
  - Response (JSON):
    - `valid`: `true`
    - `role`: `"admin"`
    - `api_version`: `1`
    - `capabilities`: `["reopen_tournament", "recreate_posts", "delete_player"]`

- `DELETE /player/{id}`
  - Permanently deletes an unreferenced player (Header: `X-MB-Maintenance-Key`).
  - Checks references in `monatsblitz_tournament_players`, `monatsblitz_games` (`player1_id`, `player2_id`), and `monatsblitz_results`.
  - Behavior:
    - Returns HTTP 404 if the player does not exist.
    - Returns HTTP 409 (`player_referenced`) with reference counts if the player is still referenced in any tournament, game, or result.
  - Response (JSON):
    - `success`: `true`
    - `player_id`: ID of the deleted player
    - `deleted`: `true`

- `POST /tournament/reopen` or `POST /tournament/{id}/reopen`
  - Reopens a finalized tournament by resetting its status to `open`.
  - Body (JSON): `tournament_id` (or in route URL).
  - Allows corrections, game/result updates, and re-finalization.
  - Response (JSON):
    - `success`: `true`
    - `tournament_id`: ID of the reopened tournament
    - `status`: `"open"`
    - `already_open`: boolean indicating if it was already open

- `POST /recreatePosts`
  - Recreates all tournament posts by iterating over all stored tournaments.
  - For each tournament, it triggers the same finalize logic as `POST /finalize`.
  - Body (JSON): none
  - Response (JSON):
    - `processed`: number of tournaments found
    - `succeeded`: number of successfully recreated posts
    - `failed`: number of tournaments that failed during finalize
    - `errors`: per-tournament error details

- Important:
  - The post is published immediately.
  - Existing monthly posts are updated if a post with meta key `blitz-YYYY-MM-DD` already exists.
  - The title is created in the format `Monatsblitz YYYY-MM-DD`.
  - Template placeholders are replaced.
  - If `round_count = 1`, `{{table}}` contains the classic cross table including points and rank.
  - If `round_count > 1`, `{{table}}` contains one cross table per round (without points/rank), followed by an overall table with player name, total points, and rank.

## Database Schema

The project uses a relational data model specifically designed for Monatsblitz tournament requirements.

The database consists of six tables:
- monatsblitz_players: player management
- monatsblitz_tournaments: tournament metadata
- monatsblitz_tournament_players: assigned tournament participants (includes `has_left` flag for early withdrawal)
- monatsblitz_games: all played games (includes `=:=` result for unplayed draw upon early exit)
- monatsblitz_results: final results per player and tournament
- monatsblitz_modes: mode catalog for tournament time controls

The full schema is shown in the following diagram:

![Database Schema](./docs/db_scheme.png)

(Note: The diagram was created with drawSQL.)

### Design Principles

#### Uniqueness via constraints

- monatsblitz_players: UNIQUE(forename, surname)
- monatsblitz_tournaments: UNIQUE(year, month, day)
- monatsblitz_modes: UNIQUE(name)
- monatsblitz_tournament_players: UNIQUE(tournament_id, player_id)
- monatsblitz_games: UNIQUE(tournament_id, player1_id, player2_id, leg_type)
- monatsblitz_results: UNIQUE(tournament_id, player_id)

#### Flexible number of rounds
The `round_count` field in the tournament table supports any number of legs (1 = single round, 2 = home/away style double round, and so on).

#### Explicit round indicator
Each game has a `leg_type` field (1, 2, 3, ...) indicating which round/leg it belongs to.

#### WordPress compatibility
The schema is fully compatible with `dbDelta()` and intentionally avoids foreign keys.

## Template Placeholders

In the `Template_Monatsblitz` post, you can use these placeholders:

- `{{month_name}}` - full month name
- `{{year}}` - year
- `{{date}}` - date in format `DD.MM.YYYY`
- `{{winner_name}}` - winner name
- `{{winner_games}}` - number of games played by the winner
- `{{winner_points}}` - winner points
- `{{ranking_rows}}` - HTML rows for the ranking table
- `{{games_list}}` - simple list of games
- `{{table}}` - full cross table in HTML format
- `{{mode}}` - tournament mode
- `{{round_count}}` - number of rounds

For yearly static pages, these placeholders are supported:

- `{{blitz_monthly_overview}}` - HTML table for months 1-12 with participations and points (sum of the best N tournaments) per player
- `{{blitz_ranking_year}}` - yearly ranking table using the best N participations (configurable, default `7`)
- `{{year}}` - the year of the blitz tournament

Yearly overview behavior:

- Option `monatsblitz_hide_january_overview`: if enabled, January (month `1`) is not shown in `{{blitz_monthly_overview}}`.
- Option `monatsblitz_max_counted_tournaments`: maximum number of best tournament results counted per player in both `{{blitz_monthly_overview}}` and `{{blitz_ranking_year}}` (default `7`).
- Month cells in `{{blitz_monthly_overview}}` show only points when a player participated.
- If a player did not participate in a month, the cell is empty (instead of `0/0`).

## Security & App Setup

The API is protected by an API key that must be sent in the request header (`X-MB-Key`).

### App-Einrichtung per QR-Code
In WordPress Admin (*Monatsblitz &rarr; Einstellungen*), a QR code is generated for easy onboarding of tournament directors:
- **Server-URL** and **API-Key**
- **Standard-Turniermodus (Vorauswahl):**
  - `none`: Keine automatische Vorauswahl
  - `fixed`: Fester Standardmodus (z. B. `3+2`)
  - `rotation`: Liste rotierender Modi (z. B. `["3+2", "5+0"]`), bei denen die App automatisch anhand vergangener Turniere in der Datenbank den nächsten Modus wählt.

Scanning the QR code in the Monatsblitz Android app automatically sets up the backend connection, synchronizes players and modes, and preselects the configured tournament mode.

## Note

The domain `https://kindermaenner.de` is not hardcoded in the plugin. It works independently of the site address and uses WordPress internal paths and URLs.
