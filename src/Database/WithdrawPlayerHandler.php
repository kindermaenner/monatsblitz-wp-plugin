<?php

declare(strict_types=1);

namespace Monatsblitz\Database;

class WithdrawPlayerHandler
{
    public function handle(array $params)
    {
        global $wpdb;

        $tournament_id = intval($params['tournament_id'] ?? 0);
        $player_id = intval($params['player_id'] ?? 0);
        $has_left = 1;
        if (isset($params['has_left'])) {
            $has_left = !empty($params['has_left']) ? 1 : 0;
        }

        if ($tournament_id <= 0 || $player_id <= 0) {
            return new \WP_Error('invalid_data', 'Fehlende Daten', ['status' => 400]);
        }

        if (method_exists($wpdb, 'prepare') && method_exists($wpdb, 'get_var')) {
            $tournament_status = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT status FROM {$wpdb->prefix}monatsblitz_tournaments WHERE id = %d",
                    $tournament_id
                )
            );
            if ($tournament_status === 'finalized') {
                return new \WP_Error('tournament_finalized', 'Turnier ist bereits abgeschlossen', ['status' => 403]);
            }
        }

        $table = $wpdb->prefix . 'monatsblitz_tournament_players';
        $updated = $wpdb->update(
            $table,
            ['has_left' => $has_left],
            ['tournament_id' => $tournament_id, 'player_id' => $player_id],
            ['%d'],
            ['%d', '%d']
        );

        if ($updated === false) {
            $errorMsg = !empty($wpdb->last_error) ? $wpdb->last_error : 'Fehler beim Aktualisieren des Spielers in der Datenbank';
            return new \WP_Error('db_error', $errorMsg, ['status' => 500]);
        }

        return [
            'success'       => true,
            'tournament_id' => $tournament_id,
            'player_id'     => $player_id,
            'has_left'      => $has_left,
        ];
    }
}
