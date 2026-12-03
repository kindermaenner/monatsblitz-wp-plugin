<?php

declare(strict_types=1);

namespace Monatsblitz\Api;

use Monatsblitz\Service\MainService;

if (!defined('ABSPATH')) {
    exit;
}

class Api
{
    public const API_VERSION = 1;

    public static function init()
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
    }

    public static function register_routes()
    {

        $rest_api_namespace = 'monatsblitz/v1';

        register_rest_route($rest_api_namespace, '/player', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'createPlayer'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/player/(?P<id>\d+)', [
            [
                'methods'  => 'PUT',
                'callback' => [MainService::class, 'updatePlayer'],
                'permission_callback' => [self::class, 'verify_api_key'],
            ],
            [
                'methods'  => 'DELETE',
                'callback' => [MainService::class, 'deletePlayer'],
                'permission_callback' => [self::class, 'verify_maintenance_key'],
            ],
        ]);

        register_rest_route($rest_api_namespace, '/mode', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'createMode'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/modes', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getModes'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'createTournament'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/game', [
            'methods'  => 'POST, PUT',
            'callback' => [MainService::class, 'createGame'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/players', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getPlayers'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournaments', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getTournaments'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament/(?P<id>\d+)', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getTournament'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/games/(?P<tournament_id>\d+)', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getGames'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/result', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'createResult'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/results/(?P<tournament_id>\d+)', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'getResults'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/finalize', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'finalizeTournament'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/buildYearPage', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'buildYearStaticPage'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/recreatePosts', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'recreatePosts'],
            'permission_callback' => [self::class, 'verify_maintenance_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament/withdraw', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'withdrawPlayer'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament/player', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'addTournamentPlayer'],
            'permission_callback' => [self::class, 'verify_api_key'],
        ]);

        register_rest_route($rest_api_namespace, '/auth/verify', [
            'methods'  => 'GET',
            'callback' => [MainService::class, 'verifyMaintenanceAuth'],
            'permission_callback' => [self::class, 'verify_maintenance_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament/reopen', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'reopenTournament'],
            'permission_callback' => [self::class, 'verify_maintenance_key'],
        ]);

        register_rest_route($rest_api_namespace, '/tournament/(?P<id>\d+)/reopen', [
            'methods'  => 'POST',
            'callback' => [MainService::class, 'reopenTournament'],
            'permission_callback' => [self::class, 'verify_maintenance_key'],
        ]);
    }

    public static function verify_maintenance_key()
    {
        $maintenance_api_key = (string) get_option('monatsblitz_maintenance_api_key', '');
        $regular_api_key = (string) get_option('monatsblitz_api_key', '');
        $header_key = (string) ($_SERVER['HTTP_X_MB_MAINTENANCE_KEY'] ?? '');

        if ($maintenance_api_key === '' || $header_key === '' || !hash_equals($maintenance_api_key, $header_key)) {
            return new \WP_Error(
                'rest_forbidden',
                'Unauthorized',
                ['status' => 401]
            );
        }

        if ($regular_api_key !== '' && hash_equals($regular_api_key, $maintenance_api_key)) {
            return new \WP_Error(
                'rest_forbidden',
                'Wartungs-API-Key darf nicht identisch mit dem App-API-Key sein.',
                ['status' => 403]
            );
        }

        if (!headers_sent()) {
            header('X-MB-Api-Version: ' . self::API_VERSION);
        }

        return true;
    }

    public static function verify_api_key()
    {
        $api_key = (string) get_option('monatsblitz_api_key', '');
        $header_key = (string) ($_SERVER['HTTP_X_MB_KEY'] ?? '');

        if ($api_key === '' || $header_key === '' || !hash_equals($api_key, $header_key)) {
            return new \WP_Error(
                'rest_forbidden',
                'Unauthorized',
                ['status' => 401]
            );
        }

        $client_api_version = isset($_SERVER['HTTP_X_MB_API_VERSION']) ? (int) $_SERVER['HTTP_X_MB_API_VERSION'] : 0;
        if ($client_api_version !== self::API_VERSION) {
            $is_client_older = ($client_api_version < self::API_VERSION);
            if ($is_client_older) {
                $client_version = $client_api_version > 0 ? (string) $client_api_version : 'keine';
                $message = sprintf(
                    'Inkompatible API-Version. Plugin erwartet Version %d (App sendet: %s). Bitte aktualisiere die Monatsblitz-App.',
                    self::API_VERSION,
                    $client_version
                );
            } else {
                $message = sprintf(
                    'Inkompatible API-Version. App verwendet neuere Version %d (Plugin unterstützt: %d). Bitte aktualisiere das WordPress-Plugin.',
                    $client_api_version,
                    self::API_VERSION
                );
            }

            return new \WP_Error(
                'rest_api_version_mismatch',
                $message,
                [
                    'status' => 426,
                    'expected_api_version' => self::API_VERSION,
                    'received_api_version' => $client_api_version,
                    'reason' => $is_client_older ? 'app_upgrade_required' : 'plugin_upgrade_required',
                ]
            );
        }

        if (!headers_sent()) {
            header('X-MB-Api-Version: ' . self::API_VERSION);
        }

        return true;
    }
}
