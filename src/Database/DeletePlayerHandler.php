<?php

declare(strict_types=1);

namespace Monatsblitz\Database;

if (!defined('ABSPATH')) {
    exit;
}

class DeletePlayerHandler
{
    public function handle($request)
    {
        global $wpdb;

        $playerId = PlayerRequestHelper::extractPlayerId($request);
        if ($playerId <= 0) {
            return new \WP_Error('invalid_data', 'Gültige Spieler-ID erforderlich', ['status' => 400]);
        }

        $playersTable           = $wpdb->prefix . 'monatsblitz_players';
        $tournamentPlayersTable = $wpdb->prefix . 'monatsblitz_tournament_players';
        $gamesTable             = $wpdb->prefix . 'monatsblitz_games';
        $resultsTable           = $wpdb->prefix . 'monatsblitz_results';

        $existingPlayer = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id FROM {$playersTable} WHERE id = %d",
                $playerId
            )
        );

        if (!$existingPlayer || !isset($existingPlayer->id)) {
            return new \WP_Error('not_found', 'Spieler nicht gefunden', ['status' => 404]);
        }

        $tournamentCount = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$tournamentPlayersTable} WHERE player_id = %d",
                $playerId
            )
        );

        $gamesCount = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$gamesTable} WHERE player1_id = %d OR player2_id = %d",
                $playerId,
                $playerId
            )
        );

        $resultsCount = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$resultsTable} WHERE player_id = %d",
                $playerId
            )
        );

        if ($tournamentCount > 0 || $gamesCount > 0 || $resultsCount > 0) {
            return new \WP_Error(
                'player_referenced',
                'Spieler kann nicht gelöscht werden, da er noch in Turnieren, Partien oder Ergebnissen referenziert wird.',
                [
                    'status'     => 409,
                    'references' => [
                        'tournaments' => $tournamentCount,
                        'games'       => $gamesCount,
                        'results'     => $resultsCount,
                    ],
                ]
            );
        }

        $deleted = $wpdb->delete(
            $playersTable,
            ['id' => $playerId],
            ['%d']
        );

        if ($deleted === false) {
            $errorMsg = !empty($wpdb->last_error) ? $wpdb->last_error : 'Fehler beim Löschen des Spielers aus der Datenbank';
            return new \WP_Error('db_error', $errorMsg, ['status' => 500]);
        }

        return [
            'success'   => true,
            'player_id' => $playerId,
            'deleted'   => true,
        ];
    }
}
