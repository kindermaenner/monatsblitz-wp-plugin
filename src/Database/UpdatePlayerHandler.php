<?php

declare(strict_types=1);

namespace Monatsblitz\Database;

if (!defined('ABSPATH')) {
    exit;
}

class UpdatePlayerHandler
{
    public function handle($request)
    {
        global $wpdb;

        $playerId = $this->extractPlayerId($request);
        if ($playerId <= 0) {
            return new \WP_Error('invalid_data', 'Gültige Spieler-ID erforderlich', ['status' => 400]);
        }

        $params = $this->extractParams($request);

        $forename = trim((string) sanitize_text_field($params['forename'] ?? ''));
        $surname  = trim((string) sanitize_text_field($params['surname'] ?? ''));
        $rufname  = trim((string) sanitize_text_field($params['rufname'] ?? ''));

        if ($forename === '' || $surname === '') {
            return new \WP_Error('invalid_data', 'Vorname und Nachname sind erforderlich', ['status' => 400]);
        }

        $table = $wpdb->prefix . 'monatsblitz_players';

        $existingPlayer = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, forename, surname, rufname FROM {$table} WHERE id = %d",
                $playerId
            )
        );

        if (!$existingPlayer || !isset($existingPlayer->id)) {
            return new \WP_Error('not_found', 'Spieler nicht gefunden', ['status' => 404]);
        }

        $duplicateId = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table}
                 WHERE forename = %s AND surname = %s AND rufname = %s AND id != %d",
                $forename,
                $surname,
                $rufname,
                $playerId
            )
        );

        if ($duplicateId) {
            $rufnameInfo = $rufname !== '' ? " (Rufname: {$rufname})" : '';
            return new \WP_Error(
                'duplicate_player',
                "Ein anderer Spieler mit dem Namen '{$forename} {$surname}'{$rufnameInfo} existiert bereits.",
                ['status' => 409]
            );
        }

        $updated = $wpdb->update(
            $table,
            [
                'forename' => $forename,
                'surname'  => $surname,
                'rufname'  => $rufname,
            ],
            ['id' => $playerId],
            ['%s', '%s', '%s'],
            ['%d']
        );

        if ($updated === false) {
            $errorMsg = !empty($wpdb->last_error) ? $wpdb->last_error : 'Fehler beim Aktualisieren des Spielers in der Datenbank';
            return new \WP_Error('db_error', $errorMsg, ['status' => 500]);
        }

        return [
            'success'   => true,
            'player_id' => $playerId,
            'forename'  => $forename,
            'surname'   => $surname,
            'rufname'   => $rufname,
        ];
    }

    private function extractPlayerId($request): int
    {
        if (is_array($request)) {
            return intval($request['id'] ?? $request['player_id'] ?? 0);
        }

        if (is_object($request)) {
            if (method_exists($request, 'get_param')) {
                $id = $request->get_param('id') ?? $request->get_param('player_id');
                if ($id !== null) {
                    return intval($id);
                }
            }
            if (method_exists($request, 'get_json_params')) {
                $params = $request->get_json_params();
                if (is_array($params)) {
                    return intval($params['id'] ?? $params['player_id'] ?? 0);
                }
            }
        }

        return 0;
    }

    private function extractParams($request): array
    {
        if (is_array($request)) {
            return $request;
        }

        if (is_object($request) && method_exists($request, 'get_json_params')) {
            $params = $request->get_json_params();
            return is_array($params) ? $params : [];
        }

        return [];
    }
}
